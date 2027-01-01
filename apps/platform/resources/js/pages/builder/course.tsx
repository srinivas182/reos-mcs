import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    BookOpen,
    Clapperboard,
    ClipboardCheck,
    FolderOpen,
    LayoutDashboard,
    ListTree,
    MousePointerClick,
    Rocket,
    Settings2,
    Target,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';
import { AiPlan } from '@/components/builder/ai-plan';
import { BuilderSettingsCard } from '@/components/builder/builder-settings';
import { LessonList } from '@/components/builder/lesson-list';
import { ModuleList } from '@/components/builder/module-list';
import { SeatTimeNotice } from '@/components/builder/seat-time';
import { SourceMaterial } from '@/components/builder/source-material';
import type {
    BuilderCourse,
    BuilderModule,
    BuilderSettings,
    ModuleRow,
    RoleRule,
} from '@/components/builder/types';
import { statusTone } from '@/components/builder/types';
import { LessonWorkspace } from '@/components/course-studio/lesson-workspace';
import type { Tab as LessonTab } from '@/components/course-studio/lesson-workspace';
import { OutcomesPanel } from '@/components/course-studio/outcomes-panel';
import { StudioOutline, matches } from '@/components/course-studio/outline';
import {
    SelectionBar,
    needsVideo,
} from '@/components/course-studio/selection-bar';
import type {
    BlueprintUnit,
    OutlineLesson,
    OutlineUnit,
    QuizOptions,
    StudioLesson,
    StudioVideoSettings,
} from '@/components/course-studio/types';
import { duration } from '@/components/course-studio/types';
import { UnitCheck } from '@/components/course-studio/unit-check';
import { VideoThumb } from '@/components/course-studio/video-thumb';
import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';
import { useActiveRole } from '@/hooks/use-active-role';
import { cn } from '@/lib/utils';
import { index, show, status } from '@/routes/builder';

type CourseTab =
    | 'overview'
    | 'outcomes'
    | 'curriculum'
    | 'materials'
    | 'settings';

const TABS: { key: CourseTab; icon: LucideIcon }[] = [
    { key: 'overview', icon: LayoutDashboard },
    { key: 'outcomes', icon: Target },
    { key: 'curriculum', icon: ListTree },
    { key: 'materials', icon: FolderOpen },
    { key: 'settings', icon: Settings2 },
];

/**
 * The course studio (instructor web screen 43, A7.2; rebuilt in S23.23):
 * everything about one course in one place, in tabs.
 *
 * - Overview: where the course stands, what needs doing, progress by unit.
 * - Outcomes: what learners will be able to do, and the exam blueprint.
 * - Curriculum: every unit, lesson and unit check in order; a lesson opens
 *   beside the outline with its video, script (remarks and a new AI draft),
 *   and quiz and cards, and Publish. Ticked lessons get their videos made
 *   together, with the cost shown first.
 * - Materials: units, source material, AI drafting and hand-written lessons.
 * - Settings: presenter, languages, lesson length, seat time.
 *
 * The page checks on lessons and videos being made every 10 seconds.
 */
