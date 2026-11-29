#!/usr/bin/env node
/**
 * Checks the phone app's store files (A20.1, ADR 0101): apps/mobile/store.
 *
 * - Listings in English and Spanish, every field filled, within the stores'
 *   limits, and passing the same wording rules as the app (US English; the
 *   Spanish glossary).
 * - Permission texts in both languages, with the same keys, and the English
 *   ones identical to app.json's plugin texts (iOS keeps one per key).
 * - app.json wires both languages through `locales`.
 * - privacy.json: every entry says what, the Apple and Google categories,
 *   whether it's linked, why, and where in the code it comes from.
 *
 *   node scripts/store-check.mjs        (STORE_DIR overrides the folder, for tests)
 */
import { readFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

import { wording } from '../packages/i18n/scripts/lib.ts';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const store = process.env.STORE_DIR ?? join(root, 'apps/mobile/store');
const appJson = process.env.APP_JSON ?? join(root, 'apps/mobile/app.json');

/** App Store Connect and Play Console limits, in characters. */
export const LIMITS = {
  appStore: { name: 30, subtitle: 30, promotionalText: 170, keywords: 100, description: 4000, whatsNew: 4000 },
  play: { title: 30, shortDescription: 80, fullDescription: 4000 },
};

const APPLE = ['Contact Info', 'Health & Fitness', 'Financial Info', 'Location', 'Sensitive Info', 'Contacts', 'User Content', 'Browsing History', 'Search History', 'Identifiers', 'Purchases', 'Usage Data', 'Diagnostics', 'Other Data'];
const GOOGLE = ['Location', 'Personal info', 'Financial info', 'Health and fitness', 'Messages', 'Photos and videos', 'Audio', 'Files and docs', 'Calendar', 'Contacts', 'App activity', 'Web browsing', 'App info and performance', 'Device or other IDs'];
const PURPOSES = ['App functionality', 'Analytics', 'Product personalization', 'Developer communications', 'Advertising or marketing', 'Fraud prevention, security, and compliance', 'Account management'];

const read = (path) => JSON.parse(readFileSync(path, 'utf8'));

export function check() {
  const problems = [];
  const listings = { en: read(join(store, 'listing/en.json')), es: read(join(store, 'listing/es.json')) };

  for (const [lang, listing] of Object.entries(listings)) {
    for (const [shop, fields] of Object.entries(LIMITS)) {
      for (const [field, max] of Object.entries(fields)) {
        const text = listing[shop]?.[field];
        if (typeof text !== 'string' || text.trim() === '') {
          problems.push(`${lang}: ${shop}.${field} is missing`);
          continue;
        }
        if ([...text].length > max) problems.push(`${lang}: ${shop}.${field} is ${[...text].length} characters; the limit is ${max}`);
      }
    }
    const keywords = (listing.appStore?.keywords ?? '').split(',');
    if (keywords.some((k) => k !== k.trim() || k === '')) problems.push(`${lang}: keywords have spaces around commas or empty entries (they count toward the 100)`);
    if (new Set(keywords.map((k) => k.toLowerCase())).size !== keywords.length) problems.push(`${lang}: keywords repeat`);

    const flat = {};
    for (const [shop, fields] of Object.entries(LIMITS)) {
      for (const field of Object.keys(fields)) flat[`${shop}.${field}`] = listing[shop]?.[field] ?? '';
    }
    problems.push(...wording(flat, lang));
  }

  const permissions = { en: read(join(store, 'permissions/en.json')), es: read(join(store, 'permissions/es.json')) };
  for (const platform of ['ios', 'android']) {
    const en = Object.keys(permissions.en[platform] ?? {}).sort();
    const es = Object.keys(permissions.es[platform] ?? {}).sort();
    if (en.join() !== es.join()) problems.push(`permissions: ${platform} keys differ between en and es`);
    for (const [lang, file] of Object.entries(permissions)) {
      for (const [key, text] of Object.entries(file[platform] ?? {})) {
        if (typeof text !== 'string' || text.trim() === '') problems.push(`permissions/${lang}: ${platform}.${key} is empty`);
      }
    }
  }
  problems.push(...wording(Object.fromEntries(Object.entries(permissions.es.ios).map(([k, v]) => [`ios.${k}`, v])), 'es'));
  problems.push(...wording(Object.fromEntries(Object.entries(permissions.en.ios).map(([k, v]) => [`ios.${k}`, v])), 'en'));

  const app = read(appJson).expo;
  if (app.locales?.en !== './store/permissions/en.json' || app.locales?.es !== './store/permissions/es.json') problems.push('app.json: locales must point at store/permissions/en.json and es.json');
  if (app.ios?.infoPlist?.CFBundleAllowMixedLocalizations !== true) problems.push('app.json: ios.infoPlist.CFBundleAllowMixedLocalizations must be true');
  const plist = { cameraPermission: 'NSCameraUsageDescription', microphonePermission: 'NSMicrophoneUsageDescription', contactsPermission: 'NSContactsUsageDescription', faceIDPermission: 'NSFaceIDUsageDescription', speechRecognitionPermission: 'NSSpeechRecognitionUsageDescription' };
  for (const plugin of app.plugins ?? []) {
    if (!Array.isArray(plugin)) continue;
    for (const [option, key] of Object.entries(plist)) {
      const text = plugin[1]?.[option];
      if (typeof text === 'string' && text !== permissions.en.ios[key]) problems.push(`app.json: ${plugin[0]} ${option} differs from store/permissions/en.json ${key}`);
    }
  }

  const privacy = read(join(store, 'privacy.json'));
  if (typeof privacy.tracking !== 'boolean') problems.push('privacy.json: tracking must be true or false');
  for (const [i, entry] of (privacy.data ?? []).entries()) {
    const at = `privacy.json data[${i}] (${entry.name ?? '?'})`;
    if (!entry.name || !entry.source) problems.push(`${at}: needs a name and a source in the code`);
    if (!APPLE.includes(entry.apple)) problems.push(`${at}: "${entry.apple}" isn't an App Store category`);
    if (!GOOGLE.includes(entry.google)) problems.push(`${at}: "${entry.google}" isn't a Google Play category`);
    if (typeof entry.linked !== 'boolean') problems.push(`${at}: linked must be true or false`);
    if (!Array.isArray(entry.purposes) || entry.purposes.length === 0 || entry.purposes.some((p) => !PURPOSES.includes(p))) problems.push(`${at}: purposes must come from ${PURPOSES.join(', ')}`);
  }

  return problems;
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  const problems = check();
  if (problems.length > 0) {
    console.error(`✘ Store files (${problems.length}):\n  ${problems.join('\n  ')}`);
    process.exit(1);
  }
  console.log('✔ Store listings, permission texts and privacy answers are complete in English and Spanish.');
}
