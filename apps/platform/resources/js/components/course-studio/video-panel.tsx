import { router } from '@inertiajs/react';
import {
    Clapperboard,
    Download,
    Loader2,
    RefreshCw,
    Sparkles,
} from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { publish } from '@/routes/builder/review';
import { remake, videos as makeVideos } from '@/routes/builder/studio';
import { CostDialog } from './cost-dialog';
import type { StudioLesson, StudioVideoSettings } from './types';
import { duration } from './types';
import { VideoThumb } from './video-thumb';

/**
 * The lesson's video (course studio, S23.23): the player in English or
 * Spanish, and the one thing to do next for its state: make the real video,
 * wait while it's made, approve the new video, or make it again. Costs are
 * shown before anything is paid for.
 */

/** Vendors' brand names, as they write them. */
const VENDOR_NAMES: Record<string, string> = {
    heygen: 'HeyGen',
    synthesia: 'Synthesia',
};

export function VideoPanel({
    data,
    settings,
    presenter,
}: {
    data: StudioLesson;
    settings: StudioVideoSettings;
    presenter: string;
}) {
    const { t } = useTranslation();
    const [language, setLanguage] = useState<'en' | 'es'>('en');
    const [confirm, setConfirm] = useState<'make' | 'remake' | null>(null);
    const [busy, setBusy] = useState(false);
    const { video } = data;
    const render = data.videos.find((v) => v.language === language);
    const languages = data.videos.length > 0 ? data.videos : null;
    const blocked = data.lines.some((l) => l.flags.length > 0);

    const go = () => {
        setBusy(true);
        const options = {
            preserveScroll: true,
            onFinish: () => {
                setBusy(false);
                setConfirm(null);
            },
        };
        if (confirm === 'make') {
            router.post(
                makeVideos(data.lesson.course.id).url,
                { lessons: [data.lesson.id] },
                options,
            );
        } else {
            router.post(remake(data.lesson.id).url, {}, options);
        }
    };

    return (
        <div className="space-y-5">
            <Next
                said={data.videos.find((v) => v.failure)?.failure ?? null}
                vendor={VENDOR_NAMES[settings.vendor] ?? settings.vendor}
                state={video.state}
                presenter={presenter}
                live={settings.live}
                blocked={blocked}
                estimate={video.estimate}
                busy={busy}
                onMake={() => setConfirm('make')}
                onRemake={() => setConfirm('remake')}
                onPublish={() =>
                    router.post(
                        publish(data.lesson.id).url,
                        {},
                        { preserveScroll: true },
                    )
                }
                canPublish={data.blockers.length === 0}
            />

            <div className="rounded-reos-xl overflow-hidden border border-border bg-reos-hero-bg">
                {render?.url &&
                !['making', 'placeholder'].includes(video.state) ? (
                    <video
                        key={render.url}
                        controls
                        preload="metadata"
                        src={render.url}
                        className="aspect-video w-full bg-black"
                        aria-label={t('courseStudio.video.player', {
                            language: t(`courseStudio.languages.${language}`),
                        })}
                    />
                ) : (
                    <VideoThumb
                        video={video}
                        size="lg"
                        className="rounded-none"
                    />
                )}
                {languages ? (
                    <div className="flex flex-wrap items-center justify-between gap-3 bg-card p-3">
                        <div
                            role="radiogroup"
                            aria-label={t('courseStudio.video.language')}
                            className="inline-flex rounded-reos-pill bg-reos-surface-muted p-1"
                        >
                            {languages.map((v) => (
                                <button
                                    key={v.language}
                                    type="button"
                                    role="radio"
                                    aria-checked={language === v.language}
                                    onClick={() => setLanguage(v.language)}
                                    className={cn(
                                        'min-h-touch rounded-reos-pill px-4 text-sm font-semibold',
                                        language === v.language
                                            ? 'bg-card text-foreground shadow-sm'
                                            : 'text-muted-foreground',
                                    )}
                                >
                                    {t(`courseStudio.languages.${v.language}`)}
                                </button>
                            ))}
                        </div>
                        {render?.url &&
                        !['making', 'placeholder'].includes(video.state) ? (
                            <a
                                href={render.url}
                                download
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex min-h-touch items-center gap-2 rounded-reos-pill border border-border px-4 text-sm font-semibold text-foreground hover:bg-reos-surface-muted"
                            >
                                <Download className="size-4" aria-hidden />
                                {t('courseStudio.video.download', {
                                    language: t(
                                        `courseStudio.languages.${language}`,
                                    ),
                                })}
                            </a>
                        ) : null}
                        <p className="text-sm text-muted-foreground">
                            {render?.seconds
                                ? t('courseStudio.video.length', {
                                      length: duration(render.seconds),
                                  })
                                : t(`courseStudio.video.states.${video.state}`)}
                        </p>
                    </div>
                ) : null}
            </div>

            <CostDialog
                open={confirm !== null}
                title={
                    confirm === 'remake'
                        ? t('courseStudio.cost.remakeTitle', {
                              lesson: data.lesson.title,
                          })
                        : t('courseStudio.cost.makeTitle', { count: 1 })
                }
                lessons={1}
                seconds={video.estimate}
                settings={settings}
                busy={busy}
                onCancel={() => setConfirm(null)}
                onConfirm={go}
            />
        </div>
    );
}

