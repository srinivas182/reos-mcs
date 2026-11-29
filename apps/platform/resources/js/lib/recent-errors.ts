/**
 * The last few errors this page saw (B19.4), sent with "Report a problem" so
 * whoever fixes it doesn't have to ask. Messages only: no stack, no data.
 */
const KEEP = 5;
const errors: string[] = [];
let listening = false;

function remember(message: string): void {
    const text = message.trim().slice(0, 300);
    if (text === '' || errors.at(-1) === text) {
        return;
    }
    errors.push(text);
    if (errors.length > KEEP) {
        errors.shift();
    }
}

/** Starts listening; safe to call more than once. */
export function listenForErrors(): void {
    if (listening || typeof window === 'undefined') {
        return;
    }
    listening = true;
    window.addEventListener('error', (event) => remember(event.message));
    window.addEventListener('unhandledrejection', (event) => {
        const reason: unknown = event.reason;
        remember(reason instanceof Error ? reason.message : String(reason));
    });
}

export function recentErrors(): string[] {
    return [...errors];
}

/** For tests. */
export function forgetErrors(): void {
    errors.length = 0;
}
