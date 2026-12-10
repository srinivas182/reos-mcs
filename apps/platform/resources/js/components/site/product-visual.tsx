import {
    BadgeCheck,
    CalendarDays,
    Check,
    CircleAlert,
    Clock,
    MapPin,
    MessageSquare,
    Play,
    Sparkles,
    Star,
    Users,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { cn } from '@/lib/utils';
import type { SiteVisual } from '@/types/site';

/**
 * Pictures of RealPod itself for the website (S22): small, true-to-life
 * moments from the product (a lesson in progress, an ad passing its checks,
 * the broker's approvals queue) drawn with the design tokens, so they stay
 * sharp, follow the theme and need no stock photography. Decorative: the
 * section's own words carry the meaning, so screen readers skip them.
 */
export function ProductVisual({
    visual,
    className,
}: {
    visual: SiteVisual;
    className?: string;
}) {
    if (visual === 'none') {
        return null;
    }

    const views: Record<Exclude<SiteVisual, 'none'>, ReactNode> = {
        plat: <PlatVisual />,
        lesson: <LessonVisual />,
        readiness: <ReadinessVisual />,
        compliance: <ComplianceVisual />,
        today: <TodayVisual />,
        approvals: <ApprovalsVisual />,
        recruiting: <RecruitingVisual />,
        classes: <ClassesVisual />,
        events: <EventsVisual />,
        directory: <DirectoryVisual />,
    };

    return (
        <div aria-hidden className={cn('relative select-none', className)}>
            {views[visual]}
        </div>
    );
}

/** A window of the product: white surface, hairline edge, a long soft shadow in ink. */
function Panel({
    children,
    className,
}: {
    children: ReactNode;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'rounded-reos-lg border border-border bg-card p-5 text-left text-foreground shadow-2xl shadow-reos-site-ink/15',
                className,
            )}
        >
            {children}
        </div>
    );
}

function Meter({
    value,
    tone = 'action',
}: {
    value: number;
    tone?: 'action' | 'brass';
}) {
    return (
        <div className="h-2 overflow-hidden rounded-reos-pill bg-muted">
            <div
                className={cn(
                    'h-full rounded-reos-pill',
                    tone === 'brass' ? 'bg-reos-site-brass' : 'bg-primary',
                )}
                style={{ width: `${value}%` }}
            />
        </div>
    );
}

function Tick({ children }: { children: ReactNode }) {
    return (
        <li className="flex items-center gap-2 text-sm">
            <span className="flex size-5 items-center justify-center rounded-full bg-reos-tone-success-bg text-reos-tone-success-fg">
                <Check className="size-3.5" strokeWidth={3} />
            </span>
            {children}
        </li>
    );
}

function Chip({
    children,
    tone = 'info',
}: {
    children: ReactNode;
    tone?: 'info' | 'success' | 'warning' | 'neutral';
}) {
    return (
        <span
            className={cn(
                'inline-flex items-center rounded-reos-pill px-2.5 py-0.5 text-xs font-semibold',
                {
                    info: 'bg-reos-tone-info-bg text-reos-tone-info-fg',
                    success:
                        'bg-reos-tone-success-bg text-reos-tone-success-fg',
                    warning:
                        'bg-reos-tone-warning-bg text-reos-tone-warning-fg',
                    neutral:
                        'bg-reos-tone-neutral-bg text-reos-tone-neutral-fg',
                }[tone],
            )}
        >
            {children}
        </span>
    );
}

/**
 * The home page picture: a subdivision plat (lots, a street, a cul-de-sac)
 * with three moments of a career pinned to its lots.
 */
