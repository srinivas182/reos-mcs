import { cn } from '@/lib/utils';

/** The RealPod mark: "RP" on action blue (the journeys show "RE", from the REOS name). */
export function BrandMark({ className }: { className?: string }) {
    return (
        <span
            aria-hidden
            className={cn(
                'flex size-11 shrink-0 items-center justify-center rounded-reos-md bg-primary text-base font-bold text-primary-foreground',
                className,
            )}
        >
            RP
        </span>
    );
}
