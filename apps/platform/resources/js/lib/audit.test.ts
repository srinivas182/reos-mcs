import { describe, expect, it } from 'vitest';
import { describeChange } from '@/lib/audit';

describe('describeChange', () => {
    it('shows scalars and changed fields only', () => {
        expect(describeChange('active', 'suspended')).toBe(
            'active → suspended',
        );
        expect(
            describeChange(
                { plan: 'brokerage', seats: 25, region: 'us' },
                { plan: 'enterprise', seats: 142, region: 'us' },
            ),
        ).toBe('plan: brokerage → enterprise; seats: 25 → 142');
        expect(describeChange(null, { status: 'revoked' })).toBe(
            'status: — → revoked',
        );
        expect(describeChange(null, null)).toBe('');
        expect(describeChange(null, { ease_of_use: true })).toBe(
            'ease of use: — → true',
        );
    });

    it('says Yes and No, dates as dates, and hides bare ids (S23.15, B375)', () => {
        const words = { yes: 'Yes', no: 'No', language: 'en-US' };

        expect(describeChange(null, { ease_of_use: false }, words)).toBe(
            'ease of use: — → No',
        );
        expect(describeChange('2026-11-11', '2026-12-01', words)).toBe(
            'Nov 11, 2026 → Dec 1, 2026',
        );
        expect(describeChange(null, 4, words)).toBe('');
        expect(
            describeChange(null, { mentor_id: 4, status: 'active' }, words),
        ).toBe('status: — → active');
    });
});