function PlatVisual() {
    const { t } = useTranslation();

    return (
        <div className="relative aspect-[4/5] w-full sm:aspect-[5/4]">
            <svg
                viewBox="0 0 500 400"
                className="absolute inset-0 size-full text-reos-site-line"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
            >
                <path d="M0 200 H330 a70 70 0 1 0 0 1" strokeWidth="3" />
                <path d="M0 230 H320 a40 40 0 1 1 0 -1" strokeWidth="2.5" />
                {[0, 66, 132, 198, 264].map((x) => (
                    <g key={x}>
                        <rect
                            x={x + 4}
                            y="40"
                            width="62"
                            height="150"
                            className="fill-card"
                        />
                        <rect
                            x={x + 4}
                            y="240"
                            width="62"
                            height="150"
                            className="fill-card"
                        />
                    </g>
                ))}
                <path d="M400 130 L470 60 M410 270 L480 340 M440 200 H500" />
                <circle cx="365" cy="215" r="3" fill="currentColor" />
                <path
                    d="M120 70 l10 -10 l10 10 v14 h-20 z"
                    className="text-reos-site-brass"
                    stroke="currentColor"
                />
            </svg>
            <Panel className="absolute top-[4%] left-0 w-[78%] p-4 sm:top-[6%] sm:left-[4%] sm:w-[58%]">
                <p className="text-xs font-semibold text-muted-foreground">
                    {t('site.visuals.lesson.course')}
                </p>
                <p className="mt-1 font-semibold">
                    {t('site.visuals.lesson.hours', { done: 142, total: 180 })}
                </p>
                <div className="mt-3">
                    <Meter value={79} />
                </div>
            </Panel>
            <Panel className="absolute top-[36%] right-0 w-[80%] p-4 sm:top-[42%] sm:right-[2%] sm:w-[52%]">
                <div className="flex items-center justify-between gap-2">
                    <p className="text-sm font-semibold">
                        {t('site.visuals.compliance.post')}
                    </p>
                    <Chip tone="success">
                        {t('site.visuals.compliance.ready')}
                    </Chip>
                </div>
                <ul className="mt-3 space-y-1.5">
                    <Tick>{t('site.visuals.compliance.fairHousing')}</Tick>
                    <Tick>{t('site.visuals.compliance.brokerName')}</Tick>
                </ul>
            </Panel>
            <Panel className="absolute bottom-[3%] left-[4%] flex w-[78%] items-center gap-3 p-4 sm:left-[10%] sm:w-[50%]">
                <span className="flex size-10 shrink-0 items-center justify-center rounded-reos-md bg-reos-site-ink text-reos-site-brass-on-ink">
                    <CalendarDays className="size-5" />
                </span>
                <span>
                    <span className="block text-sm font-semibold">
                        {t('site.visuals.compliance.ce', {
                            done: 16,
                            total: 18,
                        })}
                    </span>
                    <span className="block text-xs text-muted-foreground">
                        {t('site.visuals.compliance.renewal', { days: 94 })}
                    </span>
                </span>
            </Panel>
        </div>
    );
}

function LessonVisual() {
    const { t } = useTranslation();

    return (
        <div className="relative">
            <Panel className="p-0">
                <div className="relative flex aspect-video items-end overflow-hidden rounded-t-reos-lg bg-reos-site-ink p-5 text-reos-on-site-ink">
                    <span className="absolute inset-0 m-auto flex size-16 items-center justify-center rounded-full bg-reos-on-site-ink/15">
                        <Play className="size-7 translate-x-0.5" />
                    </span>
                    <div className="relative w-full">
                        <p className="text-sm text-reos-site-ink-muted">
                            {t('site.visuals.lesson.course')}
                        </p>
                        <p className="font-display text-xl font-semibold">
                            {t('site.visuals.lesson.title')}
                        </p>
                    </div>
                    <span className="absolute top-4 right-4 flex overflow-hidden rounded-reos-pill text-xs font-semibold">
                        <span className="bg-reos-on-site-ink px-2.5 py-1 text-reos-site-ink">
                            EN
                        </span>
                        <span className="bg-reos-on-site-ink/15 px-2.5 py-1">
                            ES
                        </span>
                    </span>
                </div>
                <div className="space-y-3 p-5">
                    <div className="flex items-baseline justify-between text-sm">
                        <span className="font-semibold">
                            {t('site.visuals.lesson.hours', {
                                done: 142,
                                total: 180,
                            })}
                        </span>
                        <span className="text-muted-foreground">79%</span>
                    </div>
                    <Meter value={79} />
                </div>
            </Panel>
            <Panel className="relative -mt-8 ml-auto w-[84%] p-4 lg:-mr-6">
                <p className="flex items-center gap-2 text-sm font-semibold">
                    <Sparkles className="size-4 text-reos-site-brass" />
                    {t('site.visuals.lesson.question')}
                </p>
                <p className="mt-2 text-sm text-muted-foreground">
                    {t('site.visuals.lesson.answer')}
                </p>
                <p className="mt-2 text-xs font-semibold text-primary">
                    {t('site.visuals.lesson.source')}
                </p>
            </Panel>
        </div>
    );
}

