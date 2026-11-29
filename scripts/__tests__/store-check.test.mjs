/**
 * Tests for scripts/store-check.mjs (A20.1; run with `pnpm test:scripts`).
 * Each test copies the real store files into a temp folder, breaks one thing, and runs the CLI.
 */
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { cpSync, mkdtempSync, readFileSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const script = join(root, 'scripts/store-check.mjs');

function workspace(edit = () => {}) {
  const dir = mkdtempSync(join(tmpdir(), 'reos-store-'));
  cpSync(join(root, 'apps/mobile/store'), join(dir, 'store'), { recursive: true });
  cpSync(join(root, 'apps/mobile/app.json'), join(dir, 'app.json'));
  const json = (path) => [JSON.parse(readFileSync(join(dir, path), 'utf8')), (value) => writeFileSync(join(dir, path), JSON.stringify(value))];
  edit(json);
  return dir;
}

function run(dir) {
  try {
    execFileSync(process.execPath, [script], { env: { ...process.env, STORE_DIR: join(dir, 'store'), APP_JSON: join(dir, 'app.json') }, stdio: 'pipe', encoding: 'utf8' });
    return '';
  } catch (error) {
    return String(error.stderr);
  }
}

test('the committed store files pass', () => {
  assert.equal(run(workspace()), '');
});

test('a field over the store limit fails', () => {
  const out = run(workspace((json) => {
    const [listing, save] = json('store/listing/en.json');
    listing.appStore.subtitle = 'Exam prep, licensing, contacts, deals and CE';
    save(listing);
  }));
  assert.match(out, /en: appStore\.subtitle is 44 characters; the limit is 30/);
});

test('Spanish that breaks the glossary, and a missing field, fail', () => {
  const out = run(workspace((json) => {
    const [listing, save] = json('store/listing/es.json');
    listing.play.shortDescription = 'Tu número móvil y tus prospectos.';
    delete listing.appStore.whatsNew;
    save(listing);
  }));
  assert.match(out, /es: appStore\.whatsNew is missing/);
  assert.match(out, /"play\.shortDescription" says "Tu"/);
  assert.match(out, /says "móvil"/);
});

test('a permission text in app.json that drifts from the English file fails', () => {
  const out = run(workspace((json) => {
    const [app, save] = json('app.json');
    const contacts = app.expo.plugins.find((p) => Array.isArray(p) && p[0] === 'expo-contacts');
    contacts[1].contactsPermission = 'REOS needs your contacts.';
    save(app);
  }));
  assert.match(out, /expo-contacts contactsPermission differs from store\/permissions\/en\.json NSContactsUsageDescription/);
});

test('a privacy entry without a real category or a source fails', () => {
  const out = run(workspace((json) => {
    const [privacy, save] = json('store/privacy.json');
    privacy.data.push({ name: 'Location', apple: 'Places', google: 'Location', linked: true, purposes: ['Fun'] });
    save(privacy);
  }));
  assert.match(out, /"Places" isn't an App Store category/);
  assert.match(out, /needs a name and a source/);
  assert.match(out, /purposes must come from/);
});
