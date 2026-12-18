import { usePage } from '@inertiajs/react';
import type { Auth } from '@/types';

/**
 * The role in use on this browser, or null outside an Inertia page (a
 * component rendered on its own, as in Storybook). `usePage` reads the page
 * context first and only then throws, so the hook order never changes.
 */
export function useActiveRole(): string | null {
    try {
        return (
            usePage<{ auth?: Auth }>().props.auth?.roles?.active?.role ?? null
        );
    } catch {
        return null;
    }
}
