import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, Target, Users } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { InstructorCard } from '@/components/bookings/instructor-card';
import type { InstructorOffer } from '@/components/bookings/types';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { index as bookings } from '@/routes/bookings';

/**
 * Your mentors (candidate f04, A10.3c): a new agent's own brokerage's
 * mentors with rating, languages and next free hour; Book through 1-on-1
 * sessions. Exam instructors stay available for CE questions. The
 * assigned mentor comes first and is free (A13.1a, screens 114 and 116).
 */
export type MentorGoal = {
    id: number;
    title: string;
    due_date: string | null;
    mentor: string | null;
    done: boolean;
};

export default function MentorsPage({
    brokerage,
    mentors,
    goals = [],
}: {
    brokerage: string | null;
    mentors: (InstructorOffer & { assigned?: boolean; points?: boolean })[];
    goals?: MentorGoal[];
}) {
    const { t, i18n } = useTranslation();
    const day = (d: string) =>
        new Date(`${d}T12:00:00`).toLocaleDateString(i18n.language, {
            weekday: 'short',
            month: 'short',
            day: 'numeric',
        });

    return (
        <>
            <Head title={t('mentors.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('mentors.title')}
                    description={
                        brokerage
                            ? t('mentors.purpose', { brokerage })
                            : t('mentors.purposeNone')
                    }
                    actions={
                        <Button asChild variant="outline">
                            <Link href={bookings().url}>
                                {t('mentors.instructors')}
                            </Link>
                        </Button>
                    }
                />
                {/* Goals set with a mentor (S23.5 B097); they are also on Today as to-dos. */}
                {goals.length > 0 ? (
                    <section
                        aria-labelledby="mentor-goals"
                        className="space-y-2"
                    >
                        <h2 id="mentor-goals" className="text-lg font-semibold">
                            {t('mentors.goals')}
                        </h2>
                        <ul className="space-y-2">
                            {goals.map((g) => (
                                <li
                                    key={g.id}
                                    className="flex items-start gap-2 rounded-reos-md border border-border bg-card p-3"
                                >
                                    {g.done ? (
                                        <CheckCircle2
                                            aria-hidden
                                            className="mt-0.5 size-5 text-muted-foreground"
                                        />
                                    ) : (
                                        <Target
                                            aria-hidden
                                            className="mt-0.5 size-5 text-muted-foreground"
                                        />
                                    )}
                                    <span className="text-base">
                                        {g.title}
                                        <span className="block text-sm text-muted-foreground">
                                            {[
                                                g.mentor
                                                    ? t('mentors.goalFrom', {
                                                          name: g.mentor,
                                                      })
                                                    : null,
                                                g.due_date
                                                    ? t('mentors.goalDue', {
                                                          date: day(g.due_date),
                                                      })
                                                    : null,
                                                g.done
                                                    ? t('mentors.goalDone')
                                                    : null,
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </span>
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                ) : null}
                {mentors.length === 0 ? (
                    <EmptyState
                        icon={Users}
                        title={
                            brokerage
                                ? t('mentors.empty')
                                : t('mentors.noBrokerage')
                        }
                        description={
                            brokerage
                                ? t('mentors.emptyBody', { brokerage })
                                : t('mentors.noBrokerageBody')
                        }
                    />
                ) : (
                    <ul className="grid gap-3 md:grid-cols-2">
                        {mentors.map((m) => (
                            <li key={m.id} className="space-y-2">
                                {m.assigned ? (
                                    <p className="text-base font-semibold">
                                        {t('mentoring.agent.assigned')} ·{' '}
                                        {t('mentoring.agent.free')}
                                    </p>
                                ) : null}
                                <InstructorCard offer={m} />
                                {m.assigned ? (
                                    <p className="text-sm text-muted-foreground">
                                        {t('mentoring.agent.assignedNote')}
                                    </p>
                                ) : m.points && m.price_60 > 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        {t('mentoring.agent.points')}
                                    </p>
                                ) : null}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}
