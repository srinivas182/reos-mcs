/**
 * Copies text (S23.4, B042). Uses the Clipboard API, and falls back to a
 * hidden text box where the browser blocks it (an insecure context, an
 * embedded frame or an old browser). Rejects only when both fail, so a
 * "Copied" message is shown only when the text really was copied.
 */
export async function copyText(text: string): Promise<void> {
    try {
        if (navigator?.clipboard?.writeText) {
            await navigator.clipboard.writeText(text);

            return;
        }
    } catch {
        // Fall through to the text box.
    }

    const box = document.createElement('textarea');
    box.value = text;
    box.setAttribute('readonly', '');
    box.style.position = 'fixed';
    box.style.opacity = '0';
    document.body.appendChild(box);
    box.select();

    try {
        if (!document.execCommand('copy')) {
            throw new Error('copy refused');
        }
    } finally {
        box.remove();
    }
}
