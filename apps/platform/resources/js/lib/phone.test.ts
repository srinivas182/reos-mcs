import { describe, expect, it } from 'vitest';
import { showPhone, typeUsPhone } from './phone';

describe('US phone numbers (S23.8)', () => {
    it('formats as the person types: digits only, ten at most', () => {
        expect(typeUsPhone('7')).toBe('(7');
        expect(typeUsPhone('7135')).toBe('(713) 5');
        expect(typeUsPhone('713abc555!0188999')).toBe('(713) 555-0188');
        expect(typeUsPhone('+1 713 555 0188')).toBe('(713) 555-0188');
        expect(typeUsPhone('abc')).toBe('');
    });

    it('shows a stored number the same way (B183)', () => {
        expect(showPhone('+17135550188')).toBe('(713) 555-0188');
        expect(showPhone('+44 20 7946 0958')).toBe('+44 20 7946 0958');
    });
});
