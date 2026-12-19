/**
 * Time zone names for people, not machines (B090, B240): "Central Time
 * (America/Chicago)" rather than the bare identifier. Falls back to the
 * identifier when the browser can't name it.
 */
export function zoneName(zone: string, locale = 'en-US'): string {
    try {
        const name = new Intl.DateTimeFormat(locale, {
            timeZone: zone,
            timeZoneName: 'longGeneric',
        })
            .formatToParts(new Date())
            .find((p) => p.type === 'timeZoneName')?.value;

        return name && name !== zone ? `${name} (${zone})` : zone;
    } catch {
        return zone;
    }
}

/** The zone this browser is in, in its current name. */
export function browserZone(): string {
    const zone = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
    const renamed: Record<string, string> = {
        'Asia/Calcutta': 'Asia/Kolkata',
        'Asia/Saigon': 'Asia/Ho_Chi_Minh',
        'Asia/Katmandu': 'Asia/Kathmandu',
        'Europe/Kiev': 'Europe/Kyiv',
    };

    return renamed[zone] ?? zone;
}