function ReadinessVisual() {
    const { t } = useTranslation();
    const topics: [string, number, boolean][] = [
        [t('site.visuals.readiness.contracts'), 92, false],
        [t('site.visuals.readiness.agency'), 88, false],
        [t('site.visuals.readiness.finance'), 71, true],
    ];

    return (
        <Panel>
            <div className="flex items-center gap-5">
                <svg
                    viewBox="0 0 80 80"
                    className="size-24 shrink-0 -rotate-90"
                >
                    <circle
                        cx="40"
                        cy="40"
                        r="34"
                        className="stroke-muted"
                        strokeWidth="8"
                        fill="none"
                    />
                    <circle
                        cx="40"
                        cy="40"
                        r="34"
                        className="stroke-primary"
                        strokeWidth="8"
                        fill="none"
                        strokeLinecap="round"
                        strokeDasharray={`${0.86 * 213.6} 213.6`}
                    />
                </svg>
                <div>
                    <p className="font-display text-4xl font-semibold">86</p>
                    <p className="text-sm text-muted-foreground">
                        {t('site.visuals.readiness.score')}
                    </p>
                </div>
            </div>
            <ul className="mt-5 space-y-3">
                {topics.map(([name, value, review]) => (
                    <li key={name} className="space-y-1.5">
                        <div className="flex items-center justify-between text-sm">
                            <span className="font-medium">{name}</span>
                            {review ? (
                                <Chip tone="warning">
                                    {t('site.visuals.readiness.review')}
                                </Chip>
                            ) : (
                                <span className="text-muted-foreground">
                                    {value}%
                                </span>
                            )}
                        </div>
                        <Meter
                            value={value}
                            tone={review ? 'brass' : 'action'}
                        />
                    </li>
                ))}
            </ul>
            <p className="mt-5 flex items-center gap-2 rounded-reos-md bg-muted px-3 py-2.5 text-sm">
                <Clock className="size-4 text-muted-foreground" />
                {t('site.visuals.readiness.simulation', { count: 110 })}
            </p>
        </Panel>
    );
}

function ComplianceVisual() {
    const { t } = useTranslation();

    return (
        <div className="space-y-4">
            <Panel>
                <div className="flex items-center justify-between gap-3">
                    <p className="font-semibold">
                        {t('site.visuals.compliance.post')}
                    </p>
                    <Chip tone="success">
                        {t('site.visuals.compliance.ready')}
                    </Chip>
                </div>
                <p className="mt-3 rounded-reos-md bg-muted p-3 text-sm text-muted-foreground">
                    {t('site.visuals.compliance.copy')}
                </p>
                <ul className="mt-4 space-y-2">
                    <Tick>{t('site.visuals.compliance.fairHousing')}</Tick>
                    <Tick>{t('site.visuals.compliance.brokerName')}</Tick>
                    <Tick>{t('site.visuals.compliance.spanish')}</Tick>
                </ul>
            </Panel>
            <Panel className="ml-8 flex items-center gap-4">
                <span className="flex size-11 shrink-0 items-center justify-center rounded-reos-md bg-reos-site-ink text-reos-site-brass-on-ink">
                    <CalendarDays className="size-5" />
                </span>
                <div className="flex-1 space-y-1.5">
                    <p className="text-sm font-semibold">
                        {t('site.visuals.compliance.ce', {
                            done: 16,
                            total: 18,
                        })}
                    </p>
                    <Meter value={89} tone="brass" />
                    <p className="text-xs text-muted-foreground">
                        {t('site.visuals.compliance.renewal', { days: 94 })}
                    </p>
                </div>
            </Panel>
        </div>
    );
}

