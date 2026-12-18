import { describe, expect, it } from 'vitest';
import { citations } from './ce-requirement';

describe('CE rule sources (S23.8, B205)', () => {
    it('lists each source once, the most exact one kept', () => {
        expect(
            citations([
                { citation: '22 TAC §535.92(a); TREC renewal requirements' },
                { citation: '22 TAC §535.92(a)' },
                { citation: '22 TAC §535.92(a)(1)–(3)' },
            ]),
        ).toBe('TREC renewal requirements; 22 TAC §535.92(a)(1)–(3)');
    });
});