export default function CourseBuilderCourse({
    course,
    modules,
    module,
    settings,
    presenters,
    roles,
    vendor_live,
    outline = [],
    outcomes = [],
    blueprint = [],
    lesson = null,
    video = {
        vendor: 'heygen',
        live: false,
        cost_per_minute: null,
        languages: 2,
    },
    quiz = { topics: [], portions: [], difficulties: [] },
    learner_url = null,
    presenter_name = null,
}: {
    course: BuilderCourse;
    modules: ModuleRow[];
    module: BuilderModule | null;
    settings: BuilderSettings;
    presenters: { value: string; label: string }[];
    roles: RoleRule[];
    vendor_live: boolean;
    vendors: string[];
    outline?: OutlineUnit[];
    outcomes?: string[];
    blueprint?: BlueprintUnit[];
    lesson?: StudioLesson | null;
    video?: StudioVideoSettings;
    quiz?: QuizOptions;
    learner_url?: string | null;
    presenter_name?: string | null;
}) {
    const { t } = useTranslation();
    const activeRole = useActiveRole();
    const { url } = usePage();
    const query = new URLSearchParams(url.split('?')[1] ?? '');
    const asked = query.get('tab') as CourseTab | null;
    const [tab, setTab] = useState<CourseTab>(
        asked && TABS.some((x) => x.key === asked)
            ? asked
            : lesson
              ? 'curriculum'
              : query.has('module')
                ? 'materials'
                : 'overview',
    );
    const [openUnit, setOpenUnit] = useState<number | null>(null);
    const [lessonTab, setLessonTab] = useState<LessonTab | undefined>(
        undefined,
    );
    const [selected, setSelected] = useState<Set<number>>(new Set());
    const lessons = useMemo(() => outline.flatMap((u) => u.lessons), [outline]);
    const presenter =
        presenter_name ??
        presenters.find((p) => p.value === settings.presenter)?.label ??
        t('courseStudio.presenter');
    const generating =
        module?.lessons.some((l) => l.status === 'generating') ?? false;
    const busy =
        generating ||
        lessons.some(
            (l) => l.status === 'generating' || l.video.state === 'making',
        );

    // While lessons or videos are being made, check every 10 seconds.
    useEffect(() => {
        if (!busy) {
            return;
        }
        const timer = window.setInterval(
            () =>
                router.reload({
                    only: ['outline', 'lesson', 'module', 'modules'],
                }),
            10000,
        );

        return () => window.clearInterval(timer);
    }, [busy]);

    const openLesson = (id: number | null, opening?: LessonTab) => {
        setOpenUnit(null);
        setLessonTab(opening);
        setTab('curriculum');
        router.get(
            show(
                { course: course.id },
                { query: id === null ? { tab: 'curriculum' } : { lesson: id } },
            ).url,
            {},
            {
                preserveState: true,
                preserveScroll: true,
                only: ['lesson', 'learner_url', 'module'],
            },
        );
    };

    const switchTab = (next: CourseTab) => {
        setTab(next);
        window.history.replaceState(
            window.history.state,
            '',
            show(
                { course: course.id },
                {
                    query: {
                        tab: next,
                        ...(lesson && next === 'curriculum'
                            ? { lesson: lesson.lesson.id }
                            : {}),
                    },
                },
            ).url,
        );
    };

    const select = (ids: number[], on: boolean) =>
        setSelected((prev) => {
            const next = new Set(prev);
            ids.forEach((id) => (on ? next.add(id) : next.delete(id)));

            return next;
        });

    const published = lessons.filter((l) => l.status === 'approved').length;
    const ai = lessons.filter((l) => l.ai).length;
    const withVideo = lessons.filter((l) =>
        ['ready', 'review'].includes(l.video.state),
    ).length;
    const toReview = lessons.filter((l) => matches(l, 'review')).length;
    const noVideo = lessons.filter(needsVideo);
    const percent =
        lessons.length === 0
            ? 0
            : Math.round((published / lessons.length) * 100);
    const unit = outline.find((u) => u.id === openUnit) ?? null;

    return (
        <>
            <Head title={course.title} />
            <div className="space-y-5 px-4 py-6 md:px-8">
                <Link
                    href={index()}
                    className="inline-flex min-h-touch items-center gap-2 font-medium text-primary underline-offset-4 hover:underline"
                >
                    <ArrowLeft aria-hidden className="size-5" />
                    {activeRole === 'school_admin'
                        ? t('nav.courseCatalogue')
                        : t('builder.back')}
                </Link>

                <header className="rounded-reos-xl overflow-hidden bg-reos-hero-bg text-reos-hero-text">
                    <div className="flex flex-wrap items-center justify-between gap-4 p-5 md:px-7">
                        <div className="flex min-w-0 items-center gap-4">
                            <span
                                aria-hidden
                                className="hidden size-14 shrink-0 items-center justify-center rounded-reos-lg bg-white/10 sm:inline-flex"
                            >
                                <BookOpen className="size-7" />
                            </span>
                            <div className="min-w-0">
                                <h1 className="font-display text-2xl font-bold tracking-tight md:text-3xl">
                                    {course.title}
                                </h1>
                                <p className="text-reos-hero-muted">
                                    {t('courseStudio.hero.meta', {
                                        count: outline.length,
                                        units: outline.length,
                                        lessons: lessons.length,
                                        presenter,
                                    })}
                                    {course.hours !== null
                                        ? ` · ${t('courseStudio.hero.hours', { hours: course.hours })}`
                                        : ''}
                                </p>
                            </div>
                        </div>
                        <div className="flex flex-wrap items-center gap-3">
                            <Ring
                                percent={percent}
                                label={t('courseStudio.hero.published')}
                                value={`${published}/${lessons.length}`}
                            />
                            <Pill
                                label={t('courseStudio.hero.videos', {
                                    presenter,
                                })}
                                value={`${withVideo}/${ai}`}
                            />
                            <Pill
                                label={t('courseStudio.hero.toReview')}
                                value={String(toReview)}
                            />
                            <span
                                className={cn(
                                    'inline-flex items-center rounded-reos-pill px-3 py-1 text-sm font-semibold',
                                    statusTone(course.status),
                                )}
                            >
                                {t(`builder.statuses.${course.status}`)}
                            </span>
                            {course.can_publish ? (
                                <Button
                                    variant={
                                        course.status === 'live'
                                            ? 'outline'
                                            : 'default'
                                    }
                                    className={
                                        course.status === 'live'
                                            ? 'border-reos-hero-muted bg-transparent text-reos-hero-text hover:bg-white/10 hover:text-reos-hero-text'
                                            : undefined
                                    }
                                    onClick={() =>
                                        router.put(
                                            status(course.id).url,
                                            {
                                                status:
                                                    course.status === 'live'
                                                        ? 'hidden'
                                                        : 'live',
                                            },
                                            {
                                                preserveScroll: true,
                                                onError: (errors) => {
                                                    const message =
                                                        errors.status ??
                                                        errors.approvals;
                                                    if (message) {
                                                        toast.error(message);
                                                    }
                                                },
                                            },
                                        )
                                    }
                                >
                                    {course.status === 'live'
                                        ? t('builder.unpublish')
                                        : t('builder.publish')}
                                </Button>
                            ) : null}
                        </div>
                    </div>
                    <div
                        role="tablist"
                        aria-label={t('courseStudio.courseTabs.label')}
                        className="flex gap-1 overflow-x-auto bg-black/20 px-3 md:px-5"
                    >
                        {TABS.map(({ key, icon: Icon }) => (
                            <button
                                key={key}
                                type="button"
                                role="tab"
                                id={`course-tab-${key}`}
                                aria-selected={tab === key}
                                aria-controls={`course-panel-${key}`}
                                onClick={() => switchTab(key)}
                                className={cn(
                                    'inline-flex min-h-touch items-center gap-2 border-b-2 px-4 font-semibold whitespace-nowrap transition-colors',
                                    tab === key
                                        ? 'border-reos-hero-accent text-reos-hero-text'
                                        : 'border-transparent text-reos-hero-muted hover:text-reos-hero-text',
                                )}
                            >
                                <Icon aria-hidden className="size-5" />
                                {t(`courseStudio.courseTabs.${key}`)}
                                {key === 'curriculum' && toReview > 0 ? (
                                    <span className="rounded-reos-pill bg-reos-hero-accent px-2 text-sm text-reos-hero-bg tabular-nums">
                                        {toReview}
                                    </span>
                                ) : null}
                            </button>
                        ))}
                    </div>
                </header>

                <SeatTimeNotice course={course} />

                <div
                    role="tabpanel"
                    id={`course-panel-${tab}`}
                    aria-labelledby={`course-tab-${tab}`}
                    className="space-y-6"
                >
                    {tab === 'overview' ? (
                        <Overview
                            outline={outline}
                            toReview={toReview}
                            noVideo={noVideo}
                            published={published}
                            total={lessons.length}
                            onReview={() => {
                                const first = lessons.find((l) =>
                                    matches(l, 'review'),
                                );
                                if (first) {
                                    openLesson(first.id);
                                }
                            }}
                            onVideos={() => {
                                select(
                                    noVideo.map((l) => l.id),
                                    true,
                                );
                                switchTab('curriculum');
                            }}
                            onOpen={(id) => openLesson(id)}
                        />
                    ) : null}

                    {tab === 'outcomes' ? (
                        <OutcomesPanel
                            courseId={course.id}
                            outcomes={outcomes}
                            blueprint={blueprint}
                        />
                    ) : null}

                    {tab === 'curriculum' ? (
                        outline.length === 0 ? (
                            <EmptyState
                                icon={ListTree}
                                title={t('builder.noModulesTitle')}
                                description={t('builder.noModules')}
                            />
                        ) : (
                            <div className="grid items-start gap-6 lg:grid-cols-[minmax(22rem,27rem)_minmax(0,1fr)]">
                                <div className="lg:sticky lg:top-4">
                                    <div className="flex max-h-[70vh] flex-col lg:max-h-[calc(100vh-2rem)]">
                                        <StudioOutline
                                            units={outline}
                                            open={
                                                openUnit === null
                                                    ? (lesson?.lesson.id ??
                                                      null)
                                                    : null
                                            }
                                            selected={selected}
                                            onSelect={select}
                                            onOpen={(id) => openLesson(id)}
                                            openUnit={openUnit}
                                            onOpenUnit={(id) => setOpenUnit(id)}
                                        />
                                    </div>
                                </div>
                                <div className="min-w-0">
                                    {unit ? (
                                        <UnitCheck
                                            unit={unit}
                                            onOpenQuiz={(id) =>
                                                openLesson(id, 'quiz')
                                            }
                                        />
                                    ) : lesson ? (
                                        <LessonWorkspace
                                            data={lesson}
                                            settings={video}
                                            quiz={quiz}
                                            presenter={presenter}
                                            learnerUrl={learner_url}
                                            initialTab={lessonTab}
                                        />
                                    ) : (
                                        <EmptyState
                                            icon={MousePointerClick}
                                            title={t(
                                                'courseStudio.curriculum.pickTitle',
                                            )}
                                            description={t(
                                                'courseStudio.curriculum.pick',
                                            )}
                                        />
                                    )}
                                </div>
                            </div>
                        )
                    ) : null}

                    {tab === 'materials' ? (
                        <section className="space-y-4">
                            <p className="max-w-3xl text-muted-foreground">
                                {t('courseStudio.build.body')}
                            </p>
                            <div className="grid gap-6 xl:grid-cols-[18rem_minmax(0,1fr)]">
                                <ModuleList
                                    courseId={course.id}
                                    modules={modules}
                                    current={module?.id ?? null}
                                />
                                {module === null ? null : (
                                    <div className="min-w-0 space-y-6">
                                        <h2 className="text-xl font-semibold">
                                            {module.title}
                                        </h2>
                                        <SourceMaterial
                                            moduleId={module.id}
                                            sources={module.sources}
                                            roles={roles}
                                        />
                                        <AiPlan
                                            moduleId={module.id}
                                            plan={module.plan}
                                            generating={generating}
                                            vendorLive={vendor_live}
                                        />
                                        <LessonList
                                            moduleId={module.id}
                                            lessons={module.lessons}
                                        />
                                    </div>
                                )}
                            </div>
                        </section>
                    ) : null}

                    {tab === 'settings' ? (
                        <div className="grid items-start gap-6 xl:grid-cols-2">
                            <BuilderSettingsCard
                                courseId={course.id}
                                settings={settings}
                                presenters={presenters}
                            />
                            <div className="space-y-6">
                                <section className="space-y-2 rounded-reos-lg border border-border bg-card p-6">
                                    <h2 className="text-lg font-semibold">
                                        {t('courseStudio.settings.videoTitle')}
                                    </h2>
                                    <p className="text-muted-foreground">
                                        {video.live
                                            ? t(
                                                  'courseStudio.settings.videoLive',
                                                  {
                                                      vendor:
                                                          video.vendor ===
                                                          'heygen'
                                                              ? 'HeyGen'
                                                              : 'Synthesia',
                                                  },
                                              )
                                            : t(
                                                  'courseStudio.video.notConnected',
                                              )}
                                    </p>
                                    <p className="text-muted-foreground">
                                        {video.cost_per_minute === null
                                            ? t('courseStudio.cost.setPrice')
                                            : t('courseStudio.settings.price', {
                                                  price: video.cost_per_minute,
                                              })}
                                    </p>
                                </section>
                            </div>
                        </div>
                    ) : null}
                </div>
            </div>

            <SelectionBar
                courseId={course.id}
                lessons={lessons.filter((l) => selected.has(l.id))}
                settings={video}
                onClear={() => setSelected(new Set())}
            />
        </>
    );
}

