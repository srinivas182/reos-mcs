import { Link } from '@inertiajs/react';
import { ChartColumn } from 'lucide-react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { lesson as lessonRoute } from '@/routes/learn';
import type { Insights, NudgeValues, TopicRow } from './types';

const card = 'space-y-4 rounded-reos-lg border border-border bg-card p-5';
const select =
    'h-12 w-full rounded-reos-md border border-input bg-background px-3 text-base';

/**
 * Insights (A18.3, instructor journey; the done-when): the topics and
 * questions the instructor's students missed most in the last 30 days, the
 * lesson to review, and a nudge to the students who missed a topic.
 */
export function InsightsView({
    insights,
    onNudge,
    errors = {},
}: {
    insights: Insights;
    onNudge: (values: NudgeValues, done: () => void) => void;
    errors?: Partial<Record<keyof NudgeValues, string>>;
}) {
    const { t } = useTranslation();
    const [open, setOpen] = useState<TopicRow['topic'] | null>(null);
    // Nudged this visit: the button says so (S23.12, B243).
    const [sent, setSent] = useState<TopicRow['topic'][]>([]);

    if (insights.topics.length === 0) {
        return (
            <EmptyState
                icon={ChartColumn}
                title={t('teaching.insights.empty.title')}
                description={t('teaching.insights.empty.description')}
            />
        );
    }

    return (
        <div className="space-y-6">
            <p className="text-body text-muted-foreground">
                {t('teaching.insights.summary', {
                    answers: insights.answers,
                    students: insights.students,
                })}
            </p>
            <section className={card} aria-labelledby="insights-topics">
                <h2 id="insights-topics" className="text-lg font-semibold">
                    {t('teaching.insights.topics')}
                </h2>
                <ol className="divide-y divide-border">
                    {insights.topics.map((topic) => (
                        <li key={topic.topic} className="space-y-3 py-4">
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div className="space-y-1">
                                    <p className="font-medium">
                                        {t(`practice.topics.${topic.topic}`)}
                                    </p>
                                    <p className="text-body text-muted-foreground">
                                        {t('teaching.insights.topicLine', {
                                            missed: topic.missed,
                                            answered: topic.answered,
                                            students: topic.students,
                                        })}
                                    </p>
                                    <p className="text-body">
                                        {/* The lesson opens from here (S23.15, B352). */}
                                        {topic.lesson ? (
                                            <>
                                                {t(
                                                    'teaching.insights.lessonLabel',
                                                )}{' '}
                                                <Link
                                                    href={
                                                        lessonRoute(
                                                            topic.lesson.id,
                                                        ).url
                                                    }
                                                    className="font-medium text-primary underline underline-offset-4"
                                                >
                                                    {topic.lesson.title}
                                                </Link>
                                            </>
                                        ) : (
                                            t('teaching.insights.noLesson')
                                        )}
                                    </p>
                                </div>
                                {open === topic.topic ? null : sent.includes(
                                      topic.topic,
                                  ) ? (
                                    <Button variant="outline" disabled>
                                        {t('teaching.insights.nudged')}
                                    </Button>
                                ) : (
                                    <Button
                                        variant="outline"
                                        aria-label={t(
                                            'teaching.insights.nudgeTopic',
                                            {
                                                topic: t(
                                                    `practice.topics.${topic.topic}`,
                                                ),
                                            },
                                        )}
                                        onClick={() => setOpen(topic.topic)}
                                    >
                                        {t('teaching.insights.nudge')}
                                    </Button>
                                )}
                            </div>
                            {open === topic.topic ? (
                                <NudgeForm
                                    topic={topic}
                                    lessons={insights.lessons}
                                    errors={errors}
                                    onCancel={() => setOpen(null)}
                                    onSend={(values) =>
                                        onNudge(values, () => {
                                            setOpen(null);
                                            setSent((now) => [
                                                ...now,
                                                topic.topic,
                                            ]);
                                        })
                                    }
                                />
                            ) : null}
                        </li>
                    ))}
                </ol>
            </section>
            {insights.questions.length > 0 ? (
                <section className={card} aria-labelledby="insights-questions">
                    <h2
                        id="insights-questions"
                        className="text-lg font-semibold"
                    >
                        {t('teaching.insights.questions')}
                    </h2>
                    <ol className="divide-y divide-border">
                        {insights.questions.map((q) => (
                            <li key={q.id} className="space-y-1 py-3">
                                <p>{q.question}</p>
                                <p className="text-body text-muted-foreground">
                                    {t(`practice.topics.${q.topic}`)} ·{' '}
                                    {t('teaching.insights.questionLine', {
                                        missed: q.missed,
                                        answered: q.answered,
                                    })}
                                </p>
                            </li>
                        ))}
                    </ol>
                </section>
            ) : null}
        </div>
    );
}

function NudgeForm({
    topic,
    lessons,
    errors,
    onSend,
    onCancel,
}: {
    topic: TopicRow;
    lessons: Insights['lessons'];
    errors: Partial<Record<keyof NudgeValues, string>>;
    onSend: (values: NudgeValues) => void;
    onCancel: () => void;
}) {
    const { t } = useTranslation();
    const ids = useId();
    const [lesson, setLesson] = useState<string>(
        topic.lesson ? String(topic.lesson.id) : '',
    );
    const [note, setNote] = useState('');

    return (
        <form
            className="space-y-4 rounded-reos-md border border-border p-4"
            aria-label={t('teaching.nudge.title', {
                topic: t(`practice.topics.${topic.topic}`),
            })}
            onSubmit={(e) => {
                e.preventDefault();
                onSend({
                    topic: topic.topic,
                    lesson_id: lesson === '' ? null : Number(lesson),
                    note: note.trim(),
                });
            }}
        >
            <p className="font-medium">
                {t('teaching.nudge.title', {
                    topic: t(`practice.topics.${topic.topic}`),
                })}
            </p>
            <p id={`${ids}-hint`} className="text-body text-muted-foreground">
                {t('teaching.nudge.hint')}
            </p>
            <div className="space-y-2">
                <Label htmlFor={`${ids}-lesson`}>
                    {t('teaching.nudge.lesson')}
                </Label>
                <select
                    id={`${ids}-lesson`}
                    className={select}
                    value={lesson}
                    onChange={(e) => setLesson(e.target.value)}
                >
                    <option value="">{t('teaching.nudge.noLesson')}</option>
                    {lessons.map((l) => (
                        <option key={l.id} value={l.id}>
                            {l.course} · {l.title}
                        </option>
                    ))}
                </select>
                <InputError message={errors.lesson_id} />
            </div>
            <div className="space-y-2">
                <Label htmlFor={`${ids}-note`}>
                    {t('teaching.nudge.note')}
                </Label>
                <Textarea
                    id={`${ids}-note`}
                    value={note}
                    maxLength={500}
                    aria-describedby={`${ids}-hint`}
                    onChange={(e) => setNote(e.target.value)}
                />
                <InputError message={errors.note ?? errors.topic} />
            </div>
            <div className="flex flex-wrap gap-3">
                <Button type="submit">{t('teaching.nudge.send')}</Button>
                <Button type="button" variant="outline" onClick={onCancel}>
                    {t('teaching.nudge.cancel')}
                </Button>
            </div>
        </form>
    );
}
