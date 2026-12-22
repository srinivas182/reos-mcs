import type { TFunction } from 'i18next';

type Words = { yes: string; no: string; language: string };

/**
 * A value as words (S23.15, B375): Yes/No, not true/false; a date as
 * "Nov 11, 2026", not "2026-11-11".
 */
const text = (value: unknown, words?: Words): string => {
    if (value === null || value === undefined) {
        return '—';
    }

    if (typeof value === 'boolean') {
        return words ? (value ? words.yes : words.no) : String(value);
    }

    if (typeof value === 'string' && /^\d{4}-\d{2}-\d{2}/.test(value)) {
        const day = new Date(value.length === 10 ? `${value}T12:00:00` : value);

        if (!Number.isNaN(day.getTime())) {
            return day.toLocaleDateString(words?.language ?? 'en-US', {
                month: 'short',
                day: 'numeric',
                year: 'numeric',
            });
        }
    }

    return typeof value === 'string' || typeof value === 'number'
        ? String(value)
        : JSON.stringify(value);
};

/** A bare record number ("→ 4") means nothing to a reader, so it isn't shown. */
const isId = (key: string | null, value: unknown) =>
    typeof value === 'number' &&
    (key === null || key === 'id' || key.endsWith('_id'));

/** "Changed status: Active → Suspended" and the like, in the reader's language. */
export function auditLabel(
    t: TFunction,
    action: string,
    before: unknown = null,
    after: unknown = null,
): string {
    const scalar = (value: unknown) =>
        typeof value === 'string' || typeof value === 'number'
            ? String(value)
            : '';

    return t(`tenants.audit.actions.${action}`, {
        defaultValue: action,
        from: scalar(before),
        to: scalar(after),
        path: '',
    });
}

/**
 * What changed, compactly: "Active → Suspended", or field by field for
 * objects ("plan: brokerage → enterprise; seats: 25 → 142").
 */
export function describeChange(
    before: unknown,
    after: unknown,
    words?: Words,
): string {
    if (
        (before === null || before === undefined) &&
        (after === null || after === undefined)
    ) {
        return '';
    }

    const isObject = (value: unknown): value is Record<string, unknown> =>
        typeof value === 'object' && value !== null && !Array.isArray(value);

    if (isObject(before) || isObject(after)) {
        const was = isObject(before) ? before : {};
        const now = isObject(after) ? after : {};
        const keys = [...new Set([...Object.keys(was), ...Object.keys(now)])];

        return (
            keys
                .filter((key) => text(was[key]) !== text(now[key]))
                .filter((key) => !isId(key, now[key] ?? was[key]))
                // Field names as words ("ease of use", not "ease_of_use"; S23.13, B323).
                .map(
                    (key) =>
                        `${key.replaceAll('_', ' ')}: ${text(was[key], words)} → ${text(now[key], words)}`,
                )
                .join('; ')
        );
    }

    if (isId(null, after ?? before)) {
        return '';
    }

    return `${text(before, words)} → ${text(after, words)}`;
}
