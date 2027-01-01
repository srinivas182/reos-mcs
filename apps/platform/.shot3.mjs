import { chromium } from 'playwright';
const base = 'http://127.0.0.1:8000',
    out = '/home/claude/shots/';
const b = await chromium.launch();
const p = await (
    await b.newContext({ viewport: { width: 1440, height: 900 } })
).newPage();
await p.goto(base + '/login');
await p.fill('input[type=email], input[name=email]', 'ops@demo.reos.test');
await p.fill('input[type=password]', 'password');
await p.click('button[type=submit]');
await p.waitForLoadState('networkidle');
if (p.url().includes('two-factor')) {
    await p.fill('input', '123456').catch(() => {});
    await p.keyboard.press('Enter');
    await p.waitForLoadState('networkidle');
}
console.log(p.url());
await p.goto(base + '/dashboard');
await p.waitForLoadState('networkidle');
await p.keyboard.press('Control+k');
await p.waitForTimeout(300);
await p.keyboard.type('commissions');
await p.waitForTimeout(1200);
await p.screenshot({ path: out + 'h1-search.png' });
await p.keyboard.press('Escape');
await p.goto(base + '/course-builder');
await p.waitForLoadState('networkidle');
await p.waitForTimeout(600);
await p.screenshot({ path: out + 'h2-hq-courses.png' });
await b.close();
