import { router } from '@inertiajs/react';
import { Check, CheckCircle2, ExternalLink, RotateCcw } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { statusTone } from '@/components/builder/types';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { publish, render } from '@/routes/builder/review';
import { QuizPanel } from './quiz-panel';
import { ScriptPanel } from './script-panel';
import type { QuizOptions, StudioLesson, StudioVideoSettings } from './types';
import { VideoPanel } from './video-panel';

export type Tab = 'video' | 'script' | 'quiz';

/**
 * One lesson in the course studio (S23.23): where it stands (script,
 * review, video, published), its video, script, and quiz and cards in
 * tabs, and a footer with the one thing that finishes it: Publish.
 */
export function LessonWorkspace({
    data,
    settings,
    quiz,
    presenter,
    learnerUrl,
    initialTab,
}: {
    data: StudioLesson;
    settings: StudioVideoSettings;
    quiz: QuizOptions;
    presenter: string;
    learnerUrl: string | null;
    /** The tab to open on, e.g. the quiz from a unit check. */
    initialTab?: Tab;
}) {
    const { t } = useTranslation();
    const locked = data.version.review_state === 'approved';
    const openLines = data.lines.filter((l) => l.status !== 'approved').length;
    const openItems =
        data.items.filter((i) => i.status === 'to_review').length +
        data.questions.filter((q) => q.status === 'to_review').length;
    // Open on what needs doing: the script while lines wait, else the video.
    const first: Tab = initialTab ?? (openLines > 0 ? 'script' : 'video');
    const [tab, setTab] = useState<Tab>(first);
    // eslint-disable-next-line react-hooks/exhaustive-deps
    useEffect(() => setTab(first), [data.lesson.id, initialTab]);

    const steps: {
        key: 'script' | 'review' | 'video' | 'published';
        done: boolean;
        note: string;
    }[] = [
        {
            key: 'script',
            done: data.lines.length > 0,
            note: t('courseStudio.steps.lines', { count: data.lines.length }),
        },
        {
            key: 'review',
            done: openLines === 0 && openItems === 0,
            note:
                openLines + openItems === 0
                    ? t('courseStudio.steps.reviewed')
                    : t('courseStudio.steps.left', {
                          count: openLines + openItems,
                      }),
        },
        {
            key: 'video',
            done: ['ready', 'review'].includes(data.video.state),
            note: t(`courseStudio.video.states.${data.video.state}`),
        },
        {
            key: 'published',
            done: data.lesson.status === 'approved',
            note:
                data.lesson.status === 'approved'
                    ? t('courseStudio.steps.live')
                    : t('courseStudio.steps.notYet'),
        },
    ];

    const tabs: { key: Tab; label: string; count: number }[] = [
        { key: 'video', label: t('courseStudio.tabs.video'), count: 0 },
        {
            key: 'script',
            label: t('courseStudio.tabs.script'),
            count: openLines,
        },
        { key: 'quiz', label: t('courseStudio.tabs.quiz'), count: openItems },
    ];

    return (
        <article
            aria-labelledby="studio-lesson-title"
            className="flex min-w-0 flex-col rounded-reos-lg border border-border bg-card"
        >
            <header className="space-y-4 border-b border-border p-5">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="min-w-0">
                        <h2
                            id="studio-lesson-title"
                            className="font-display text-2xl font-bold tracking-tight"
                        >
                            {data.lesson.title}
                        </h2>
                        <p className="mt-1 text-muted-foreground">
                            {t('courseStudio.lesson.version', {
                                version: data.version.version,
                                count: data.versions.length,
                            })}
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <span
                            className={cn(
                                'inline-flex rounded-reos-pill px-3 py-1 text-sm font-semibold',
                                statusTone(data.lesson.status),
                            )}
                        >
                            {t(`courseStudio.status.${data.lesson.status}`)}
                        </span>
                        {learnerUrl ? (
                            <Button variant="outline" asChild>
                                <a
                                    href={learnerUrl}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <ExternalLink aria-hidden />
                                    {t('courseStudio.lesson.asLearner')}
                                </a>
                            </Button>
                        ) : null}
                    </div>
                </div>

                <ol className="grid grid-cols-2 gap-2 md:grid-cols-4">
                    {steps.map((step, i) => (
                        <li
                            key={step.key}
                            className={cn(
                                'flex items-center gap-3 rounded-reos-md border px-3 py-2',
                                step.done
                                    ? 'border-transparent bg-reos-tone-success-bg'
                                    : 'border-border',
                            )}
                        >
                            <span
                                aria-hidden
                                className={cn(
                                    'inline-flex size-7 shrink-0 items-center justify-center rounded-full text-sm font-bold',
                                    step.done
                                        ? 'bg-reos-success text-white'
                                        : 'bg-reos-surface-muted text-muted-foreground',
                                )}
                            >
                                {step.done ? (
                                    <Check className="size-4" />
                                ) : (
                                    i + 1
                                )}
                            </span>
                            <span className="min-w-0">
                                <span className="block text-sm font-semibold">
                                    {t(`courseStudio.steps.${step.key}`)}
                                    <span className="sr-only">
                                        {': '}
                                        {step.done
                                            ? t('courseStudio.steps.done')
                                            : t('courseStudio.steps.todo')}
                                    </span>
                                </span>
                                <span className="block truncate text-sm text-muted-foreground">
                                    {step.note}
                                </span>
                            </span>
                        </li>
                    ))}
                </ol>

                <div
                    role="tablist"
                    aria-label={t('courseStudio.tabs.label')}
                    className="-mb-5 flex gap-1 overflow-x-auto"
                >
                    {tabs.map((item) => (
                        <button
                            key={item.key}
                            type="button"
                            role="tab"
                            id={`studio-tab-${item.key}`}
                            aria-selected={tab === item.key}
                            aria-controls={`studio-panel-${item.key}`}
                            onClick={() => setTab(item.key)}
                            className={cn(
                                'inline-flex min-h-touch items-center gap-2 border-b-2 px-4 font-semibold whitespace-nowrap transition-colors',
                                tab === item.key
                                    ? 'border-reos-action text-foreground'
                                    : 'border-transparent text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {item.label}
                            {item.count > 0 ? (
                                <span className="rounded-reos-pill bg-reos-action-tint px-2 text-sm text-reos-action-pressed tabular-nums">
                                    {item.count}
                                </span>
                            ) : null}
                        </button>
                    ))}
                </div>
            </header>

            <div
                role="tabpanel"
                id={`studio-panel-${tab}`}
                aria-labelledby={`studio-tab-${tab}`}
                className="flex-1 bg-reos-page p-5"
            >
                {data.version.review_state === 'sent_back' &&
                data.version.review_note ? (
                    <p className="mb-4 rounded-reos-md bg-reos-tone-warning-bg p-3 text-reos-tone-warning-fg">
                        {t('review.page.sentBackNote', {
                            note: data.version.review_note,
                        })}
                    </p>
                ) : null}
                {tab === 'video' ? (
                    <VideoPanel
                        data={data}
                        settings={settings}
                        presenter={presenter}
                    />
                ) : tab === 'script' ? (
                    <ScriptPanel data={data} locked={locked} />
                ) : (
                    <QuizPanel data={data} options={quiz} locked={locked} />
                )}
            </div>

            <footer className="sticky bottom-0 flex flex-wrap items-center justify-between gap-3 rounded-b-reos-lg border-t border-border bg-card/95 p-4 backdrop-blur">
                <p
                    className={cn(
                        'min-w-0 flex-1',
                        locked || data.blockers.length === 0
                            ? 'text-reos-success'
                            : 'text-muted-foreground',
                    )}
                >
                    {locked
                        ? t('courseStudio.footer.published')
                        : data.blockers.length === 0
                          ? t('courseStudio.footer.ready')
                          : data.blockers.map((b) => b.text).join(' · ')}
                </p>
                {locked ? null : (
                    <div className="flex flex-wrap gap-2">
                        {data.pending_rerecord > 0 ? (
                            <Button
                                variant="outline"
                                onClick={() =>
                                    router.post(
                                        render(data.lesson.id).url,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <RotateCcw aria-hidden />
                                {t('review.page.renderAgain', {
                                    count: data.pending_rerecord,
                                })}
                            </Button>
                        ) : null}
                        <Button
                            disabled={data.blockers.length > 0}
                            onClick={() =>
                                router.post(
                                    publish(data.lesson.id).url,
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            <CheckCircle2 aria-hidden />
                            {t('courseStudio.footer.publish')}
                        </Button>
                    </div>
                )}
            </footer>
        </article>
    );
}
