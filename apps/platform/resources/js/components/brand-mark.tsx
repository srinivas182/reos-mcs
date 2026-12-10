import { cn } from '@/lib/utils';

/**
 * The RealPod mark: a home with a pod inside, on action blue. The same
 * drawing is the favicon and the app icon (public/favicon.svg), so the
 * browser tab, the public site and sign-in all show one brand.
 */
export function BrandMark({ className }: { className?: string }) {
    return (
        <span
            aria-hidden
            className={cn(
                'flex size-11 shrink-0 items-center justify-center rounded-reos-md bg-primary text-primary-foreground',
                className,
            )}
        >
            <svg viewBox="0 0 64 64" className="size-full" fill="none">
                <path
                    d="M14 31 L32 16 L50 31"
                    stroke="currentColor"
                    strokeWidth="5.5"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                />
                <path
                    d="M20 29 V46 a3 3 0 0 0 3 3 H41 a3 3 0 0 0 3 -3 V29"
                    stroke="currentColor"
                    strokeOpacity="0.55"
                    strokeWidth="4"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                />
                <circle cx="32" cy="37" r="5.5" fill="currentColor" />
            </svg>
        </span>
    );
}
