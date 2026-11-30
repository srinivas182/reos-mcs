/** Pure helpers for checking and converting translation files (tested in test/). */

export type Tree = { [key: string]: string | Tree };

/** `{ a: { b: 'x' } }` → `{ 'a.b': 'x' }`. Rejects non-string leaves. */
export function flatten(tree: Tree, prefix = ''): Record<string, string> {
  const out: Record<string, string> = {};
  for (const [key, value] of Object.entries(tree)) {
    const path = prefix ? `${prefix}.${key}` : key;
    if (typeof value === 'string') out[path] = value;
    else if (value && typeof value === 'object') Object.assign(out, flatten(value, path));
    else throw new Error(`${path} must be a string or an object`);
  }
  return out;
}

/** The sorted `{{placeholder}}` names in a string. */
export function placeholders(text: string): string[] {
  return [...text.matchAll(/\{\{\s*(\w+)\s*\}\}/g)].map((m) => m[1] ?? '').sort();
}

/** Problems with `target` compared with the `source` language (missing, extra, empty, placeholder mismatch). */
export function compare(source: Record<string, string>, target: Record<string, string>, locale: string): string[] {
  const problems: string[] = [];
  for (const [key, text] of Object.entries(source)) {
    const translated = target[key];
    if (translated === undefined) {
      problems.push(`${locale}: missing "${key}" (English: "${text}")`);
      continue;
    }
    if (translated.trim() === '') problems.push(`${locale}: "${key}" is empty`);
    const want = placeholders(text).join(',');
    const got = placeholders(translated).join(',');
    if (want !== got) problems.push(`${locale}: "${key}" has placeholders [${got}] but English has [${want}]`);
  }
  for (const key of Object.keys(target)) {
    if (!(key in source)) problems.push(`${locale}: "${key}" doesn't exist in English (remove it or add it to en.json)`);
  }
  for (const [key, text] of Object.entries(source)) {
    if (text.trim() === '') problems.push(`en: "${key}" is empty`);
  }
  return problems;
}

/** i18next `{{name}}` → Laravel `:name`, so `__('key', ['name' => …])` works with the same files. */
export function toLaravel(flat: Record<string, string>): Record<string, string> {
  return Object.fromEntries(
    Object.entries(flat)
      .sort(([a], [b]) => a.localeCompare(b))
      .map(([key, text]) => [key, text.replace(/\{\{\s*(\w+)\s*\}\}/g, ':$1')]),
  );
}

/**
 * A wording rule (A19.2b): words that must not appear on screen in one
 * language. Sources: CLAUDE.md ("on-screen English is US English") and
 * GLOSSARY.md (formal "usted", everyday US Latin American terms).
 */
export type WordingRule = {
  pattern: RegExp;
  use: string;
  /** Keys where the word is right (Spanish "asientos" are journal entries in accounting). */
  exceptKeys?: RegExp;
};

