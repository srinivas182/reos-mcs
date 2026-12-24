import {
    BarChart3,
    CalendarDays,
    Gift,
    GraduationCap,
    UserCheck,
} from 'lucide-react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { browserZone, zoneName } from '@/lib/zone';
import { toast } from 'sonner';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { deleteJson, getJson, postJson, putJson } from '@/lib/content';
import type {
    AssociationEventRow,
    AssociationReports,
    MyAssociation,
    ProgramRow,
    Sponsorships,
} from './types';
import { EventSignUp, usePriceLine } from './event-sign-up';
import { copyText } from '@/lib/copy-text';

const card = 'space-y-4 rounded-reos-lg border border-border bg-card p-5';
const select =
    'h-12 w-full rounded-reos-md border border-input bg-background px-3 text-base';
const errorText = (e: unknown): string =>
    e instanceof Error ? e.message : String(e);

export function useWhen() {
    const { t, i18n } = useTranslation();

    return (iso: string, minutes: number): string =>
        t('associations.events.when', {
            date: new Date(iso).toLocaleString(i18n.language, {
                weekday: 'short',
                month: 'short',
                day: 'numeric',
                hour: 'numeric',
                minute: '2-digit',
                // With the zone's name (S23.6, B010).
                timeZoneName: 'short',
            }),
            minutes,
        });
}

export function useCeNote() {
    const { t } = useTranslation();

    return (e: Pick<AssociationEventRow, 'ce'>): string =>
        e.ce === null
            ? t('associations.events.notCe')
            : t('associations.events.ceNote', {
                  hours: e.ce.hours,
                  course: e.ce.course_number,
              });
}

function useDay() {
    const { i18n } = useTranslation();

    return (d: string): string =>
        new Date(`${d}T12:00:00`).toLocaleDateString(i18n.language, {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
        });
}

export type EventRoutes = {
    store: string;
    destroy: (id: string) => string;
    roster: (id: string) => string;
    attendance: (id: string) => string;
};

/**
 * Events (A18.1b, association journey): schedule, the list, and attendance,
 * which puts the CE completion in each attendee's CE wallet.
 */
