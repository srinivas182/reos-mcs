import { afterEach, describe, expect, it, vi } from 'vitest';
import { copyText } from '@/lib/copy-text';

describe('copyText (S23.4, B042)', () => {
    afterEach(() => vi.unstubAllGlobals());

    it('uses the Clipboard API when it works', async () => {
        const writeText = vi.fn().mockResolvedValue(undefined);
        vi.stubGlobal('navigator', { clipboard: { writeText } });

        await copyText('https://realpod.app/join/abc');

        expect(writeText).toHaveBeenCalledWith('https://realpod.app/join/abc');
    });

    it('falls back to a text box when the Clipboard API is blocked', async () => {
        vi.stubGlobal('navigator', {
            clipboard: {
                writeText: vi.fn().mockRejectedValue(new Error('blocked')),
            },
        });
        const exec = vi.fn().mockReturnValue(true);
        document.execCommand = exec;

        await copyText('hello');

        expect(exec).toHaveBeenCalledWith('copy');
        expect(document.querySelector('textarea')).toBeNull();
    });

    it('rejects when nothing can copy, so no "Copied" is shown', async () => {
        vi.stubGlobal('navigator', {});
        document.execCommand = vi.fn().mockReturnValue(false);

        await expect(copyText('hello')).rejects.toThrow();
    });
});
