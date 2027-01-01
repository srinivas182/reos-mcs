import { chromium } from 'playwright';
const base = 'http://127.0.0.1:8000',
    out = '/home/claude/shots/';
const b = await chromium.launch();
const ctx = await b.newContext({ viewport: { width: 1440, height: 1000 } });
const p = await ctx.newPage();
await p.goto(base + '/login');
await p.fill(
    'input[type=email], input[name=email]',
    'carlos.garcia@realpod.example',
);
await p.fill('input[type=password]', 'password');
await p.click('button[type=submit]');
await p.waitForLoadState('networkidle');
for (const [path, name] of [
    ['/learn/lessons/39', 'l1-lesson'],
    ['/learn', 'l2-learn'],
]) {
    await p.goto(base + path);
    await p.waitForLoadState('networkidle');
    await p.waitForTimeout(900);
    await p.screenshot({ path: out + name + '.png' });
    console.log(name);
}
await b.close();
