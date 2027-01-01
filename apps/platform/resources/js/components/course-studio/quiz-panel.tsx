import { router } from '@inertiajs/react';
import { Check, ListChecks, Pencil, X } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { statusTone } from '@/components/builder/types';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { QuestionDialog } from '@/components/review/question-dialog';
import { ReviewItems } from '@/components/review/review-items';
import type { QuestionRow } from '@/components/review/types';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import { decide } from '@/routes/builder/questions';
import { approveQuestions } from '@/routes/builder/studio';
import type { QuizOptions, StudioLesson } from './types';

/**
 * The lesson's quiz and cards (course studio, S23.23): each question as the
 * learner will see it, with the right answer, why, and its source, approved,
 * edited or rejected right here; then the check-ins and flashcards.
 */
export function QuizPanel({
    data,
    options,
    locked,
}: {
    data: StudioLesson;
    options: QuizOptions;
    locked: boolean;
}) {
    const { t } = useTranslation();
    const [editing, setEditing] = useState<QuestionRow | null>(null);
    const [rejecting, setRejecting] = useState<QuestionRow | null>(null);
    const waiting = data.questions.filter((q) => q.status === 'to_review');

    return (
        <div className="space-y-6">
            <section className="space-y-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h3 className="text-lg font-semibold">
                        {t('courseStudio.quiz.questions', {
                            count: data.questions.length,
                        })}
                    </h3>
                    {waiting.length > 0 ? (
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.post(
                                    approveQuestions(data.lesson.id).url,
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            <Check aria-hidden />
                            {t('courseStudio.quiz.approveAll', {
                                count: waiting.length,
                            })}
                        </Button>
                    ) : null}
                </div>
                {data.questions.length === 0 ? (
                    <EmptyState
                        icon={ListChecks}
                        title={t('courseStudio.quiz.emptyTitle')}
                        description={t('courseStudio.quiz.empty')}
                    />
                ) : (
                    <ol className="grid gap-3 xl:grid-cols-2">
                        {data.questions.map((q, i) => (
                            <li key={q.id}>
                                <Question
                                    number={i + 1}
                                    question={q}
                                    onEdit={() => setEditing(q)}
                                    onReject={() => setRejecting(q)}
                                />
                            </li>
                        ))}
                    </ol>
                )}
            </section>

            {data.items.length > 0 ? (
                <ReviewItems
                    lessonId={data.lesson.id}
                    items={data.items}
                    locked={locked}
                />
            ) : null}

            <QuestionDialog
                question={editing}
                topics={options.topics}
                difficulties={options.difficulties}
                portions={options.portions}
                onClose={() => setEditing(null)}
            />
            <RejectDialog
                question={rejecting}
                onClose={() => setRejecting(null)}
            />
        </div>
    );
}

function Question({
    number,
    question,
    onEdit,
    onReject,
}: {
    number: number;
    question: QuestionRow;
    onEdit: () => void;
    onReject: () => void;
}) {
    const { t } = useTranslation();
    const en = question.en;

    return (
        <article className="flex h-full flex-col gap-3 rounded-reos-lg border border-border bg-card p-4">
            <div className="flex items-start justify-between gap-2">
                <p className="font-semibold">
                    <span className="mr-2 text-muted-foreground tabular-nums">
                        {number}.
                    </span>
                    {en?.prompt}
                </p>
                <span
                    className={cn(
                        'inline-flex shrink-0 rounded-reos-pill px-2.5 py-0.5 text-sm font-semibold',
                        statusTone(question.status),
                    )}
                >
                    {t(`courseStudio.quiz.status.${question.status}`)}
                </span>
            </div>
            <ul className="space-y-1.5">
                {(en?.options ?? []).map((option, i) => (
                    <li
                        key={i}
                        className={cn(
                            'flex items-start gap-2 rounded-reos-md px-3 py-2',
                            i === question.correct
                                ? 'bg-reos-tone-success-bg text-reos-tone-success-fg'
                                : 'bg-reos-surface-muted',
                        )}
                    >
                        {i === question.correct ? (
                            <Check
                                aria-hidden
                                className="mt-0.5 size-4 shrink-0"
                            />
                        ) : (
                            <span aria-hidden className="size-4 shrink-0" />
                        )}
                        <span>
                            {option}
                            {i === question.correct ? (
                                <span className="sr-only">
                                    {' '}
                                    {t('courseStudio.quiz.correct')}
                                </span>
                            ) : null}
                        </span>
                    </li>
                ))}
            </ul>
            {en?.explanation ? (
                <p className="text-muted-foreground">{en.explanation}</p>
            ) : null}
            {question.source ? (
                <p className="text-sm text-muted-foreground">
                    {t('courseStudio.quiz.source', { source: question.source })}
                </p>
            ) : null}
            {question.status === 'to_review' ? (
                <div className="mt-auto flex flex-wrap gap-2 pt-1">
                    <Button
                        size="sm"
                        onClick={() =>
                            router.post(
                                decide(question.id).url,
                                { decision: 'approve' },
                                { preserveScroll: true },
                            )
                        }
                    >
                        <Check aria-hidden />
                        {t('courseStudio.quiz.approve')}
                    </Button>
                    <Button size="sm" variant="outline" onClick={onEdit}>
                        <Pencil aria-hidden />
                        {t('courseStudio.quiz.edit')}
                    </Button>
                    <Button size="sm" variant="ghost" onClick={onReject}>
                        <X aria-hidden />
                        {t('courseStudio.quiz.reject')}
                    </Button>
                </div>
            ) : null}
        </article>
    );
}

function RejectDialog({
    question,
    onClose,
}: {
    question: QuestionRow | null;
    onClose: () => void;
}) {
    const { t } = useTranslation();
    const [reason, setReason] = useState('');
    const [error, setError] = useState<string | null>(null);

    return (
        <Dialog
            open={question !== null}
            onOpenChange={(o) => (o ? null : onClose())}
        >
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {t('courseStudio.quiz.rejectTitle')}
                    </DialogTitle>
                </DialogHeader>
                <form
                    className="space-y-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        if (question === null) {
                            return;
                        }
                        router.post(
                            decide(question.id).url,
                            { decision: 'reject', reason },
                            {
                                preserveScroll: true,
                                onSuccess: () => {
                                    setReason('');
                                    onClose();
                                },
                                onError: (errors) =>
                                    setError(errors.reason ?? null),
                            },
                        );
                    }}
                >
                    <div className="grid gap-2">
                        <Label htmlFor="studio-reject-reason">
                            {t('courseStudio.quiz.rejectLabel')}
                        </Label>
                        <Textarea
                            id="studio-reject-reason"
                            value={reason}
                            maxLength={500}
                            onChange={(e) => {
                                setReason(e.target.value);
                                setError(null);
                            }}
                        />
                        <InputError message={error ?? undefined} />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            {t('courseStudio.cost.cancel')}
                        </Button>
                        <Button type="submit">
                            {t('courseStudio.quiz.reject')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
