import {
    AlertTriangle,
    Clapperboard,
    Eye,
    FileText,
    Loader2,
    Play,
} from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { cn } from '@/lib/utils';
import type { StudioVideo } from './types';
import { clock } from './types';

/**
 * A lesson's video at a glance (course studio, S23.23): a small 16:9 tile
 * that says whether the real video is there, being made, waiting for
 * approval, a placeholder, or not possible yet. The state is always in words
 * for screen readers and as a label on larger tiles, never colour alone.
 */
export function VideoThumb({
    video,
    size = 'sm',
    className,
}: {
    video: StudioVideo;
    size?: 'sm' | 'lg';
    className?: string;
}) {
    const { t } = useTranslation();
    const label = t(`courseStudio.video.states.${video.state}`);
    const big = size === 'lg';
    const icon = big ? 'size-7' : 'size-4';

    const tone = {
        ready: 'bg-reos-hero-bg text-reos-hero-text',
        review: 'bg-reos-action-tint text-reos-action-pressed',
        making: 'bg-reos-tone-info-bg text-reos-tone-info-fg',
        placeholder:
            'border border-dashed border-reos-border-control bg-reos-surface-muted text-reos-text-muted',
        failed: 'bg-reos-tone-danger-bg text-reos-tone-danger-fg',
        none: 'bg-reos-surface-muted text-reos-text-muted',
    }[video.state];

    return (
        <span
            role="img"
            aria-label={label}
            className={cn(
                'relative inline-flex shrink-0 items-center justify-center overflow-hidden',
                big
                    ? 'aspect-video w-full rounded-reos-lg'
                    : 'h-10 w-[4.5rem] rounded-reos-sm',
                tone,
                className,
            )}
        >
            {video.state === 'ready' ? (
                <span
                    aria-hidden
                    className={cn(
                        'inline-flex items-center justify-center rounded-full bg-reos-hero-text/15',
                        big ? 'size-14' : 'size-6',
                    )}
                >
                    <Play className={cn(icon, 'translate-x-px fill-current')} />
                </span>
            ) : video.state === 'making' ? (
                <Loader2
                    aria-hidden
                    className={cn(icon, 'motion-safe:animate-spin')}
                />
            ) : video.state === 'review' ? (
                <Eye aria-hidden className={icon} />
            ) : video.state === 'failed' ? (
                <AlertTriangle aria-hidden className={icon} />
            ) : video.state === 'placeholder' ? (
                <Clapperboard aria-hidden className={icon} />
            ) : (
                <FileText aria-hidden className={icon} />
            )}
            {video.state === 'ready' && video.seconds ? (
                <span
                    aria-hidden
                    className={cn(
                        'absolute right-1 bottom-1 rounded bg-black/60 px-1 font-semibold text-white tabular-nums',
                        big ? 'text-sm' : 'text-sm leading-4',
                    )}
                >
                    {clock(video.seconds)}
                </span>
            ) : null}
            {big ? (
                <span
                    aria-hidden
                    className="absolute bottom-3 left-3 rounded-reos-pill bg-reos-surface px-3 py-1 text-sm font-semibold text-reos-text"
                >
                    {label}
                </span>
            ) : null}
        </span>
    );
}