function Pill({ label, value }: { label: string; value: string }) {
    return (
        <span className="inline-flex flex-col rounded-reos-md bg-white/5 px-3 py-1.5 ring-1 ring-white/10">
            <span className="text-sm text-reos-hero-muted">{label}</span>
            <span className="font-display text-lg leading-6 font-bold tabular-nums">
                {value}
            </span>
        </span>
    );
}

function Ring({
    percent,
    label,
    value,
}: {
    percent: number;
    label: string;
    value: string;
}) {
    const r = 18;
    const c = 2 * Math.PI * r;

    return (
        <span className="inline-flex items-center gap-3 rounded-reos-md bg-white/5 py-1.5 pr-3 pl-1.5 ring-1 ring-white/10">
            <svg viewBox="0 0 44 44" className="size-11 -rotate-90" aria-hidden>
                <circle
                    cx="22"
                    cy="22"
                    r={r}
                    fill="none"
                    strokeWidth="5"
                    className="stroke-reos-hero-track"
                />
                <circle
                    cx="22"
                    cy="22"
                    r={r}
                    fill="none"
                    strokeWidth="5"
                    strokeLinecap="round"
                    strokeDasharray={c}
                    strokeDashoffset={c - (c * percent) / 100}
                    className="stroke-reos-hero-progress"
                />
            </svg>
            <span className="inline-flex flex-col">
                <span className="text-sm text-reos-hero-muted">{label}</span>
                <span className="font-display text-lg leading-6 font-bold tabular-nums">
                    {value}
                </span>
            </span>
        </span>
    );
}

