/**
 * Page-level accessibility sweep (A19.2b, ADR 0098): WCAG 2.2 AA on every web
 * page, as a visitor and as each demo persona.
 *
 * Storybook already runs axe on every component story. This runs it on the
 * pages people actually see: real layouts, real data, the shell around them.
 *
 * - Pages: every GET route without parameters, plus one page for each route
 *   with parameters that a scanned page links to (a deal, a course, a lesson).
 * - Rules: axe-core with the WCAG 2.0/2.1/2.2 A and AA tags.
 * - Reflow (WCAG 1.4.10): no sideways scrolling at 320 CSS pixels.
 *
 * Usage (the app running on the seeded demo data, built assets):
 *   node scripts/a11y-sweep.ts [--base http://127.0.0.1:8000] [--only sofia,guest] [--parallel 4]
 *     [--locale es] [--text-size largest] [--out report.json]
 *
 * Exits 1 when any page has a violation, listing each rule once with the pages
 * and elements it fails on.
 */
import { execFileSync } from 'node:child_process';
import { createHmac } from 'node:crypto';
import { writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { chromium, type BrowserContext, type Page } from 'playwright';

type Persona = { key: string; email: string | null };
type Route = { uri: string; pattern: RegExp | null };
type Violation = {
    rule: string;
    impact: string;
    help: string;
    url: string;
    persona: string;
    targets: string[];
    html?: string;
};

const require = createRequire(import.meta.url);
const AXE = require.resolve('axe-core/axe.min.js');
const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const PASSWORD = 'password';
/**
 * Personas whose pages need two-step sign-in (the back office). The sweep turns
 * it on through Fortify, as a person would, and off again when it's done, so
 * every back-office page is checked too.
 */
const TWO_STEP = ['ops'];
const PERSONAS: Persona[] = [
    { key: 'guest', email: null },
    ...[
        'sofia.reyes',
        'james.miller',
        'linda.park',
        'dana.brooks',
        'rachel.hughes',
        'paul.diaz',
        'ana.ruiz',
        'karen.webb',
        'ops',
    ].map((name) => ({
        key: name.split('.')[0],
        email: `${name}@demo.reos.test`,
    })),
];

/** Not pages: files, sign-in hand-offs, test identity providers and links that change something. */
const SKIP = [
    /(^|\/)callback$/,
    /^sso-test-idp\//,
    /^passkeys\//,
    /(^|\/)export$/,
    /\.(csv|svg|xml|txt|json|pdf|ics)$/,
    /^docs\/api/,
    /^farm\/unsubscribe/,
    /^portal-simulator\//,
    /(^|\/)(download|logout|impersonate|leave|stop)(\/|$)/,
    /^integrations\//,
    /^email\/verify\//,
    /^reset-password\//,
];

const args = new Map<string, string>();
for (let i = 2; i < process.argv.length; i += 2) {
    args.set(process.argv[i].replace(/^--/, ''), process.argv[i + 1] ?? '');
}
const BASE = (args.get('base') ?? 'http://127.0.0.1:8000').replace(/\/$/, '');
const ONLY = args.get('only')?.split(',');
const OUT = args.get('out');
const PARALLEL = Number(args.get('parallel') ?? '1');
/** The person's own choices (Settings › Appearance): Spanish and the largest text find what English at standard size hides. */
const LOCALE = args.get('locale') ?? 'en';
const TEXT_SIZE = args.get('text-size') ?? 'standard';
const LABEL = [
    LOCALE !== 'en' ? LOCALE : null,
    TEXT_SIZE !== 'standard' ? TEXT_SIZE : null,
]
    .filter(Boolean)
    .join(',');

function routes(): Route[] {
    const json = execFileSync(
        'php',
        ['artisan', 'route:list', '--json', '--method=GET'],
        { encoding: 'utf8', maxBuffer: 32 * 1024 * 1024 },
    );
    const all = JSON.parse(json) as {
        uri: string;
        middleware: string[] | string;
    }[];

    return all
        .filter((r) => [r.middleware].flat().includes('web'))
        .filter(
            (r) =>
                !r.uri.startsWith('api/') &&
                !r.uri.startsWith('_') &&
                r.uri !== 'up',
        )
        .filter((r) => !SKIP.some((skip) => skip.test(r.uri)))
        .map((r) => ({
            uri: r.uri === '/' ? '' : r.uri,
            pattern: r.uri.includes('{')
                ? new RegExp(
                      '^/' +
                          r.uri
                              .replace(/[.*+^$()|[\]\\]/g, '\\$&')
                              .replace(/\/\{[^}]+\?\}/g, '(?:/[^/]+)?')
                              .replace(/\{[^}]+\}/g, '[^/]+') +
                          '$',
                  )
                : null,
        }));
}