function TodayVisual() {
    const { t } = useTranslation();
    const rows: [string, string, ReactNode][] = [
        [
            '10:00',
            t('site.visuals.today.showing'),
            <MapPin key="m" className="size-4" />,
        ],
        [
            t('site.visuals.today.friday'),
            t('site.visuals.today.option'),
            <CircleAlert key="a" className="size-4" />,
        ],
        [
            t('site.visuals.today.month'),
            t('site.visuals.today.ce'),
            <CalendarDays key="c" className="size-4" />,
        ],
        [
            t('site.visuals.today.later'),
            t('site.visuals.today.call'),
            <MessageSquare key="s" className="size-4" />,
        ],
    ];

    return (
        <div className="mx-auto w-full max-w-xs rounded-[2.5rem] border-[10px] border-reos-site-ink bg-background p-4 shadow-2xl shadow-reos-site-ink/25">
            <p className="px-1 font-display text-2xl font-semibold">
                {t('site.visuals.today.title')}
            </p>
            <ul className="mt-3 space-y-2">
                {rows.map(([when, what, icon]) => (
                    <li
                        key={what}
                        className="flex items-start gap-3 rounded-reos-md bg-card p-3 text-sm shadow-xs"
                    >
                        <span className="mt-0.5 text-primary">{icon}</span>
                        <span>
                            <span className="block text-xs font-semibold text-muted-foreground">
                                {when}
                            </span>
                            <span className="block font-medium">{what}</span>
                        </span>
                    </li>
                ))}
            </ul>
        </div>
    );
}

function ApprovalsVisual() {
    const { t } = useTranslation();
    const rows: [string, string, string][] = [
        [
            t('site.visuals.approvals.ad'),
            t('site.visuals.approvals.adWhat'),
            'James Miller',
        ],
        [
            t('site.visuals.approvals.share'),
            t('site.visuals.approvals.shareWhat'),
            'Ana Torres',
        ],
        [
            t('site.visuals.approvals.document'),
            t('site.visuals.approvals.documentWhat'),
            'Ben Carter',
        ],
    ];

    return (
        <Panel className="p-0">
            <div className="flex items-center justify-between border-b border-border px-5 py-4">
                <p className="font-semibold">
                    {t('site.visuals.approvals.title')}
                </p>
                <Chip>{t('site.visuals.approvals.waiting', { count: 3 })}</Chip>
            </div>
            <ul>
                {rows.map(([kind, what, who]) => (
                    <li
                        key={what}
                        className="flex items-center gap-4 border-b border-border px-5 py-4 last:border-0"
                    >
                        <div className="flex-1">
                            <Chip tone="neutral">{kind}</Chip>
                            <p className="mt-1.5 text-sm font-semibold">
                                {what}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                {who}
                            </p>
                        </div>
                        <span className="rounded-reos-md bg-primary px-3 py-2 text-xs font-semibold text-primary-foreground">
                            {t('site.visuals.approvals.approve')}
                        </span>
                    </li>
                ))}
            </ul>
        </Panel>
    );
}

function RecruitingVisual() {
    const { t } = useTranslation();
    const bars = [38, 52, 47, 64, 72, 88];

    return (
        <div className="space-y-4">
            <Panel>
                <p className="text-sm font-semibold text-muted-foreground">
                    {t('site.visuals.recruiting.closings')}
                </p>
                <div className="mt-4 flex h-28 items-end gap-2">
                    {bars.map((height, index) => (
                        <span
                            key={index}
                            className={cn(
                                'flex-1 rounded-t-reos-sm',
                                index === bars.length - 1
                                    ? 'bg-primary'
                                    : 'bg-reos-site-line',
                            )}
                            style={{ height: `${height}%` }}
                        />
                    ))}
                </div>
            </Panel>
            <Panel className="ml-8 space-y-3 p-4">
                <p className="flex items-center justify-between text-sm">
                    <span className="font-semibold">Ana Torres</span>
                    <Chip tone="success">
                        {t('site.visuals.recruiting.onTrack')}
                    </Chip>
                </p>
                <p className="flex items-center justify-between text-sm">
                    <span className="font-semibold">Ben Carter</span>
                    <Chip tone="warning">
                        {t('site.visuals.recruiting.quiet')}
                    </Chip>
                </p>
                <p className="flex items-center justify-between text-sm">
                    <span className="font-semibold">Priya Shah</span>
                    <Chip>{t('site.visuals.recruiting.mentor')}</Chip>
                </p>
            </Panel>
        </div>
    );
}