export function EventsPanel({
    events,
    routes,
    onChanged,
}: {
    events: AssociationEventRow[];
    routes: EventRoutes;
    onChanged: () => void;
}) {
    const { t, i18n } = useTranslation();
    const ids = useId();
    const when = useWhen();
    const ce = useCeNote();
    const priceLine = usePriceLine();
    const [v, setV] = useState({
        title: '',
        about: '',
        format: 'in_person',
        starts_at: '',
        minutes: '60',
        place: '',
        join_url: '',
        capacity: '',
        ce_course_number: '',
        ce_hours: '',
        ce_course_code: '',
        member_price: '',
        public_price: '',
    });
    const [roster, setRoster] = useState<{
        event: AssociationEventRow;
        rows: { id: number; name: string; attended: boolean }[];
        came: number[];
    } | null>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const set = (key: keyof typeof v) => (e: { target: { value: string } }) =>
        setV({ ...v, [key]: e.target.value });
    const field = (
        key: keyof typeof v,
        label: string,
        type = 'text',
        describedBy?: string,
    ) => (
        <div className="space-y-2">
            <Label htmlFor={`${ids}-${key}`}>{label}</Label>
            <Input
                id={`${ids}-${key}`}
                type={type}
                value={v[key]}
                aria-describedby={describedBy}
                onChange={set(key)}
            />
        </div>
    );
    const run = async (work: () => Promise<void>) => {
        setBusy(true);
        setError(null);
        try {
            await work();
        } catch (e) {
            setError(errorText(e));
        } finally {
            setBusy(false);
        }
    };
    const status = (s: string) =>
        s === 'done'
            ? t('associations.events.statuses.done')
            : s === 'cancelled'
              ? t('associations.events.statuses.cancelled')
              : t('associations.events.statuses.scheduled');

    return (
        <div className="space-y-6">
            <form
                className={card}
                aria-labelledby={`${ids}-new`}
                onSubmit={(e) => {
                    e.preventDefault();
                    void run(async () => {
                        await postJson(routes.store, {
                            title: v.title,
                            about: v.about || null,
                            format: v.format,
                            starts_at:
                                v.starts_at === ''
                                    ? ''
                                    : new Date(v.starts_at).toISOString(),
                            minutes: Number(v.minutes),
                            place: v.format === 'in_person' ? v.place : null,
                            join_url: v.format === 'online' ? v.join_url : null,
                            capacity:
                                v.capacity === '' ? null : Number(v.capacity),
                            ce_course_number: v.ce_course_number || null,
                            ce_hours:
                                v.ce_hours === '' ? null : Number(v.ce_hours),
                            ce_course_code: v.ce_course_code || null,
                            // Dollars on screen, cents to the server (C21.7).
                            member_price_cents:
                                v.member_price === ''
                                    ? null
                                    : Math.round(Number(v.member_price) * 100),
                            public_price_cents:
                                v.public_price === ''
                                    ? null
                                    : Math.round(Number(v.public_price) * 100),
                        });
                        toast.success(t('associations.events.scheduled'));
                        setV({ ...v, title: '', about: '', starts_at: '' });
                        onChanged();
                    });
                }}
            >
                <h2 id={`${ids}-new`} className="text-lg font-semibold">
                    {t('associations.events.schedule')}
                </h2>
                {field('title', t('associations.events.eventTitle'))}
                <div className="space-y-2">
                    <Label htmlFor={`${ids}-about`}>
                        {t('associations.events.about')}
                    </Label>
                    <Textarea
                        id={`${ids}-about`}
                        rows={2}
                        value={v.about}
                        onChange={set('about')}
                    />
                </div>
                <div className="grid gap-4 sm:grid-cols-2">
                    <div className="space-y-2">
                        <Label htmlFor={`${ids}-format`}>
                            {t('associations.events.format')}
                        </Label>
                        <select
                            id={`${ids}-format`}
                            className={select}
                            value={v.format}
                            onChange={set('format')}
                        >
                            <option value="in_person">
                                {t('associations.events.formats.in_person')}
                            </option>
                            <option value="online">
                                {t('associations.events.formats.online')}
                            </option>
                        </select>
                    </div>
                    {field(
                        'starts_at',
                        // Entered on this device's clock, so the field names it (S23.13, B302, B308).
                        `${t('associations.events.startsAt')} · ${zoneName(browserZone(), i18n.language)}`,
                        'datetime-local',
                    )}
                    {field(
                        'minutes',
                        t('associations.events.minutes'),
                        'number',
                    )}
                    {v.format === 'online'
                        ? field(
                              'join_url',
                              t('associations.events.joinUrl'),
                              'url',
                          )
                        : field('place', t('associations.events.place'))}
                    {field(
                        'capacity',
                        t('associations.events.capacity'),
                        'number',
                    )}
                </div>
                <p
                    id={`${ids}-cehint`}
                    className="text-body text-muted-foreground"
                >
                    {t('associations.events.ceHint')}
                </p>
                <div className="grid gap-4 sm:grid-cols-3">
                    {field(
                        'ce_course_number',
                        t('associations.events.ceCourse'),
                        'text',
                        `${ids}-cehint`,
                    )}
                    {field(
                        'ce_hours',
                        t('associations.events.ceHours'),
                        'number',
                    )}
                    {field('ce_course_code', t('associations.events.ceCode'))}
                </div>
                <p
                    id={`${ids}-pricehint`}
                    className="text-body text-muted-foreground"
                >
                    {t('associations.events.prices.hint')}
                </p>
                <div className="grid gap-4 sm:grid-cols-2">
                    {field(
                        'member_price',
                        t('associations.events.prices.memberLabel'),
                        'number',
                        `${ids}-pricehint`,
                    )}
                    {field(
                        'public_price',
                        t('associations.events.prices.publicLabel'),
                        'number',
                        `${ids}-pricehint`,
                    )}
                </div>
                <InputError message={error ?? undefined} />
                <Button
                    type="submit"
                    disabled={
                        busy || v.title.trim().length < 3 || v.starts_at === ''
                    }
                >
                    {t('associations.events.schedule')}
                </Button>
            </form>

            {roster ? (
                <section aria-labelledby={`${ids}-roster`} className={card}>
                    <h2
                        id={`${ids}-roster`}
                        className="flex items-center gap-2 text-lg font-semibold"
                    >
                        <UserCheck aria-hidden className="size-5" />
                        {t('associations.events.rosterFor', {
                            title: roster.event.title,
                        })}
                    </h2>
                    {roster.rows.length === 0 ? (
                        <p className="text-body text-muted-foreground">
                            {t('associations.events.rosterEmpty')}
                        </p>
                    ) : (
                        <>
                            <ul className="grid gap-1 sm:grid-cols-2">
                                {roster.rows.map((r) => (
                                    <li
                                        key={r.id}
                                        className="flex min-h-12 items-center gap-3"
                                    >
                                        <Checkbox
                                            id={`${ids}-r-${r.id}`}
                                            checked={roster.came.includes(r.id)}
                                            onCheckedChange={(on) =>
                                                setRoster({
                                                    ...roster,
                                                    came:
                                                        on === true
                                                            ? [
                                                                  ...roster.came,
                                                                  r.id,
                                                              ]
                                                            : roster.came.filter(
                                                                  (x) =>
                                                                      x !==
                                                                      r.id,
                                                              ),
                                                })
                                            }
                                        />
                                        <Label
                                            htmlFor={`${ids}-r-${r.id}`}
                                            className="text-base"
                                        >
                                            {t(
                                                'associations.events.attendedFor',
                                                { name: r.name },
                                            )}
                                        </Label>
                                    </li>
                                ))}
                            </ul>
                            <Button
                                disabled={busy}
                                onClick={() =>
                                    void run(async () => {
                                        const res = await putJson<{
                                            data: {
                                                attended: number;
                                                ce_issued: number;
                                            };
                                        }>(routes.attendance(roster.event.id), {
                                            user_ids: roster.came,
                                        });
                                        toast.success(
                                            t(
                                                'associations.events.attendanceSaved',
                                                {
                                                    attended: res.data.attended,
                                                    ce: res.data.ce_issued,
                                                },
                                            ),
                                        );
                                        onChanged();
                                    })
                                }
                            >
                                {t('associations.events.saveAttendance')}
                            </Button>
                        </>
                    )}
                </section>
            ) : null}

            {events.length === 0 ? (
                <EmptyState
                    icon={CalendarDays}
                    title={t('associations.events.empty')}
                    description={t('associations.events.emptyHint')}
                />
            ) : (
                <ul className="space-y-4">
                    {events.map((e) => (
                        <li key={e.id} className={card}>
                            <div>
                                <p className="text-lg font-semibold">
                                    {e.title}
                                </p>
                                <p className="text-body text-muted-foreground">
                                    {[
                                        when(e.starts_at, e.minutes),
                                        e.place,
                                        status(e.status),
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </p>
                            </div>
                            <p className="text-body font-medium">{ce(e)}</p>
                            {priceLine(e) ? (
                                <p className="text-body">{priceLine(e)}</p>
                            ) : null}
                            {e.share_url ? (
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        void copyText(e.share_url ?? '').then(
                                            () =>
                                                toast.success(
                                                    t(
                                                        'associations.events.page.copied',
                                                    ),
                                                ),
                                        )
                                    }
                                >
                                    {t('associations.events.page.copy')}
                                </Button>
                            ) : null}
                            <p className="text-body text-muted-foreground">
                                {t('associations.events.going', {
                                    count: e.going,
                                })}
                                {e.status === 'done'
                                    ? ` · ${t('associations.events.attended', { count: e.attended })}`
                                    : ''}
                            </p>
                            <div className="flex flex-wrap gap-3">
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        void run(async () => {
                                            const r = await getJson<{
                                                data: {
                                                    id: number;
                                                    name: string;
                                                    attended: boolean;
                                                }[];
                                            }>(routes.roster(e.id));
                                            setRoster({
                                                event: e,
                                                rows: r.data,
                                                came: r.data
                                                    .filter((x) => x.attended)
                                                    .map((x) => x.id),
                                            });
                                        })
                                    }
                                >
                                    {t('associations.events.roster')}
                                </Button>
                                {e.status === 'scheduled' ? (
                                    <Button
                                        variant="outline"
                                        disabled={busy}
                                        onClick={() =>
                                            void run(async () => {
                                                await deleteJson(
                                                    routes.destroy(e.id),
                                                );
                                                toast.success(
                                                    t(
                                                        'associations.events.cancelled',
                                                    ),
                                                );
                                                onChanged();
                                            })
                                        }
                                    >
                                        {t('associations.events.cancel', {
                                            title: e.title,
                                        })}
                                    </Button>
                                ) : null}
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

export type ProgramRoutes = {
    store: string;
    status: (id: string) => string;
    enrolments: (id: string) => string;
    completion: (id: string) => string;
};

/** Programs and sponsorships (A18.1b, association journey). */
export function ProgramsPanel({
    programs,
    sponsorships,
    routes,
    onChanged,
}: {
    programs: ProgramRow[];
    sponsorships: Sponsorships;
    routes: ProgramRoutes;
    onChanged: () => void;
}) {
    const { t } = useTranslation();
    const ids = useId();
    const day = useDay();
    const [v, setV] = useState({
        title: '',
        about: '',
        audience: 'all',
        starts_on: '',
        ends_on: '',
        capacity: '',
    });
    const [members, setMembers] = useState<{
        program: ProgramRow;
        rows: { id: number; name: string; status: string }[];
    } | null>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const set = (key: keyof typeof v) => (e: { target: { value: string } }) =>
        setV({ ...v, [key]: e.target.value });
    const audience = (a: string) =>
        a === 'new_agents'
            ? t('associations.programs.audiences.new_agents')
            : a === 'brokers'
              ? t('associations.programs.audiences.brokers')
              : t('associations.programs.audiences.all');
    const run = async (work: () => Promise<void>) => {
        setBusy(true);
        setError(null);
        try {
            await work();
        } catch (e) {
            setError(errorText(e));
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className="space-y-6">
            <section aria-labelledby={`${ids}-sp`} className={card}>
                <h2
                    id={`${ids}-sp`}
                    className="flex items-center gap-2 text-lg font-semibold"
                >
                    <Gift aria-hidden className="size-5" />
                    {t('associations.sponsorships.title')}
                </h2>
                <p className="text-body text-muted-foreground">
                    {t('associations.sponsorships.purpose')}
                </p>
                {sponsorships.funded || sponsorships.codes.length > 0 ? (
                    <>
                        <ul className="grid gap-3 sm:grid-cols-2">
                            <li className="rounded-reos-md border border-border p-4">
                                <p className="text-body text-muted-foreground">
                                    {t('associations.sponsorships.credits')}
                                </p>
                                <p className="text-2xl font-semibold">
                                    {sponsorships.credits.toLocaleString()}
                                </p>
                            </li>
                            <li className="rounded-reos-md border border-border p-4">
                                <p className="text-body text-muted-foreground">
                                    {t('associations.sponsorships.seats')}
                                </p>
                                <p className="text-2xl font-semibold">
                                    {sponsorships.seats.toLocaleString()}
                                </p>
                            </li>
                        </ul>
                        {sponsorships.codes.length > 0 ? (
                            <ul className="space-y-1">
                                {sponsorships.codes.map((c) => (
                                    <li key={c.code} className="text-body">
                                        {t(
                                            'associations.sponsorships.codeRow',
                                            c,
                                        )}
                                        {c.active
                                            ? ''
                                            : ` · ${t('associations.sponsorships.inactive')}`}
                                    </li>
                                ))}
                            </ul>
                        ) : null}
                    </>
                ) : (
                    <EmptyState
                        icon={Gift}
                        title={t('associations.sponsorships.none')}
                        description={t('associations.sponsorships.noneHint')}
                    />
                )}
            </section>

            <form
                className={card}
                aria-labelledby={`${ids}-new`}
                onSubmit={(e) => {
                    e.preventDefault();
                    void run(async () => {
                        await postJson(routes.store, {
                            ...v,
                            about: v.about || null,
                            starts_on: v.starts_on || null,
                            ends_on: v.ends_on || null,
                            capacity:
                                v.capacity === '' ? null : Number(v.capacity),
                        });
                        toast.success(t('associations.programs.created'));
                        setV({ ...v, title: '', about: '' });
                        onChanged();
                    });
                }}
            >
                <h2 id={`${ids}-new`} className="text-lg font-semibold">
                    {t('associations.programs.create')}
                </h2>
                <div className="space-y-2">
                    <Label htmlFor={`${ids}-title`}>
                        {t('associations.programs.programTitle')}
                    </Label>
                    <Input
                        id={`${ids}-title`}
                        value={v.title}
                        onChange={set('title')}
                    />
                </div>
                <div className="space-y-2">
                    <Label htmlFor={`${ids}-about`}>
                        {t('associations.programs.about')}
                    </Label>
                    <Textarea
                        id={`${ids}-about`}
                        rows={2}
                        value={v.about}
                        onChange={set('about')}
                    />
                </div>
                <div className="grid gap-4 sm:grid-cols-4">
                    <div className="space-y-2">
                        <Label htmlFor={`${ids}-aud`}>
                            {t('associations.programs.audience')}
                        </Label>
                        <select
                            id={`${ids}-aud`}
                            className={select}
                            value={v.audience}
                            onChange={set('audience')}
                        >
                            <option value="all">
                                {t('associations.programs.audiences.all')}
                            </option>
                            <option value="new_agents">
                                {t(
                                    'associations.programs.audiences.new_agents',
                                )}
                            </option>
                            <option value="brokers">
                                {t('associations.programs.audiences.brokers')}
                            </option>
                        </select>
                    </div>
                    <div className="space-y-2">
                        <Label htmlFor={`${ids}-s`}>
                            {t('associations.programs.startsOn')}
                        </Label>
                        <Input
                            id={`${ids}-s`}
                            type="date"
                            value={v.starts_on}
                            onChange={set('starts_on')}
                        />
                    </div>
                    <div className="space-y-2">
                        <Label htmlFor={`${ids}-e`}>
                            {t('associations.programs.endsOn')}
                        </Label>
                        <Input
                            id={`${ids}-e`}
                            type="date"
                            value={v.ends_on}
                            onChange={set('ends_on')}
                        />
                    </div>
                    <div className="space-y-2">
                        <Label htmlFor={`${ids}-c`}>
                            {t('associations.programs.capacity')}
                        </Label>
                        <Input
                            id={`${ids}-c`}
                            type="number"
                            value={v.capacity}
                            onChange={set('capacity')}
                        />
                    </div>
                </div>
                <InputError message={error ?? undefined} />
                <Button
                    type="submit"
                    disabled={busy || v.title.trim().length < 3}
                >
                    {t('associations.programs.create')}
                </Button>
            </form>

            {members ? (
                <section aria-labelledby={`${ids}-members`} className={card}>
                    <h2
                        id={`${ids}-members`}
                        className="flex items-center gap-2 text-lg font-semibold"
                    >
                        <UserCheck aria-hidden className="size-5" />
                        {t('associations.programs.members', {
                            title: members.program.title,
                        })}
                    </h2>
                    {members.rows.length === 0 ? (
                        <p className="text-body text-muted-foreground">
                            {t('associations.programs.membersEmpty')}
                        </p>
                    ) : (
                        <ul className="grid gap-1 sm:grid-cols-2">
                            {members.rows.map((r) => (
                                <li
                                    key={r.id}
                                    className="flex min-h-12 items-center gap-3"
                                >
                                    <Checkbox
                                        id={`${ids}-m-${r.id}`}
                                        checked={r.status === 'completed'}
                                        onCheckedChange={(on) =>
                                            void run(async () => {
                                                const res = await putJson<{
                                                    data: {
                                                        id: number;
                                                        name: string;
                                                        status: string;
                                                    }[];
                                                }>(
                                                    routes.completion(
                                                        members.program.id,
                                                    ),
                                                    {
                                                        user_id: r.id,
                                                        completed: on === true,
                                                    },
                                                );
                                                setMembers({
                                                    ...members,
                                                    rows: res.data,
                                                });
                                                onChanged();
                                            })
                                        }
                                    />
                                    <Label
                                        htmlFor={`${ids}-m-${r.id}`}
                                        className="text-base"
                                    >
                                        {t(
                                            'associations.programs.completedFor',
                                            { name: r.name },
                                        )}
                                    </Label>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            ) : null}

            {programs.length === 0 ? (
                <EmptyState
                    icon={GraduationCap}
                    title={t('associations.programs.empty')}
                    description={t('associations.programs.emptyHint')}
                />
            ) : (
                <ul className="grid gap-4 lg:grid-cols-2">
                    {programs.map((p) => (
                        <li key={p.id} className={card}>
                            <div>
                                <p className="text-lg font-semibold">
                                    {p.title}
                                </p>
                                <p className="text-body text-muted-foreground">
                                    {[
                                        audience(p.audience),
                                        // Labelled dates; a program not started yet is open for sign-up (S23.15, B372).
                                        p.starts_on
                                            ? t(
                                                  'associations.programs.startsOn',
                                                  {
                                                      date: day(p.starts_on),
                                                  },
                                              )
                                            : null,
                                        p.ends_on
                                            ? t(
                                                  'associations.programs.endsOn',
                                                  {
                                                      date: day(p.ends_on),
                                                  },
                                              )
                                            : null,
                                        p.status !== 'open'
                                            ? t(
                                                  'associations.programs.statuses.closed',
                                              )
                                            : p.starts_on &&
                                                new Date(
                                                    `${p.starts_on}T23:59:59`,
                                                ).getTime() > Date.now()
                                              ? t(
                                                    'associations.programs.statuses.signUp',
                                                )
                                              : t(
                                                    'associations.programs.statuses.open',
                                                ),
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </p>
                            </div>
                            {p.about ? (
                                <p className="text-body">{p.about}</p>
                            ) : null}
                            <p className="text-body">
                                {t('associations.programs.enrolled', p)}
                            </p>
                            <div className="flex flex-wrap gap-3">
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        void run(async () => {
                                            const r = await getJson<{
                                                data: {
                                                    id: number;
                                                    name: string;
                                                    status: string;
                                                }[];
                                            }>(routes.enrolments(p.id));
                                            setMembers({
                                                program: p,
                                                rows: r.data,
                                            });
                                        })
                                    }
                                >
                                    {t('associations.programs.members', {
                                        title: p.title,
                                    })}
                                </Button>
                                <Button
                                    variant="outline"
                                    disabled={busy}
                                    onClick={() =>
                                        void run(async () => {
                                            await putJson(routes.status(p.id), {
                                                status:
                                                    p.status === 'open'
                                                        ? 'closed'
                                                        : 'open',
                                            });
                                            onChanged();
                                        })
                                    }
                                >
                                    {p.status === 'open'
                                        ? t('associations.programs.close', {
                                              title: p.title,
                                          })
                                        : t('associations.programs.reopen', {
                                              title: p.title,
                                          })}
                                </Button>
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

/** Reports (A18.1b, association journey). */
export function ReportsView({ reports }: { reports: AssociationReports }) {
    const { t } = useTranslation();
    const groups: { title: string; tiles: [string, string][] }[] = [
        {
            title: t('associations.reports.members'),
            tiles: [
                [
                    t('associations.reports.members'),
                    String(reports.members.active),
                ],
                [
                    t('associations.reports.signedIn'),
                    String(reports.members.linked),
                ],
                [
                    t('associations.reports.signInRate'),
                    t('associations.reports.rate', {
                        rate: reports.members.sign_in_rate,
                    }),
                ],
            ],
        },
        {
            title: t('associations.reports.ce'),
            tiles: [
                [t('associations.ce.states.done'), String(reports.ce.done)],
                [
                    t('associations.ce.states.on_track'),
                    String(reports.ce.on_track),
                ],
                [t('associations.ce.states.behind'), String(reports.ce.behind)],
                [
                    t('associations.ce.states.overdue'),
                    String(reports.ce.overdue),
                ],
            ],
        },
        {
            title: t('associations.events.title'),
            tiles: [
                [t('associations.reports.events'), String(reports.events.held)],
                [t('associations.reports.going'), String(reports.events.going)],
                [
                    t('associations.reports.attended'),
                    String(reports.events.attended),
                ],
                [
                    t('associations.reports.ceHours'),
                    String(reports.events.ce_hours),
                ],
            ],
        },
        {
            title: t('associations.programs.title'),
            tiles: [
                [
                    t('associations.reports.programs'),
                    String(reports.programs.open),
                ],
                [
                    t('associations.reports.enrolled'),
                    String(reports.programs.enrolled),
                ],
                [
                    t('associations.reports.completed'),
                    String(reports.programs.completed),
                ],
            ],
        },
        {
            title: t('associations.sponsorships.title'),
            tiles: [
                [
                    t('associations.reports.credits'),
                    reports.sponsorships.credits.toLocaleString(),
                ],
                [
                    t('associations.reports.seats'),
                    String(reports.sponsorships.seats),
                ],
                [
                    t('associations.reports.codesUsed'),
                    String(reports.sponsorships.codes_used),
                ],
            ],
        },
    ];

    return (
        <div className="space-y-6">
            {groups.map((g) => (
                <section key={g.title} className={card} aria-label={g.title}>
                    <h2 className="flex items-center gap-2 text-lg font-semibold">
                        <BarChart3 aria-hidden className="size-5" />
                        {g.title}
                    </h2>
                    <ul className="grid gap-3 sm:grid-cols-4">
                        {g.tiles.map(([label, value]) => (
                            <li
                                key={label}
                                className="rounded-reos-md border border-border p-4"
                            >
                                <p className="text-body text-muted-foreground">
                                    {label}
                                </p>
                                <p className="text-2xl font-semibold">
                                    {value}
                                </p>
                            </li>
                        ))}
                    </ul>
                </section>
            ))}
        </div>
    );
}

export type MineRoutes = {
    register: (id: string) => string;
    enrol: (id: string) => string;
};

/** A member's associations (A18.1b): register for events, join programs. */
export function MyAssociationPanel({
    associations,
    routes,
    onChanged,
}: {
    associations: MyAssociation[];
    routes: MineRoutes;
    onChanged: () => void;
}) {
    const { t, i18n } = useTranslation();
    const when = useWhen();
    const ce = useCeNote();
    const day = useDay();
    const priceLine = usePriceLine();
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    // Free: registered. Paid: the seat is held, and checkout opens (C21.7).
    const registerFor = async (id: string) => {
        setBusy(true);
        setError(null);
        try {
            const r = await postJson<{
                status: string;
                checkout_url: string | null;
            }>(routes.register(id));
            if (r.status === 'going') {
                toast.success(t('associations.mine.registered'));
                onChanged();
            }

            return r;
        } catch (e) {
            setError(errorText(e));

            return { status: 'error', checkout_url: null };
        } finally {
            setBusy(false);
        }
    };
    const run = async (work: () => Promise<void>, done: string) => {
        setBusy(true);
        setError(null);
        try {
            await work();
            toast.success(done);
            onChanged();
        } catch (e) {
            setError(errorText(e));
        } finally {
            setBusy(false);
        }
    };

    if (associations.length === 0) {
        return (
            <EmptyState
                icon={GraduationCap}
                title={t('associations.mine.empty')}
                description={t('associations.mine.emptyHint')}
            />
        );
    }

    return (
        <div className="space-y-8">
            <InputError message={error ?? undefined} />
            {associations.map((a) => (
                <div key={a.id} className="space-y-6">
                    {/* Membership at a glance (S23.16, Usha suggestion). */}
                    <section
                        aria-label={a.name}
                        className="flex flex-wrap items-center gap-4 rounded-reos-lg border border-border bg-card p-5"
                    >
                        <span
                            aria-hidden
                            className="flex size-14 items-center justify-center rounded-reos-md bg-reos-tone-info-bg text-lg font-semibold text-reos-tone-info-fg"
                        >
                            {a.name
                                .replace(/[^\p{L} ]/gu, '')
                                .split(/\s+/)
                                .filter(Boolean)
                                .slice(0, 2)
                                .map((w) => w[0])
                                .join('')
                                .toUpperCase()}
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="text-lg font-semibold">{a.name}</p>
                            <p className="text-body text-muted-foreground">
                                {t('associations.mine.nrds', { id: a.nrds_id })}
                            </p>
                        </div>
                        <dl className="flex flex-wrap gap-6">
                            {[
                                [
                                    t('associations.mine.statUpcoming'),
                                    a.events.length,
                                ],
                                [
                                    t('associations.mine.statGoing'),
                                    a.events.filter((e) => e.mine === 'going')
                                        .length,
                                ],
                                [
                                    t('associations.mine.statPrograms'),
                                    a.programs.filter(
                                        (p) => p.mine === 'enrolled',
                                    ).length,
                                ],
                            ].map(([label, value]) => (
                                <div key={String(label)}>
                                    <dt className="text-sm text-muted-foreground">
                                        {label}
                                    </dt>
                                    <dd className="text-2xl font-semibold">
                                        {value}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </section>
                    <div className="grid gap-8 xl:grid-cols-3">
                        <section
                            className="space-y-4 xl:col-span-2"
                            aria-label={t('associations.mine.events')}
                        >
                            <h2 className="text-lg font-semibold">
                                {t('associations.mine.events')}
                            </h2>
                            {a.events.length === 0 ? (
                                <p className="text-body text-muted-foreground">
                                    {t('associations.mine.noEvents')}
                                </p>
                            ) : null}
                            <ul className="space-y-4">
                                {a.events.map((e) => {
                                    const start = new Date(e.starts_at);

                                    return (
                                        <li
                                            key={e.id}
                                            className="flex gap-4 rounded-reos-lg border border-border bg-card p-5"
                                        >
                                            {/* A calendar tile for the date. */}
                                            <div
                                                aria-hidden
                                                className="flex w-16 shrink-0 flex-col items-center self-start overflow-hidden rounded-reos-md border border-border text-center"
                                            >
                                                <span className="w-full bg-primary py-1 text-sm font-medium text-primary-foreground">
                                                    {start.toLocaleDateString(
                                                        i18n.language,
                                                        { month: 'short' },
                                                    )}
                                                </span>
                                                <span className="pt-1 text-2xl leading-none font-semibold">
                                                    {start.getDate()}
                                                </span>
                                                <span className="pb-1 text-sm text-muted-foreground">
                                                    {start.toLocaleDateString(
                                                        i18n.language,
                                                        { weekday: 'short' },
                                                    )}
                                                </span>
                                            </div>
                                            <div className="min-w-0 flex-1 space-y-3">
                                                <div>
                                                    <p className="text-lg font-semibold">
                                                        {e.title}
                                                    </p>
                                                    <div className="mt-1 flex flex-wrap gap-2">
                                                        {/* Online or In person at a glance (S23.15, Usha suggestion). */}
                                                        <span className="rounded-reos-pill bg-muted px-2.5 py-0.5 text-sm font-medium">
                                                            {t(
                                                                `associations.events.formats.${e.format}`,
                                                                {
                                                                    defaultValue:
                                                                        e.format,
                                                                },
                                                            )}
                                                        </span>
                                                        {e.ce ? (
                                                            <span className="rounded-reos-pill bg-reos-tone-success-bg px-2.5 py-0.5 text-sm font-medium text-reos-tone-success-fg">
                                                                {t(
                                                                    'associations.mine.ceChip',
                                                                    {
                                                                        count: e
                                                                            .ce
                                                                            .hours,
                                                                    },
                                                                )}
                                                            </span>
                                                        ) : null}
                                                        {e.mine === 'going' ? (
                                                            <span className="rounded-reos-pill bg-reos-tone-info-bg px-2.5 py-0.5 text-sm font-medium text-reos-tone-info-fg">
                                                                {t(
                                                                    'associations.mine.goingChip',
                                                                )}
                                                            </span>
                                                        ) : null}
                                                    </div>
                                                    <p className="mt-2 text-body text-muted-foreground">
                                                        {when(
                                                            e.starts_at,
                                                            e.minutes,
                                                        )}
                                                        {e.place ? (
                                                            <>
                                                                {' · '}
                                                                {/* The address opens a map in a new tab. */}
                                                                <a
                                                                    href={`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(e.place)}`}
                                                                    target="_blank"
                                                                    rel="noreferrer"
                                                                    className="text-primary underline underline-offset-4"
                                                                    aria-label={t(
                                                                        'associations.events.mapFor',
                                                                        {
                                                                            place: e.place,
                                                                        },
                                                                    )}
                                                                >
                                                                    {e.place}
                                                                </a>
                                                            </>
                                                        ) : null}
                                                    </p>
                                                </div>
                                                <p className="text-body">
                                                    {ce(e)}
                                                </p>
                                                {priceLine(e) ? (
                                                    <p className="text-body">
                                                        {priceLine(e)}
                                                    </p>
                                                ) : null}
                                                <EventSignUp
                                                    event={e}
                                                    busy={busy}
                                                    onRegister={() =>
                                                        registerFor(e.id)
                                                    }
                                                    onCancel={() =>
                                                        void run(
                                                            () =>
                                                                deleteJson(
                                                                    routes.register(
                                                                        e.id,
                                                                    ),
                                                                ).then(
                                                                    () =>
                                                                        undefined,
                                                                ),
                                                            t(
                                                                'associations.mine.unregistered',
                                                            ),
                                                        )
                                                    }
                                                    onPay={(url) =>
                                                        window.location.assign(
                                                            url,
                                                        )
                                                    }
                                                />
                                            </div>
                                        </li>
                                    );
                                })}
                            </ul>
                        </section>
                        <section
                            className="space-y-4"
                            aria-label={t('associations.mine.programs')}
                        >
                            <h2 className="text-lg font-semibold">
                                {t('associations.mine.programs')}
                            </h2>
                            {a.programs.length === 0 ? (
                                <p className="text-body text-muted-foreground">
                                    {t('associations.mine.noPrograms')}
                                </p>
                            ) : null}
                            <ul className="grid gap-4">
                                {a.programs.map((p) => (
                                    <li key={p.id} className={card}>
                                        <p className="text-lg font-semibold">
                                            {p.title}
                                        </p>
                                        {p.starts_on || p.ends_on ? (
                                            <p className="text-sm text-muted-foreground">
                                                {[
                                                    p.starts_on
                                                        ? t(
                                                              'associations.programs.startsOn',
                                                              {
                                                                  date: day(
                                                                      p.starts_on,
                                                                  ),
                                                              },
                                                          )
                                                        : null,
                                                    p.ends_on
                                                        ? t(
                                                              'associations.programs.endsOn',
                                                              {
                                                                  date: day(
                                                                      p.ends_on,
                                                                  ),
                                                              },
                                                          )
                                                        : null,
                                                ]
                                                    .filter(Boolean)
                                                    .join(' · ')}
                                            </p>
                                        ) : null}
                                        {p.about ? (
                                            <p className="text-body">
                                                {p.about}
                                            </p>
                                        ) : null}
                                        {p.mine === 'completed' ? (
                                            <p className="font-medium">
                                                {t(
                                                    'associations.mine.completed',
                                                )}
                                            </p>
                                        ) : p.mine === 'enrolled' ? (
                                            <Button
                                                variant="outline"
                                                disabled={busy}
                                                onClick={() =>
                                                    void run(
                                                        () =>
                                                            deleteJson(
                                                                routes.enrol(
                                                                    p.id,
                                                                ),
                                                            ).then(
                                                                () => undefined,
                                                            ),
                                                        t(
                                                            'associations.mine.left',
                                                        ),
                                                    )
                                                }
                                            >
                                                {t('associations.mine.leave')}
                                            </Button>
                                        ) : (
                                            <Button
                                                disabled={busy}
                                                onClick={() =>
                                                    void run(
                                                        () =>
                                                            postJson(
                                                                routes.enrol(
                                                                    p.id,
                                                                ),
                                                            ).then(
                                                                () => undefined,
                                                            ),
                                                        t(
                                                            'associations.mine.enrolled',
                                                        ),
                                                    )
                                                }
                                            >
                                                {t('associations.mine.enrol')}
                                            </Button>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        </section>
                    </div>
                </div>
            ))}
        </div>
    );
}
