import { ListChecks } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { statusTone } from '@/components/builder/types';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { OutlineUnit } from './types';

/**
 * A unit's check (course studio, S23.23): after its lessons, learners get a
 * recap quiz of the unit's questions and its flashcards. Shows how many are
 * approved and takes the reviewer to each lesson's quiz.
 */
export function UnitCheck({
    unit,
    onOpenQuiz,
}: {
    unit: OutlineUnit;
    onOpenQuiz: (lessonId: number) => void;
}) {
    const { t } = useTranslation();
    const check = unit.checkpoint ?? {
        questions: 0,
        approved: 0,
        flashcards: 0,
    };
    const percent =
        check.questions === 0
            ? 0
            : Math.round((check.approved / check.questions) * 100);

    return (
        <article
            aria-labelledby="studio-unit-check"
            className="space-y-5 rounded-reos-lg border border-border bg-card p-6"
        >
            <div className="flex items-start gap-4">
                <span
                    aria-hidden
                    className="inline-flex size-12 shrink-0 items-center justify-center rounded-reos-md bg-reos-tone-warning-bg text-reos-tone-warning-fg"
                >
                    <ListChecks className="size-6" />
                </span>
                <div>
                    <h2
                        id="studio-unit-check"
                        className="font-display text-2xl font-bold tracking-tight"
                    >
                        {t('courseStudio.check.heading', { unit: unit.title })}
                    </h2>
                    <p className="mt-1 text-muted-foreground">
                        {t('courseStudio.check.body')}
                    </p>
                </div>
            </div>

            <dl className="grid gap-3 sm:grid-cols-3">
                <div className="rounded-reos-md border border-border p-4">
                    <dt className="text-sm text-muted-foreground">
                        {t('courseStudio.check.questions')}
                    </dt>
                    <dd className="mt-1 font-display text-3xl font-bold tabular-nums">
                        {check.questions}
                    </dd>
                </div>
                <div className="rounded-reos-md border border-border p-4">
                    <dt className="text-sm text-muted-foreground">
                        {t('courseStudio.check.approved')}
                    </dt>
                    <dd className="mt-1 font-display text-3xl font-bold tabular-nums">
                        {percent}%
                    </dd>
                </div>
                <div className="rounded-reos-md border border-border p-4">
                    <dt className="text-sm text-muted-foreground">
                        {t('courseStudio.check.cards')}
                    </dt>
                    <dd className="mt-1 font-display text-3xl font-bold tabular-nums">
                        {check.flashcards}
                    </dd>
                </div>
            </dl>

            <div className="space-y-2">
                <h3 className="font-semibold">
                    {t('courseStudio.check.byLesson')}
                </h3>
                <ul className="divide-y divide-border rounded-reos-md border border-border">
                    {unit.lessons.map((lesson) => (
                        <li
                            key={lesson.id}
                            className="flex flex-wrap items-center justify-between gap-3 p-3"
                        >
                            <span className="min-w-0 flex-1">
                                <span className="block font-medium">
                                    {lesson.title}
                                </span>
                                <span className="text-sm text-muted-foreground">
                                    {lesson.to_review > 0
                                        ? t('courseStudio.outline.items', {
                                              count: lesson.to_review,
                                          })
                                        : lesson.ai
                                          ? t('courseStudio.check.allReviewed')
                                          : t('courseStudio.check.noQuiz')}
                                </span>
                            </span>
                            <span
                                className={cn(
                                    'inline-flex rounded-reos-pill px-2.5 py-0.5 text-sm font-semibold',
                                    statusTone(lesson.status),
                                )}
                            >
                                {t(`courseStudio.status.${lesson.status}`)}
                            </span>
                            {lesson.ai ? (
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => onOpenQuiz(lesson.id)}
                                >
                                    {t('courseStudio.check.openQuiz')}
                                </Button>
                            ) : null}
                        </li>
                    ))}
                </ul>
            </div>
        </article>
    );
}