function ClassesVisual() {
    const { t } = useTranslation();

    return (
        <div className="space-y-4">
            <Panel>
                <div className="flex items-center justify-between">
                    <Chip tone="warning">{t('site.visuals.classes.live')}</Chip>
                    <span className="flex items-center gap-1.5 text-sm text-muted-foreground">
                        <Users className="size-4" />
                        {t('site.visuals.classes.present', {
                            present: 24,
                            total: 26,
                        })}
                    </span>
                </div>
                <p className="mt-3 font-display text-2xl font-semibold">
                    {t('site.visuals.classes.title')}
                </p>
                <div className="mt-4 space-y-2 rounded-reos-md bg-muted p-3 text-sm">
                    <p className="font-semibold">
                        {t('site.visuals.classes.poll')}
                    </p>
                    <div className="flex items-center gap-3">
                        <span className="w-28 shrink-0">
                            {t('site.visuals.classes.yes')}
                        </span>
                        <div className="flex-1">
                            <Meter value={75} />
                        </div>
                    </div>
                    <div className="flex items-center gap-3">
                        <span className="w-28 shrink-0">
                            {t('site.visuals.classes.minute')}
                        </span>
                        <div className="flex-1">
                            <Meter value={25} tone="brass" />
                        </div>
                    </div>
                </div>
            </Panel>
            <Panel className="ml-10 flex items-center justify-between p-4">
                <span className="text-sm text-muted-foreground">
                    {t('site.visuals.classes.share')}
                </span>
                <span className="font-display text-xl font-semibold">
                    $1,240
                </span>
            </Panel>
        </div>
    );
}

function EventsVisual() {
    const { t, i18n } = useTranslation();
    const month = new Intl.DateTimeFormat(i18n.language, {
        month: 'short',
    }).format(new Date(2027, 3, 16));

    return (
        <Panel className="p-0">
            <div className="flex gap-5 p-5">
                <div className="flex w-16 shrink-0 flex-col items-center rounded-reos-md bg-reos-site-ink py-2 text-reos-on-site-ink">
                    <span className="text-xs font-semibold text-reos-site-brass-on-ink uppercase">
                        {month}
                    </span>
                    <span className="font-display text-3xl font-semibold">
                        16
                    </span>
                </div>
                <div>
                    <p className="font-display text-xl font-semibold">
                        {t('site.visuals.events.title')}
                    </p>
                    <p className="text-sm text-muted-foreground">
                        {t('site.visuals.events.place')}
                    </p>
                </div>
            </div>
            <div className="grid grid-cols-2 border-t border-border">
                <div className="border-r border-border p-4">
                    <p className="text-xs text-muted-foreground">
                        {t('site.visuals.events.member')}
                    </p>
                    <p className="font-display text-2xl font-semibold">$25</p>
                </div>
                <div className="p-4">
                    <p className="text-xs text-muted-foreground">
                        {t('site.visuals.events.public')}
                    </p>
                    <p className="font-display text-2xl font-semibold">$45</p>
                </div>
            </div>
            <p className="flex items-center gap-2 border-t border-border px-5 py-4 text-sm">
                <BadgeCheck className="size-4 text-reos-tone-success-fg" />
                {t('site.visuals.events.ce', { count: 2 })}
            </p>
        </Panel>
    );
}

function DirectoryVisual() {
    const { t } = useTranslation();

    return (
        <div className="space-y-4">
            <Panel>
                <div className="flex items-start gap-4">
                    <span className="flex size-12 shrink-0 items-center justify-center rounded-reos-md bg-reos-site-ink font-display text-lg font-semibold text-reos-on-site-ink">
                        GC
                    </span>
                    <div className="flex-1">
                        <p className="font-semibold">
                            {t('site.visuals.directory.name')}
                        </p>
                        <p className="mt-0.5 flex items-center gap-1 text-sm text-reos-tone-success-fg">
                            <BadgeCheck className="size-4" />
                            {t('site.visuals.directory.verified')}
                        </p>
                    </div>
                    <span className="flex items-center gap-1 text-sm font-semibold">
                        <Star className="size-4 fill-current text-reos-site-brass" />
                        4.9
                    </span>
                </div>
                <div className="mt-4 flex flex-wrap gap-2">
                    {['Houston', 'Katy', 'Sugar Land'].map((city) => (
                        <Chip key={city} tone="neutral">
                            {city}
                        </Chip>
                    ))}
                </div>
            </Panel>
            <Panel className="ml-8 p-4">
                <p className="text-xs font-semibold text-muted-foreground">
                    {t('site.visuals.directory.request')}
                </p>
                <p className="mt-1 text-sm font-semibold">
                    {t('site.visuals.directory.requestWhat')}
                </p>
                <span className="mt-3 inline-flex rounded-reos-md bg-primary px-3 py-2 text-xs font-semibold text-primary-foreground">
                    {t('site.visuals.directory.reply')}
                </span>
            </Panel>
        </div>
    );
}