function Next({
    state,
    presenter,
    live,
    blocked,
    estimate,
    busy,
    canPublish,
    onMake,
    onRemake,
    onPublish,
    said = null,
    vendor = '',
}: {
    said?: string | null;
    vendor?: string;
    state: StudioLesson['video']['state'];
    presenter: string;
    live: boolean;
    blocked: boolean;
    estimate: number;
    busy: boolean;
    canPublish: boolean;
    onMake: () => void;
    onRemake: () => void;
    onPublish: () => void;
}) {
    const { t } = useTranslation();
    const box =
        'flex min-w-0 flex-col gap-4 rounded-reos-lg border p-5 sm:flex-row sm:items-center sm:justify-between';

    if (state === 'making') {
        return (
            <div className={cn(box, 'border-border bg-card')} role="status">
                <div className="flex items-start gap-3">
                    <Loader2
                        aria-hidden
                        className="mt-0.5 size-6 shrink-0 text-reos-action motion-safe:animate-spin"
                    />
                    <div>
                        <p className="font-semibold">
                            {t('courseStudio.video.making.title', {
                                presenter,
                            })}
                        </p>
                        <p className="text-muted-foreground">
                            {t('courseStudio.video.making.body')}
                        </p>
                    </div>
                </div>
            </div>
        );
    }

    if (state === 'review') {
        return (
            <div className={cn(box, 'border-transparent bg-reos-action-tint')}>
                <div>
                    <p className="font-semibold text-reos-action-pressed">
                        {t('courseStudio.video.review.title')}
                    </p>
                    <p className="text-reos-text-body">
                        {t('courseStudio.video.review.body')}
                    </p>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button
                        variant="outline"
                        onClick={onRemake}
                        disabled={busy}
                    >
                        <RefreshCw aria-hidden />
                        {t('courseStudio.video.remake')}
                    </Button>
                    <Button
                        onClick={onPublish}
                        disabled={!canPublish}
                        className="shrink-0 whitespace-nowrap"
                    >
                        {t('courseStudio.video.review.publish')}
                    </Button>
                </div>
            </div>
        );
    }

    if (state === 'ready') {
        return (
            <div className={cn(box, 'border-border bg-card')}>
                <div>
                    <p className="font-semibold">
                        {t('courseStudio.video.ready.title', { presenter })}
                    </p>
                    <p className="text-muted-foreground">
                        {t('courseStudio.video.ready.body')}
                    </p>
                </div>
                <Button
                    variant="outline"
                    onClick={onRemake}
                    disabled={busy || blocked}
                >
                    <RefreshCw aria-hidden />
                    {t('courseStudio.video.remake')}
                </Button>
            </div>
        );
    }

    if (state === 'none') {
        return (
            <p className="rounded-reos-lg border border-border bg-card p-5 text-muted-foreground">
                {t('courseStudio.video.none')}
            </p>
        );
    }

    // A placeholder, or a video that failed: make the real one.
    return (
        <div
            className={cn(
                box,
                state === 'failed'
                    ? 'border-transparent bg-reos-tone-danger-bg'
                    : 'border-border bg-card',
            )}
        >
            {/* A vendor's long message wraps inside the box on a phone (S23.25). */}
            <div className="flex min-w-0 items-start gap-3 [overflow-wrap:anywhere]">
                {state === 'failed' ? null : (
                    <Clapperboard
                        aria-hidden
                        className="mt-0.5 size-6 shrink-0 text-reos-action"
                    />
                )}
                <div>
                    <p className="font-semibold">
                        {state === 'failed'
                            ? t('courseStudio.video.failed.title')
                            : t('courseStudio.video.placeholder.title', {
                                  presenter,
                              })}
                    </p>
                    <p
                        className={
                            state === 'failed'
                                ? 'text-reos-tone-danger-fg'
                                : 'text-muted-foreground'
                        }
                    >
                        {state === 'failed'
                            ? said
                                ? t('courseStudio.video.failed.said', {
                                      vendor,
                                      message: said,
                                  })
                                : t('courseStudio.video.failed.body', {
                                      vendor,
                                  })
                            : blocked
                              ? t('courseStudio.video.blocked')
                              : !live
                                ? t('courseStudio.video.notConnected')
                                : t('courseStudio.video.placeholder.body', {
                                      length: duration(estimate),
                                  })}
                    </p>
                </div>
            </div>
            <Button
                onClick={onMake}
                disabled={busy || blocked || !live}
                className="shrink-0 whitespace-nowrap"
            >
                <Sparkles aria-hidden />
                {state === 'failed'
                    ? t('courseStudio.video.failed.again')
                    : t('courseStudio.video.placeholder.make')}
            </Button>
        </div>
    );
}