export const WORDING: Record<string, WordingRule[]> = {
  en: [
    { pattern: /\blicen[c]e[sd]?\b/i, use: 'license' },
    { pattern: /\bcolours?\b/i, use: 'color' },
    { pattern: /\bcentres?\b/i, use: 'center' },
    { pattern: /\bcatalogues?\b/i, use: 'catalog' },
    { pattern: /\bcancell(ed|ing)\b/i, use: 'canceled, canceling' },
    { pattern: /\blabell(ed|ing)\b/i, use: 'labeled, labeling' },
    { pattern: /\btravell(ed|ing|er)\b/i, use: 'traveled, traveling' },
    { pattern: /\bmodell(ed|ing)\b/i, use: 'modeled, modeling' },
    { pattern: /\bpractis(e|es|ed|ing)\b/i, use: 'practice (verb)' },
    { pattern: /\b(organis|recognis|personalis|customis|prioritis|summaris|authoris|apologis|minimis|maximis|optimis|finalis|standardis|categoris|emphasis|synchronis|visualis|realis|utilis|memoris)(e|es|ed|ing|ation|ations)\b/i, use: '-ize, -ization' },
    { pattern: /\banalys(e|ed|ing)\b/i, use: 'analyze' },
    { pattern: /\b(behaviour|favour|honour|neighbour|labour|humour|savour)/i, use: '-or' },
    { pattern: /\b(enrolment|programme|defence|offence|judgement|cheque|grey)s?\b/i, use: 'enrollment, program, defense, offense, judgment, check, gray' },
    { pattern: /\bfulfil\b|\benrol\b/i, use: 'fulfill, enroll' },
  ],
  es: [
    { pattern: /\b(tú|tu|tus|te|ti|contigo)\b/i, use: 'usted, su, le (formal)' },
    { pattern: /\b(vosotros|vosotras|vuestr[oa]s?)\b/i, use: 'ustedes, su' },
    { pattern: /(?<!aplicación |aplicaciones |datos )\bmóvil(es)?\b/i, use: 'celular (número de celular); "aplicación móvil" and "datos móviles" are fine' },
    { pattern: /\bordenador(es)?\b/i, use: 'computadora' },
    { pattern: /\bañad[a-zíé]*\b/i, use: 'agregar' },
    { pattern: /\bcoger\b|\bcoja\b/i, use: 'tomar, elegir' },
    { pattern: /\binquilinos?\b/i, use: 'organización (tenant)' },
    { pattern: /\bexhibici[oó]n(es)?\b/i, use: 'visita (showing)' },
    { pattern: /\basientos?\b/i, use: 'puesto (seat)', exceptKeys: /^accounting\./ },
    // Vendor menu names stay as the vendor shows them ("Lead Engine" in kvCORE).
    { pattern: /\b(leads?|prospectos?)\b/i, use: 'cliente potencial', exceptKeys: /\.keyHints\./ },
    { pattern: /\b(un|unos|los|sus|mis|hay|tiene|\d+|\}\})\s+pendientes?\b/i, use: 'tarea (to-do); "pendiente" only as an adjective' },
    { pattern: /\b2FA\b/, use: 'verificación en dos pasos' },
  ],
};

/** Words in `strings` that the language's rules don't allow, ignoring placeholders. */
export function wording(strings: Record<string, string>, locale: string, rules: WordingRule[] = WORDING[locale] ?? []): string[] {
  const problems: string[] = [];
  for (const [key, text] of Object.entries(strings)) {
    const visible = text.replace(/\{\{\s*\w+\s*\}\}/g, '{{}}');
    for (const rule of rules) {
      if (rule.exceptKeys?.test(key)) continue;
      const found = visible.match(rule.pattern);
      if (found) problems.push(`${locale}: "${key}" says "${found[0]}"; use ${rule.use}`);
    }
  }
  return problems;
}

/**
 * Text in source files that people read (C20 follow-up): PHP strings in the
 * app and the demo seeders (state rules, refund reasons, AI prompts, demo
 * names), and the content of web fixtures and stories. Only strings with a
 * space count, so keys and statuses ("cancelled") are left alone, and
 * table.column and snake_case names are code, not words. Comments and
 * Storybook titles (which mirror code paths) are skipped.
 */
export function sourceText(path: string, content: string): Record<string, string> {
  const strings: Record<string, string> = {};
  content.split('\n').forEach((line, i) => {
    if (/^\s*(\/\/|\*|\/\*|#)/.test(line) || /^\s*title:\s*['"][^'"]*\/[^'"]*['"]/.test(line)) return;
    for (const m of line.matchAll(/'((?:[^'\\]|\\.)*)'|"((?:[^"\\]|\\.)*)"/g)) {
      const text = (m[1] ?? m[2] ?? '').replace(/\b\w+\.\w+(?:\s+as\s+\w+)?\b|\b[a-z0-9]+(?:_[a-z0-9]+)+\b/g, '');
      const key = `${path}:${i + 1}`;
      if (/\s/.test(text) && /[a-z]/i.test(text)) strings[key] = key in strings ? `${strings[key]} / ${text}` : text;
    }
  });
  return strings;
}