async function signIn(
    context: BrowserContext,
    persona: Persona,
): Promise<Page> {
    const page = await context.newPage();

    if (persona.email === null) {
        await context.addCookies(
            [
                { name: 'locale', value: LOCALE },
                { name: 'text_size', value: TEXT_SIZE },
            ].map((c) => ({ ...c, url: BASE })),
        );

        return page;
    }

    // Through the sign-in endpoint, with its CSRF token, rather than the form:
    // on a slow machine a click can land before React has taken over the form.
    for (let attempt = 1; ; attempt++) {
        await page.goto(`${BASE}/login`);
        const xsrf =
            (await context.cookies(BASE)).find((c) => c.name === 'XSRF-TOKEN')
                ?.value ?? '';
        const response = await page.request.post(`${BASE}/login`, {
            form: { email: persona.email, password: PASSWORD },
            headers: {
                'X-XSRF-TOKEN': decodeURIComponent(xsrf),
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            maxRedirects: 0,
        });
        if (response.status() < 400) {
            break;
        }
        if (attempt === 2) {
            throw new Error(
                `${persona.key} couldn't sign in: ${response.status()} ${(await response.text()).slice(0, 300)}`,
            );
        }
        await page.waitForTimeout(2_000);
    }
    await appearance(page, { locale: LOCALE, text_size: TEXT_SIZE });
    if (TWO_STEP.includes(persona.key)) {
        await twoStep(page, true);
    }

    return page;
}

/** Sets the signed-in person's language and text size, as Settings › Appearance does. */
/** A JSON request as the signed-in person, with the CSRF token the page has. */
async function send(
    page: Page,
    method: 'post' | 'patch' | 'delete',
    path: string,
    data: Record<string, unknown> = {},
): Promise<void> {
    const xsrf =
        (await page.context().cookies(BASE)).find(
            (c) => c.name === 'XSRF-TOKEN',
        )?.value ?? '';
    const response = await page.request.fetch(`${BASE}${path}`, {
        method: method.toUpperCase(),
        data,
        headers: {
            'X-XSRF-TOKEN': decodeURIComponent(xsrf),
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        maxRedirects: 0,
    });
    if (response.status() >= 400) {
        throw new Error(
            `${method.toUpperCase()} ${path} answered ${response.status()}: ${(await response.text()).slice(0, 200)}`,
        );
    }
}

/** Sets the signed-in person's language and text size, as Settings › Appearance does. */
async function appearance(
    page: Page,
    values: Record<string, string>,
): Promise<void> {
    await send(page, 'patch', '/settings/appearance', values);
}

/** An authenticator app's six-digit code for a base32 secret (RFC 6238). */
function totp(secret: string): string {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    let bits = '';
    for (const char of secret.replace(/=+$/, '').toUpperCase()) {
        bits += alphabet.indexOf(char).toString(2).padStart(5, '0');
    }
    const key = Buffer.from(
        (bits.match(/.{8}/g) ?? []).map((byte) => parseInt(byte, 2)),
    );
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30_000)));
    const hash = createHmac('sha1', key).update(counter).digest();
    const offset = hash[hash.length - 1] & 0xf;
    const code = (hash.readUInt32BE(offset) & 0x7fffffff) % 1_000_000;

    return String(code).padStart(6, '0');
}

