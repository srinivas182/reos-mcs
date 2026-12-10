import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import type { SiteTone } from '@/types/site';

/**
 * One band of a website page (S22). The tone sets the background: the plain
 * page, blueprint paper with its faint grid, or the dark ink band. Sections
 * alternate tones, so the page reads as distinct parts without boxes.
 */
export function SiteSection({
    tone = 'plain',
    id,
    labelledBy,
    className,
    children,
}: {
    tone?: SiteTone | null;
    id?: string;
    labelledBy?: string;
    className?: string;
    children: ReactNode;
}) {
    return (
        <section
            id={id}
            aria-labelledby={labelledBy}
            data-tone={tone ?? 'plain'}
            className={cn(
                'relative overflow-hidden py-20 lg:py-28',
                tone === 'blueprint' &&
                    'bg-reos-site-paper bg-[linear-gradient(var(--reos-site-line)_1px,transparent_1px),linear-gradient(90deg,var(--reos-site-line)_1px,transparent_1px)] bg-[size:48px_48px] [background-position:-1px_-1px]',
                tone === 'ink' && 'bg-reos-site-ink text-reos-on-site-ink',
                (tone === 'plain' || tone === null) && 'bg-background',
                className,
            )}
        >
            {tone === 'blueprint' ? (
                <div
                    aria-hidden
                    className="pointer-events-none absolute inset-0 bg-gradient-to-b from-reos-site-paper/95 via-reos-site-paper/85 to-reos-site-paper/95"
                />
            ) : null}
            <div className="relative mx-auto max-w-7xl px-4 md:px-8">
                {children}
            </div>
        </section>
    );
}

/** A section's heading and lead, left-aligned and kept to a readable measure. */
export function SectionHeading({
    id,
    title,
    intro,
    onInk = false,
    className,
}: {
    id: string;
    title?: string;
    intro?: string;
    onInk?: boolean;
    className?: string;
}) {
    if (!title && !intro) {
        return null;
    }

    return (
        <div className={cn('max-w-2xl space-y-4', className)}>
            {title ? (
                <h2
                    id={id}
                    className="font-display text-3xl leading-[1.1] font-semibold tracking-tight text-balance md:text-5xl"
                >
                    {title}
                </h2>
            ) : null}
            {intro ? (
                <p
                    className={cn(
                        'text-lg leading-relaxed',
                        onInk
                            ? 'text-reos-site-ink-muted'
                            : 'text-muted-foreground',
                    )}
                >
                    {intro}
                </p>
            ) : null}
        </div>
    );
}
