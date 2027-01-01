import { chromium } from 'playwright';
const [course, t42, n83] = process.argv[2].split(',');
const base = 'http://127.0.0.1:8000',
    out = '/home/claude/shots/';
const b = await chromium.launch();
const ctx = await b.newContext({ viewport: { width: 1440, height: 1000 } });
const p = await ctx.newPage();
await p.goto(base + '/login');
await p.fill(
    'input[type=email], input[name=email]',
    'nelle.tatum@realpod.example',
);
await p.fill('input[type=password]', process.argv[3]);
await p.click('button[type=submit]');
await p.waitForLoadState('networkidle');
console.log('after login', p.url());
const go = async (q, name, full = false) => {
    await p.goto(`${base}/course-builder/${course}${q}`);
    await p.waitForLoadState('networkidle');
    await p.waitForTimeout(900);
    await p.screenshot({ path: out + name + '.png', fullPage: full });
    console.log(name);
};
await go('', 's1-overview', true);
await go('?tab=outcomes', 's2-outcomes', true);
await go('?lesson=' + t42, 's3-lesson-script');
await p.getByRole('tab', { name: /Quiz and cards/ }).click();
await p.waitForTimeout(600);
await p.screenshot({ path: out + 's4-lesson-quiz.png' });
console.log('quiz');
await go('?lesson=' + n83, 's5-lesson-video');
// unit check
await p
    .getByRole('button', { name: /Unit check/ })
    .first()
    .click();
await p.waitForTimeout(600);
await p.screenshot({ path: out + 's6-unit-check.png' });
console.log('check');
// selection + cost dialog
await go('?tab=curriculum', 's7-tmp');
const boxes = p.getByRole('checkbox', { name: /Select every lesson in N8/ });
await boxes.click();
await p.waitForTimeout(400);
await p.screenshot({ path: out + 's7-selection.png' });
console.log('selection');
await p.getByRole('button', { name: 'Make videos' }).click();
await p.waitForTimeout(500);
await p.screenshot({ path: out + 's8-cost.png' });
console.log('cost');
await b.close();
