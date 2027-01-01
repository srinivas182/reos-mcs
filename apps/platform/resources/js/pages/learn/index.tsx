import { Form, Head, Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    CheckCircle2,
    GraduationCap,
    PlayCircle,
    Search,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useActiveRole } from '@/hooks/use-active-role';
import { EmptyState } from '@/components/empty-state';
import { KnowledgeResults } from '@/components/knowledge-results';
import { type CoursePick, CoursePicks } from '@/components/learn/course-picks';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { CourseType, Language, SearchHit } from '@/lib/content';
import { index as classesIndex } from '@/routes/classes';
import { index, lesson as openLesson } from '@/routes/learn';

type Course = {
    id: number;
    title: string;
    type: CourseType;
    hours: number | null;
    /** The approval in force in the state (CE and qualifying only, A7.1). */
    credit: { number: string; hours: number | null } | null;
    lessons: {
        id: number;
        title: string;
        minutes: number | null;
        language: Language;
        /** Seat time complete (A8.2). */
        done?: boolean;
    }[];
    progress?: { percent: number; completed: boolean };
};

/** Where a search result opens: the lesson at its page, moment or heading. */
export const learnerHref = (hit: SearchHit) =>
    openLesson(hit.lesson_id, {
        query: {
            ...(hit.page !== null ? { page: hit.page } : {}),
            ...(hit.seconds !== null ? { t: hit.seconds } : {}),
            ...(hit.heading !== null &&
            hit.page === null &&
            hit.seconds === null
                ? { heading: hit.heading }
                : {}),
        },
    });

/**
 * Learn (A5.3b; candidate "Courses", agent "Learn and CE"): the live courses
 * for the person's state, and a search inside every lesson whose results
 * open at the page, moment or heading.
 */
