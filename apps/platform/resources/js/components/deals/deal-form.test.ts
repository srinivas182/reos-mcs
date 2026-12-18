import { describe, expect, it } from 'vitest';
import { commissionAmount } from './deal-form';

describe('commissionAmount (B190)', () => {
    it('reads a rate ending in % as a share of the price', () => {
        expect(commissionAmount({ commission: '3%', price: '425000' })).toBe(
            12750,
        );
    });

    it('keeps a plain number as dollars', () => {
        expect(commissionAmount({ commission: '12750', price: '425000' })).toBe(
            12750,
        );
    });

    it('needs the price for a rate', () => {
        expect(commissionAmount({ commission: '3%', price: '' })).toBeNull();
    });

    it('is empty when nothing is typed', () => {
        expect(commissionAmount({ commission: '', price: '1' })).toBeNull();
    });
});
