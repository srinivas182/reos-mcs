import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';

import { compare, flatten, placeholders, sourceText, toLaravel, wording, type Tree } from '../scripts/lib.ts';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const load = (locale: string): Tree => JSON.parse(readFileSync(resolve(root, `src/locales/${locale}.json`), 'utf8')) as Tree;

test('Spanish is complete, with matching placeholders, and Laravel files are current', () => {
  execFileSync(process.execPath, [resolve(root, 'scripts/check.ts')], { stdio: 'pipe' });
});

test('flatten turns nested keys into dotted keys', () => {
  assert.deepEqual(flatten({ a: { b: 'x', c: { d: 'y' } }, e: 'z' }), { 'a.b': 'x', 'a.c.d': 'y', e: 'z' });
});

test('placeholders finds {{names}}, sorted', () => {
  assert.deepEqual(placeholders('Step {{ step }} of {{total}}'), ['step', 'total']);
  assert.deepEqual(placeholders('No placeholders'), []);
});

test('compare reports missing, extra, empty and placeholder problems', () => {
  const problems = compare(
    { greet: 'Hi {{name}}', bye: 'Bye', only: 'Only in English' },
    { greet: 'Hola {{nombre}}', bye: ' ', extra: 'Sobra' },
    'es',
  );
  assert.equal(problems.length, 4);
  assert.match(problems.join('\n'), /missing "only"/);
  assert.match(problems.join('\n'), /"bye" is empty/);
  assert.match(problems.join('\n'), /"greet" has placeholders \[nombre\] but English has \[name\]/);
  assert.match(problems.join('\n'), /"extra" doesn't exist in English/);
});

test('toLaravel converts {{name}} to :name and sorts keys', () => {
  assert.deepEqual(toLaravel({ 'b.x': 'Paso {{step}}', 'a.y': 'Hola' }), { 'a.y': 'Hola', 'b.x': 'Paso :step' });
});

test('language names are written in their own language in every locale', () => {
  for (const locale of ['en', 'es']) {
    const flat = flatten(load(locale));
    assert.equal(flat['appearance.languages.en.description'], 'Use RealPod in English');
    assert.equal(flat['appearance.languages.es.description'], 'Use RealPod en español');
  }
});

test('createI18n returns a working instance with a fallback to English', async () => {
  const { createI18n, toLocale } = await import('../src/index.ts');
  const es = createI18n('es');
  assert.equal(es.t('tour.stepOf', { step: 2, total: 5 }), 'Paso 2 de 5');
  assert.equal(createI18n('en').t('common.undo'), 'Undo');
  assert.equal(toLocale('es-MX'), 'es');
  assert.equal(toLocale('fr-FR'), 'en');
  assert.equal(toLocale(undefined), 'en');
});

test('wording catches British spellings in English and the glossary’s banned words in Spanish (A19.2b)', () => {
  assert.deepEqual(
    wording({ a: 'Your licence is active', b: 'Session cancelled', c: 'Pick a color', d: 'Hi {{licence}}' }, 'en').map((p) => p.split(' says ')[0]),
    ['en: "a"', 'en: "b"'],
  );
  const es = wording(
    {
      phone: 'Agregue su número móvil',
      app: 'Descargue la aplicación móvil; use datos móviles',
      informal: 'Revisa tu cuenta',
      todo: 'Tiene 3 pendientes',
      pending: 'Pago pendiente',
      'accounting.entries': 'Asientos contables',
      'courses.seats': 'Quedan 3 asientos',
    },
    'es',
  ).map((p) => p.split(' says ')[0]);
  assert.deepEqual(es, ['es: "phone"', 'es: "informal"', 'es: "todo"', 'es: "courses.seats"']);
});

test('sourceText finds text people read in PHP and stories, and leaves code alone', () => {
  const php = [
    "    $steps[] = ['title' => 'Active licence', 'detail' => 'Enter your licence number.'];",
    "    // A comment about the licence check",
    "    ->where('status', 'cancelled')->get(['organisations.name as organisation', 'licence_journey'])",
    "    $this->refund($booking, 'Cancelled by the instructor');",
  ].join('\n');
  const found = wording(sourceText('app/Example.php', php), 'en');
  assert.deepEqual(found, [
    'en: "app/Example.php:1" says "licence"; use license',
    'en: "app/Example.php:4" says "Cancelled"; use canceled, canceling',
  ]);

  // Two strings on one line are both read.
  assert.equal(sourceText('a.php', "['x' => 'One here', 'y' => 'the colour']")['a.php:1'], 'One here / the colour');

  const story = ["    title: 'Candidate/Licence journey',", "    detail: 'The integrations catalogue',"].join('\n');
  assert.deepEqual(Object.values(sourceText('x.stories.tsx', story)), ['The integrations catalogue']);
});
