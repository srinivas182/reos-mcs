/**
 * Dates and times for people (S23.13, B301, B308, B318): "Dec 19, 2026,
 * 4:40 PM CST", never "12/19/2026, 4:40:48 PM". A time always names its zone,
 * as the reader's clock may be in another one.
 */
export function dateTime(iso: string, language: string): string {
    return new Intl.DateTimeFormat(language, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        timeZoneName: 'short',
    }).format(new Date(iso));
}

/** "Dec 19, 2026" for a moment; a plain date ("2026-11-04") stays that day. */
export function dateOnly(iso: string, language: string): string {
    const plain = /^\d{4}-\d{2}-\d{2}$/.test(iso);

    return new Intl.DateTimeFormat(language, {
        dateStyle: 'medium',
        ...(plain ? { timeZone: 'UTC' } : {}),
    }).format(new Date(plain ? `${iso}T00:00:00Z` : iso));
}