/** Turns two-step sign-in on (with a code from its secret) or off. */
async function twoStep(page: Page, on: boolean): Promise<void> {
    await send(page, 'post', '/user/confirm-password', { password: PASSWORD });
    if (!on) {
        await send(page, 'delete', '/user/two-factor-authentication');

        return;
    }
    await send(page, 'post', '/user/two-factor-authentication');
    const secret = (await (
        await page.request.get(`${BASE}/user/two-factor-secret-key`, {
            headers: { Accept: 'application/json' },
        })
    ).json()) as { secretKey: string };
    await send(page, 'post', '/user/confirmed-two-factor-authentication', {
        code: totp(secret.secretKey),
    });
}

/**
 * Visits a page; returns its final path, or null when it isn't a page this
 * person can see. A plain request comes first: most routes belong to other
 * roles and answer 403 or a redirect, and that's far cheaper than rendering.
 */
async function visit(
    page: Page,
    path: string,
    queue: string[],
): Promise<string | null> {
    const url = `${BASE}/${path.replace(/^\//, '')}`;
    const probe = await page.request
        .get(url, { maxRedirects: 0, timeout: 30_000 })
        .catch(() => null);

    if (probe === null) {
        return null;
    }
    if (probe.status() >= 300 && probe.status() < 400) {
        const to = probe.headers().location;
        if (to) {
            const target = new URL(to, url);
            if (target.origin === new URL(BASE).origin) {
                queue.push(target.pathname);
            }
        }

        return null;
    }
    if (
        probe.status() !== 200 ||
        !(probe.headers()['content-type'] ?? '').includes('text/html')
    ) {
        return null;
    }

    await page
        .goto(url, { waitUntil: 'load', timeout: 30_000 })
        .catch(() => null);

    // An Inertia page: wait for React to render it, then for lazy parts to settle.
    if ((await page.locator('[data-page]').count()) === 0) {
        return null;
    }
    await page
        .waitForFunction(
            () => (document.querySelector('#app')?.children.length ?? 0) > 0,
            null,
            { timeout: 15_000 },
        )
        .catch(() => undefined);
    await page
        .waitForLoadState('networkidle', { timeout: 2_000 })
        .catch(() => undefined);

    return new URL(page.url()).pathname;
}

async function audit(
    page: Page,
    persona: string,
    url: string,
    out: Violation[],
): Promise<void> {
    await page.addScriptTag({ path: AXE });
    const found = await page.evaluate(async (tags) => {
        // @ts-expect-error axe is added to the page above.
        const result = await window.axe.run(document, {
            runOnly: { type: 'tag', values: tags },
            resultTypes: ['violations'],
        });

        return (
            result.violations as {
                id: string;
                impact: string;
                help: string;
                nodes: { target: string[]; html: string }[];
            }[]
        ).map((v) => ({
            rule: v.id,
            impact: v.impact,
            help: v.help,
            targets: v.nodes.slice(0, 5).map((n) => n.target.join(' ')),
            html: v.nodes[0]?.html.slice(0, 300),
        }));
    }, TAGS);
    out.push(...found.map((v) => ({ ...v, url, persona })));

    // Reflow: 320 CSS pixels wide, no sideways scrolling (WCAG 1.4.10).
    await page.setViewportSize({ width: 320, height: 640 });
    await page.waitForTimeout(150);
    const wide = await page.evaluate(() => {
        const width = document.documentElement.clientWidth;
        if (document.documentElement.scrollWidth <= width + 1) {
            return [];
        }

        return [...document.querySelectorAll('body *')]
            .filter((el) => {
                const box = el.getBoundingClientRect();
                return (
                    box.width > 0 &&
                    box.right > width + 1 &&
                    getComputedStyle(el).position !== 'fixed' &&
                    el.closest(
                        '[data-allow-scroll], table, pre, [role="region"][tabindex]',
                    ) === null
                );
            })
            .slice(0, 3)
            .map(
                (el) =>
                    el.tagName.toLowerCase() +
                    (el.id ? `#${el.id}` : '') +
                    (el.getAttribute('data-slot')
                        ? `[data-slot=${el.getAttribute('data-slot')}]`
                        : ''),
            );
    });
    if (wide.length > 0) {
        out.push({
            rule: 'reflow-320',
            impact: 'serious',
            help: 'Content scrolls sideways at 320 CSS pixels (WCAG 1.4.10)',
            targets: wide,
            url,
            persona,
        });
    }
    await page.setViewportSize({ width: 1280, height: 800 });
}