function Overview({
    outline,
    toReview,
    noVideo,
    published,
    total,
    onReview,
    onVideos,
    onOpen,
}: {
    outline: OutlineUnit[];
    toReview: number;
    noVideo: OutlineLesson[];
    published: number;
    total: number;
    onReview: () => void;
    onVideos: () => void;
    onOpen: (id: number) => void;
}) {
    const { t } = useTranslation();
    const cards = [
        {
            icon: ClipboardCheck,
            title: t('courseStudio.overview.review.title', { count: toReview }),
            body: t('courseStudio.overview.review.body'),
            action:
                toReview > 0 ? t('courseStudio.overview.review.action') : null,
            onClick: onReview,
        },
        {
            icon: Clapperboard,
            title: t('courseStudio.overview.videos.title', {
                count: noVideo.length,
            }),
            body:
                noVideo.length > 0
                    ? t('courseStudio.overview.videos.length', {
                          length: duration(
                              noVideo.reduce((s, l) => s + l.video.estimate, 0),
                          ),
                      })
                    : t('courseStudio.overview.videos.body'),
            action:
                noVideo.length > 0
                    ? t('courseStudio.overview.videos.action')
                    : null,
            onClick: onVideos,
        },
        {
            icon: Rocket,
            title: t('courseStudio.overview.live.title', {
                done: published,
                total,
            }),
            body: t('courseStudio.overview.live.body'),
            action: null,
            onClick: () => undefined,
        },
    ];

    return (
        <div className="space-y-8">
            <section aria-labelledby="studio-overview" className="space-y-4">
                <h2 id="studio-overview" className="text-xl font-semibold">
                    {t('courseStudio.overview.title')}
                </h2>
                <div className="grid gap-4 md:grid-cols-3">
                    {cards.map((card) => (
                        <article
                            key={card.title}
                            className="flex flex-col gap-3 rounded-reos-lg border border-border bg-card p-5"
                        >
                            <span
                                aria-hidden
                                className="inline-flex size-11 items-center justify-center rounded-reos-md bg-reos-action-tint text-reos-action-pressed"
                            >
                                <card.icon className="size-6" />
                            </span>
                            <h3 className="text-lg font-semibold">
                                {card.title}
                            </h3>
                            <p className="flex-1 text-muted-foreground">
                                {card.body}
                            </p>
                            {card.action ? (
                                <Button
                                    variant="outline"
                                    onClick={card.onClick}
                                    className="self-start"
                                >
                                    {card.action}
                                </Button>
                            ) : null}
                        </article>
                    ))}
                </div>
            </section>

            <section aria-labelledby="studio-units" className="space-y-4">
                <h2 id="studio-units" className="text-xl font-semibold">
                    {t('courseStudio.overview.units')}
                </h2>
                <div className="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
                    {outline.map((u) => {
                        const done = u.lessons.filter(
                            (l) => l.status === 'approved',
                        ).length;
                        const pct =
                            u.lessons.length === 0
                                ? 0
                                : Math.round((done / u.lessons.length) * 100);

                        return (
                            <article
                                key={u.id}
                                className="space-y-3 rounded-reos-lg border border-border bg-card p-5"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <h3 className="font-semibold">{u.title}</h3>
                                    <span className="shrink-0 text-sm text-muted-foreground tabular-nums">
                                        {t('courseStudio.outline.published', {
                                            done,
                                            total: u.lessons.length,
                                        })}
                                    </span>
                                </div>
                                <div
                                    aria-hidden
                                    className="h-1.5 overflow-hidden rounded-reos-pill bg-reos-surface-muted"
                                >
                                    <div
                                        className={cn(
                                            'h-full rounded-reos-pill',
                                            pct >= 85
                                                ? 'bg-reos-success'
                                                : 'bg-reos-action',
                                        )}
                                        style={{ width: `${pct}%` }}
                                    />
                                </div>
                                <ul className="flex flex-wrap gap-2">
                                    {u.lessons.map((l) => (
                                        <li key={l.id}>
                                            <button
                                                type="button"
                                                onClick={() => onOpen(l.id)}
                                                title={l.title}
                                                aria-label={`${l.title}: ${t(`courseStudio.video.states.${l.video.state}`)}`}
                                                className="rounded-reos-sm"
                                            >
                                                <VideoThumb video={l.video} />
                                            </button>
                                        </li>
                                    ))}
                                </ul>
                            </article>
                        );
                    })}
                </div>
            </section>
        </div>
    );
}
