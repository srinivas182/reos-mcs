import { router } from '@inertiajs/react';
import { Sparkles, X } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '@/components/ui/button';
import { videos as makeVideos } from '@/routes/builder/studio';
import { CostDialog } from './cost-dialog';
import type { OutlineLesson, StudioVideoSettings } from './types';
import { duration } from './types';

/** Lessons whose real video can be made now. */
export function needsVideo(lesson: OutlineLesson): boolean {
    return (
        lesson.ai &&
        lesson.flags === 0 &&
        lesson.lines.total > 0 &&
        ['placeholder', 'failed'].includes(lesson.video.state)
    );
}

/**
 * The bar that appears when lessons are ticked (course studio, S23.23):
 * how many can get a video, the minutes and the cost, and Make videos.
 * Lessons that already have their video, or can't have one yet, are
 * counted out, and the bar says so.
 */
export function SelectionBar({
    courseId,
    lessons,
    settings,
    onClear,
}: {
    courseId: number;
    lessons: OutlineLesson[];
    settings: StudioVideoSettings;
    onClear: () => void;
}) {
    const { t } = useTranslation();
    const [confirm, setConfirm] = useState(false);
    const [busy, setBusy] = useState(false);
    const makeable = lessons.filter(needsVideo);
    const seconds = makeable.reduce((sum, l) => sum + l.video.estimate, 0);

    if (lessons.length === 0) {
        return null;
    }

    return (
        <>
            <div
                role="region"
                aria-label={t('courseStudio.selection.label')}
                className="rounded-reos-xl fixed inset-x-3 bottom-3 z-40 mx-auto flex max-w-3xl flex-wrap items-center gap-3 bg-reos-hero-bg p-3 pl-5 text-reos-hero-text shadow-2xl md:bottom-6"
            >
                {/* On a phone the summary takes the whole first row, the buttons the second (S23.25). */}
                <p className="min-w-0 basis-full sm:flex-1 sm:basis-auto">
                    <span className="font-semibold">
                        {t('courseStudio.selection.count', {
                            count: lessons.length,
                        })}
                    </span>
                    <span className="block text-sm text-reos-hero-muted">
                        {makeable.length === 0
                            ? t('courseStudio.selection.none')
                            : t('courseStudio.selection.summary', {
                                  count: makeable.length * settings.languages,
                                  length: duration(seconds),
                              })}
                    </span>
                </p>
                <Button
                    variant="ghost"
                    onClick={onClear}
                    className="text-reos-hero-text hover:bg-white/10 hover:text-reos-hero-text"
                >
                    <X aria-hidden />
                    {t('courseStudio.selection.clear')}
                </Button>
                <Button
                    onClick={() => setConfirm(true)}
                    disabled={makeable.length === 0 || !settings.live}
                    className="ml-auto whitespace-nowrap"
                >
                    <Sparkles aria-hidden />
                    {t('courseStudio.selection.make')}
                </Button>
            </div>
            <CostDialog
                open={confirm}
                title={t('courseStudio.cost.makeTitle', {
                    count: makeable.length,
                })}
                lessons={makeable.length}
                seconds={seconds}
                settings={settings}
                busy={busy}
                onCancel={() => setConfirm(false)}
                onConfirm={() => {
                    setBusy(true);
                    router.post(
                        makeVideos(courseId).url,
                        { lessons: makeable.map((l) => l.id) },
                        {
                            preserveScroll: true,
                            onSuccess: onClear,
                            onFinish: () => {
                                setBusy(false);
                                setConfirm(false);
                            },
                        },
                    );
                }}
            />
        </>
    );
}
