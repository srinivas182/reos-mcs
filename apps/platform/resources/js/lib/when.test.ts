import { describe, expect, it } from 'vitest';
import { dateOnly, dateTime } from './when';

describe('when (S23.13, B301)', () => {
    it('writes a moment with its zone and no seconds', () => {
        const text = dateTime('2026-12-19T16:40:48Z', 'en-US');
        expect(text).toMatch(/^Dec 1\d, 2026, \d{1,2}:\d0\s?[AP]M \S+/);
        expect(text).not.toContain(':48');
    });

    it('keeps a plain date on its day', () => {
        expect(dateOnly('2026-11-04', 'en-US')).toBe('Nov 4, 2026');
    });
});