async function main(): Promise<void> {
    const all = routes();
    const plain = all.filter((r) => r.pattern === null);
    const withParams = all.filter((r) => r.pattern !== null);
    const browser = await chromium.launch();
    const violations: Violation[] = [];
    const scanned: { persona: string; url: string }[] = [];

    const sweep = async (persona: Persona): Promise<void> => {
        const context = await browser.newContext({
            bypassCSP: true,
            viewport: { width: 1280, height: 800 },
            reducedMotion: 'reduce',
        });
        const page = await signIn(context, persona);
        const seen = new Set<string>();
        const tried = new Set<string>();
        const queue = plain.map((r) => `/${r.uri}`);
        const patternsDone = new Set<RegExp>();

        while (queue.length > 0) {
            const path = queue.shift() as string;
            if (tried.has(path) || seen.has(path)) {
                continue;
            }
            tried.add(path);
            const url = await visit(page, path, queue);

            if (
                url === null ||
                seen.has(url) ||
                (persona.email !== null && url.startsWith('/login'))
            ) {
                continue;
            }
            seen.add(url);
            const who =
                LABEL === '' ? persona.key : `${persona.key} (${LABEL})`;
            scanned.push({ persona: who, url });
            await audit(page, who, url, violations);

            // One page for each route with parameters that this page links to.
            const hrefs = await page.$$eval('a[href]', (as) =>
                as.map((a) => (a as HTMLAnchorElement).href),
            );
            for (const href of hrefs) {
                const link = new URL(href);
                if (link.origin !== new URL(BASE).origin) {
                    continue;
                }
                const route = withParams.find(
                    (r) =>
                        r.pattern?.test(link.pathname) &&
                        !patternsDone.has(r.pattern),
                );
                if (route?.pattern) {
                    patternsDone.add(route.pattern);
                    queue.push(link.pathname);
                }
            }
        }

        if (
            persona.email !== null &&
            (LOCALE !== 'en' || TEXT_SIZE !== 'standard')
        ) {
            await appearance(page, { locale: 'en', text_size: 'standard' });
        }
        if (TWO_STEP.includes(persona.key)) {
            await twoStep(page, false);
        }
        process.stdout.write(`${persona.key}: ${seen.size} pages\n`);
        await context.close();
    };

    // A few personas at a time; each has its own browser context (cookies).
    const waiting = PERSONAS.filter(
        (p) => ONLY === undefined || ONLY.includes(p.key),
    );
    await Promise.all(
        Array.from({ length: Math.max(1, PARALLEL) }, async () => {
            for (
                let persona = waiting.shift();
                persona !== undefined;
                persona = waiting.shift()
            ) {
                await sweep(persona);
            }
        }),
    );
    await browser.close();

    const byRule = new Map<string, Violation[]>();
    for (const v of violations) {
        byRule.set(v.rule, [...(byRule.get(v.rule) ?? []), v]);
    }

    process.stdout.write(
        `\nScanned ${scanned.length} pages; ${violations.length} violations of ${byRule.size} rules.\n`,
    );
    for (const [rule, list] of [...byRule].sort(
        (a, b) => b[1].length - a[1].length,
    )) {
        process.stdout.write(
            `\n${rule} (${list[0].impact}): ${list[0].help}: ${list.length} pages\n`,
        );
        for (const v of list.slice(0, 8)) {
            process.stdout.write(
                `  ${v.persona} ${v.url}  ${v.targets.slice(0, 2).join(' | ')}\n`,
            );
        }
    }

    if (OUT) {
        writeFileSync(OUT, JSON.stringify({ scanned, violations }, null, 2));
    }

    process.exitCode = violations.length > 0 ? 1 : 0;
}

await main();