export default function Learn({
    courses,
    picks = [],
    search,
}: {
    courses: Course[];
    /** Picked for an agent (A14.2); empty for other roles. */
    picks?: CoursePick[];
    search: {
        q: string;
        language: Language | null;
        results: SearchHit[] | null;
    };
}) {
    const { t } = useTranslation();
    // The page carries the menu's name: Courses for candidates (S23.15, B335).
    const title =
        useActiveRole() === 'candidate' ? t('nav.courses') : t('learn.title');
    const { region, sessions } = usePage().props;
    const state = region?.name ?? '';

    return (
        <>
            <Head title={title} />

            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={title}
                    description={t('learn.description', { state })}
                />

                <CoursePicks
                    picks={picks}
                    lessonHref={(id) => openLesson(id).url}
                />

                <section className="space-y-4 rounded-reos-lg border border-border bg-card p-5">
                    <Form
                        action={index().url}
                        method="get"
                        options={{ preserveScroll: true }}
                        className="flex flex-wrap items-end gap-3"
                    >
                        <div className="grid min-w-64 flex-1 gap-2">
                            <Label htmlFor="learn-q">
                                {t('learn.searchLabel')}
                            </Label>
                            <Input
                                id="learn-q"
                                name="q"
                                type="search"
                                defaultValue={search.q}
                                maxLength={300}
                            />
                        </div>
                        <Button type="submit">
                            <Search aria-hidden />
                            {t('learn.searchButton')}
                        </Button>
                    </Form>
                    {search.results !== null ? (
                        <KnowledgeResults
                            query={search.q}
                            results={search.results}
                            lessonHref={learnerHref}
                        />
                    ) : null}
                </section>

                <section className="space-y-3">
                    <h2 className="text-lg font-semibold">
                        {t('learn.coursesTitle')}
                    </h2>
                    {courses.length === 0 ? (
                        <EmptyState
                            icon={BookOpen}
                            title={t('learn.emptyTitle', { state })}
                            description={t('learn.empty')}
                        />
                    ) : (
                        <div className="grid gap-4 md:grid-cols-2">
                            {courses.map((course) => (
                                <CourseCard
                                    key={course.id}
                                    course={course}
                                    state={state}
                                    sessions={sessions !== null}
                                />
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

/**
 * One course on Learn (S23.23): a cover with the title, what it counts for
 * and how far the learner is, a Continue button to the next lesson, and
 * the lessons, the first few shown and the rest a click away.
 */
function CourseCard({
    course,
    state,
    sessions,
}: {
    course: Course;
    state: string;
    sessions: boolean;
}) {
    const { t } = useTranslation();
    const [all, setAll] = useState(false);
    const FIRST = 5;
    const percent = course.progress?.percent ?? 0;
    const next = course.lessons.find((l) => !l.done) ?? course.lessons[0];
    const started = course.lessons.some((l) => l.done) || percent > 0;
    const shown = all ? course.lessons : course.lessons.slice(0, FIRST);
    const meta = [
        // No CE or qualifying label without an approval in force (A7.1).
        course.credit
            ? t('learn.credit', {
                  type: t(`content.types.${course.type}`),
                  number: course.credit.number,
              })
            : course.type === 'ce' || course.type === 'qualifying'
              ? t('learn.noCredit', { state })
              : t(`content.types.${course.type}`),
        course.hours !== null
            ? t('learn.hours', { count: course.hours })
            : null,
        t('learn.lessons', { count: course.lessons.length }),
    ]
        .filter(Boolean)
        .join(' · ');

    return (
        <article className="rounded-reos-xl flex min-w-0 flex-col overflow-hidden border border-border bg-card">
            <div className="space-y-4 bg-reos-hero-bg p-5 text-reos-hero-text">
                <div className="flex items-start gap-4">
                    <span
                        aria-hidden
                        className="inline-flex size-12 shrink-0 items-center justify-center rounded-reos-lg bg-white/10"
                    >
                        <GraduationCap className="size-6" />
                    </span>
                    <div className="min-w-0">
                        <h3 className="font-display text-xl font-bold tracking-tight">
                            {course.title}
                        </h3>
                        <p className="text-sm text-reos-hero-muted">{meta}</p>
                    </div>
                </div>
                <div className="flex items-center gap-3">
                    <div
                        role="progressbar"
                        aria-label={t('player.course.label', {
                            title: course.title,
                        })}
                        aria-valuemin={0}
                        aria-valuemax={100}
                        aria-valuenow={percent}
                        className="h-2 flex-1 overflow-hidden rounded-reos-pill bg-reos-hero-track"
                    >
                        <div
                            className="h-full rounded-reos-pill bg-reos-hero-progress"
                            style={{ width: `${percent}%` }}
                        />
                    </div>
                    <span className="text-sm text-reos-hero-muted tabular-nums">
                        {course.progress?.completed
                            ? t('player.course.done')
                            : t('player.course.percent', { percent })}
                    </span>
                </div>
                {next ? (
                    <Button asChild className="w-full max-w-full sm:w-auto">
                        <Link href={openLesson(next.id)}>
                            <PlayCircle aria-hidden />
                            <span className="truncate">
                                {started
                                    ? t('learn.card.continue', {
                                          lesson: next.title,
                                      })
                                    : t('learn.card.start', {
                                          lesson: next.title,
                                      })}
                            </span>
                        </Link>
                    </Button>
                ) : null}
            </div>
            <ul className="flex-1 divide-y divide-border px-5">
                {shown.map((item) => (
                    <li key={item.id}>
                        <Link
                            href={openLesson(item.id)}
                            className="flex min-h-12 items-center justify-between gap-3 py-2 font-medium text-primary underline-offset-4 hover:underline"
                        >
                            <span className="flex items-center gap-2">
                                {item.done ? (
                                    <CheckCircle2
                                        aria-label={t(
                                            'player.course.lessonDone',
                                        )}
                                        className="size-5 shrink-0 text-reos-success"
                                    />
                                ) : null}
                                {item.title}
                            </span>
                            <span className="shrink-0 text-sm font-normal text-muted-foreground">
                                {[
                                    item.minutes !== null
                                        ? t('learn.minutes', {
                                              count: item.minutes,
                                          })
                                        : null,
                                    item.language !== 'en'
                                        ? t(
                                              `content.languages.${item.language}`,
                                          )
                                        : null,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
            <div className="flex flex-wrap items-center gap-3 px-5 pb-4">
                {course.lessons.length > FIRST ? (
                    <Button
                        variant="ghost"
                        onClick={() => setAll(!all)}
                        aria-expanded={all}
                    >
                        {all
                            ? t('learn.card.fewer')
                            : t('learn.card.all', {
                                  count: course.lessons.length,
                              })}
                    </Button>
                ) : null}
                {/* The course's live classes (A10.2b, L12), once video rooms are on. */}
                {sessions ? (
                    <Link
                        href={classesIndex({ query: { course: course.id } })}
                        className="inline-flex min-h-12 items-center gap-2 font-medium text-primary underline-offset-4 hover:underline"
                    >
                        <Users aria-hidden className="size-5" />
                        {t('learn.liveClasses')}
                    </Link>
                ) : null}
            </div>
        </article>
    );
}
