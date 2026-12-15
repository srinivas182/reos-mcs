import { describe, expect, it } from 'vitest';
import { fileSize } from './content';

describe('fileSize (S23.5, B073)', () => {
    it('puts a space between the number and the unit', () => {
        expect(fileSize(370, 'en')).toBe('370 B');
        expect(fileSize(12 * 1024, 'en')).toBe('12 kB');
        expect(fileSize(3.5 * 1024 * 1024, 'en')).toBe('3.5 MB');
    });
});
