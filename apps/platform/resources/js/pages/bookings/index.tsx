import { Head, Link, router } from '@inertiajs/react';
import { CalendarCog, GraduationCap } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';
import { BookingRow } from '@/components/bookings/booking-row';
import {
    InstructorCard,
    useSlotText,
} from '@/components/bookings/instructor-card';
import { SendTasksDialog } from '@/components/bookings/send-tasks-dialog';
import type { Booking, InstructorOffer } from '@/components/bookings/types';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { postJson } from '@/lib/content';
import { cancel, hours, rating } from '@/routes/bookings';
import { show as sessionRoute } from '@/routes/sessions';

/**
 * Book an instructor (candidate screen 18 on the web, A10.2a): instructors
 * and mentors with their rating, rate and next free hour; your bookings,
 * to join, pay, cancel or rate. Instructors also reach their hours here.
 */
/** A session coming up that wasn't booked on this page (S23.8, B127). */
type Upcoming = {
    id: string;
    title: string;
    host: string | null;
    starts_at: string;
    minutes: number;
};

export default function BookingsPage({
    instructors,
    bookings,
    upcoming = [],
    can_teach,
    audience = 'instructor',
}: {
    instructors: InstructorOffer[];
    bookings: Booking[];
    upcoming?: Upcoming[];
    can_teach: boolean;
    /** Candidates book instructors; agents book mentors (S23.13, B289). */
    audience?: 'instructor' | 'mentor';
}) {
    const { t } = useTranslation();
    const slot = useSlotText();
    const [error, setError] = useState<string | null>(null);
    const [tasksFor, setTasksFor] = useState<Booking | null>(null);
    const act = async (url: string, body: unknown = {}): Promise<boolean> => {
        try {
            await postJson(url, body);
            setError(null);
            router.reload({ only: ['bookings', 'instructors', 'upcoming'] });

            return true;
        } catch (e) {
            setError(e instanceof Error ? e.message : String(e));

            return false;
        }
    };

    return (
        <>
            <Head
                title={
                    audience === 'mentor'
                        ? t('bookings.mentorTitle')
                        : t('bookings.title')
                }
            />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={
                        audience === 'mentor'
                            ? t('bookings.mentorTitle')
                            : t('bookings.title')
                    }
                    description={
                        audience === 'mentor'
                            ? t('bookings.mentorPurpose')
                            : t('bookings.purpose')
                    }
                    actions={
                        can_teach ? (
                            <Button variant="outline" asChild>
                                <Link href={hours().url}>
                                    <CalendarCog aria-hidden />
                                    {t('bookings.hours.title')}
                                </Link>
                            </Button>
                        ) : undefined
                    }
                />
                {error ? <InputError message={error} /> : null}

                {bookings.length > 0 || upcoming.length > 0 ? (
                    <section
                        aria-labelledby="my-bookings"
                        className="space-y-3"
                    >
                        <h2 id="my-bookings" className="text-lg font-semibold">
                            {t('bookings.mine')}
                        </h2>
                        <ul className="space-y-3">
                            {upcoming.map((u) => (
                                <li
                                    key={u.id}
                                    className="flex flex-wrap items-center justify-between gap-3 rounded-reos-lg border border-border bg-card p-4"
                                >
                                    <div className="min-w-0">
                                        <p className="font-semibold">
                                            {u.host
                                                ? t('bookings.upcoming.with', {
                                                      title: u.title,
                                                      host: u.host,
                                                  })
                                                : u.title}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {`${slot(u.starts_at)} · ${t('bookings.minutes', { count: u.minutes })}`}
                                        </p>
                                    </div>
                                    <Button variant="outline" asChild>
                                        <Link href={sessionRoute(u.id).url}>
                                            {t('bookings.upcoming.open')}
                                        </Link>
                                    </Button>
                                </li>
                            ))}
                            {bookings.map((b) => (
                                <BookingRow
                                    key={b.uuid}
                                    booking={b}
                                    onCancel={() =>
                                        void act(cancel(b.uuid).url).then(
                                            (ok) =>
                                                ok &&
                                                toast.success(
                                                    t('bookings.cancelled'),
                                                ),
                                        )
                                    }
                                    onRate={(stars) =>
                                        void act(rating(b.uuid).url, { stars })
                                    }
                                    onTasks={() => setTasksFor(b)}
                                />
                            ))}
                        </ul>
                    </section>
                ) : null}

                <section aria-labelledby="instructors" className="space-y-3">
                    <h2 id="instructors" className="text-lg font-semibold">
                        {audience === 'mentor'
                            ? t('bookings.mentors')
                            : t('bookings.instructors')}
                    </h2>
                    {instructors.length === 0 ? (
                        <EmptyState
                            icon={GraduationCap}
                            title={
                                audience === 'mentor'
                                    ? t('bookings.mentorEmptyTitle')
                                    : t('bookings.emptyTitle')
                            }
                            description={
                                audience === 'mentor'
                                    ? t('bookings.mentorEmpty')
                                    : t('bookings.empty')
                            }
                        />
                    ) : (
                        <div className="grid gap-3 md:grid-cols-2">
                            {instructors.map((o) => (
                                <InstructorCard key={o.id} offer={o} />
                            ))}
                        </div>
                    )}
                </section>
                <p className="text-sm text-muted-foreground">
                    {t('bookings.rules')}
                </p>
            </div>
            {tasksFor ? (
                <SendTasksDialog
                    booking={tasksFor}
                    onClose={() => setTasksFor(null)}
                    onSent={() => {
                        setTasksFor(null);
                        router.reload({ only: ['bookings'] });
                    }}
                />
            ) : null}
        </>
    );
}
