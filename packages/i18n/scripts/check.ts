/**
 * Checks every language against English and keeps Laravel's copies current.
 *
 *   node scripts/check.ts          check (CI): fail on missing, extra, empty or
 *                                  placeholder-mismatched strings, wording that breaks
 *                                  US English or the Spanish glossary, or stale Laravel files
 *   node scripts/check.ts --write  check, then write apps/platform/lang/{locale}.json
 */
import { readdirSync, readFileSync, statSync, writeFileSync } from 'node:fs';
import { dirname, join, relative, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

import { compare, flatten, sourceText, toLaravel, wording, type Tree } from './lib.ts';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const localesDir = resolve(root, 'src/locales');
const laravelDir = resolve(root, '../../apps/platform/lang');
const locales = ['en', 'es'] as const;
const write = process.argv.includes('--write');

const read = (locale: string): Record<string, string> =>
  flatten(JSON.parse(readFileSync(resolve(localesDir, `${locale}.json`), 'utf8')) as Tree);

const source = read('en');

/** Files whose text people read, outside the locale files (see sourceText). */
const platform = resolve(root, '../../apps/platform');
const walk = (dir: string, keep: (file: string) => boolean): string[] =>
  readdirSync(dir).flatMap((name) => {
    const path = join(dir, name);
    if (name === 'node_modules' || name === 'vendor') return [];
    return statSync(path).isDirectory() ? walk(path, keep) : keep(path) ? [path] : [];
  });
const sourceFiles = [
  ...['app', 'database/seeders', 'resources/views'].flatMap((d) => walk(resolve(platform, d), (f) => f.endsWith('.php'))),
  ...walk(resolve(platform, 'resources/js/components'), (f) => /(\.stories\.tsx|fixtures\.ts)$/.test(f)),
];
const problems = [
  ...locales.filter((l) => l !== 'en').flatMap((locale) => compare(source, read(locale), locale)),
  // US English on screen, and the Spanish glossary (A19.2b).
  ...locales.flatMap((locale) => wording(read(locale), locale)),
  // Text in PHP and in fixtures and stories, which people read too (C20 follow-up).
  ...wording(Object.assign({}, ...sourceFiles.map((f) => sourceText(relative(platform, f), readFileSync(f, 'utf8')))), 'en'),
  // Help centre articles are on-screen text too (B20.2a): both languages, same articles, same rules.
  ...locales.flatMap((locale) => {
    const dir = resolve(root, '../../apps/platform/resources/help', locale);
    const files = readdirSync(dir).filter((f) => f.endsWith('.md')).sort();
    const missing = readdirSync(resolve(root, '../../apps/platform/resources/help/en')).filter((f) => f.endsWith('.md') && !files.includes(f));
    return [
      ...missing.map((f) => `${locale}: help article ${f} is missing`),
      ...wording(Object.fromEntries(files.map((f) => [`help/${f}`, readFileSync(resolve(dir, f), 'utf8')])), locale),
    ];
  }),
];

if (problems.length) {
  console.error(`✘ Translation problems (${problems.length}):\n  ${problems.join('\n  ')}`);
  process.exit(1);
}

const stale: string[] = [];
for (const locale of locales) {
  const path = resolve(laravelDir, `${locale}.json`);
  const content = `${JSON.stringify(toLaravel(read(locale)), null, 4)}\n`;
  if (write) {
    writeFileSync(path, content);
    continue;
  }
  let current = '';
  try {
    current = readFileSync(path, 'utf8');
  } catch {
    // reported below
  }
  if (current !== content) stale.push(`apps/platform/lang/${locale}.json`);
}

if (stale.length) {
  console.error(`✘ Out of date: ${stale.join(', ')}. Run 'pnpm --filter @reos/i18n build' and commit.`);
  process.exit(1);
}

console.log(`✔ ${Object.keys(source).length} strings, complete in ${locales.join(' and ')}${write ? '; Laravel files written' : ''}.`);
