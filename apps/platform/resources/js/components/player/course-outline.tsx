import { Link } from '@inertiajs/react';
import { CheckCircle2, Circle, Lock, PlayCircle } from 'lucide-react';
import { useEffect, useRef } from 'react';
import { useTranslation } from 'react-i18next';
import { cn } from '@/lib/utils';
import { lesson as openLesson } from '@/routes/learn';

export type PlayerOutline = {
    course: { id: number; title: string };
    percent: number;
    units: {
        id: number | null;
        title: string | null;
        lessons: {
            id: number;
            title: string;
            minutes: number | null;
            done: boolean;
            locked: boolean;
            current: boolean;
        }[];
    }[];
};

/**
 * The course beside the player (web journey screen 5, S23.23): how far
 * the learner is, and every unit and lesson in order, done, locked or
 * current, so they always know where they are and what's next.
 */
export function CourseOutline({ outline }: { outline: PlayerOutline }) {
    const { t } = useTranslation();
    const current = useRef<HTMLAnchorElement>(null);
    const total = outline.units.reduce((s, u) => s + u.lessons.length, 0);
    const done = outline.units.reduce(
        (s, u) => s + u.lessons.filter((l) => l.done).length,
        0,
    );

    // Keep the current lesson in view inside the outline.
    useEffect(() => {
        current.current?.scrollIntoView({ block: 'nearest' });
    }, []);

    return (
        <nav
            aria-label={t('learn.outline.label')}
            className="flex max-h-[70vh] flex-col rounded-reos-lg border border-border bg-card lg:max-h-[calc(100vh-2rem)]"
        >
            <div className="space-y-2 border-b border-border p-4">
                <p className="font-semibold">{outline.course.title}</p>
                <div className="flex items-center gap-3">
                    <div
                        role="progressbar"
                        aria-valuenow={outline.percent}
                        aria-valuemin={0}
                        aria-valuemax={100}
                        aria-label={t('learn.outline.progress')}
                        className="h-2 flex-1 overflow-hidden rounded-reos-pill bg-reos-surface-muted"
                    >
                        <div
                            className="h-full rounded-reos-pill bg-reos-success"
                            style={{ width: `${outline.percent}%` }}
                        />
                    </div>
                    <span className="text-sm text-muted-foreground tabular-nums">
                        {t('learn.outline.done', { done, total })}
                    </span>
                </div>
            </div>
            <div className="min-h-0 flex-1 overflow-y-auto overscroll-contain p-2">
                {outline.units.map((unit) => (
                    <section key={unit.id ?? 'lessons'} className="py-1">
                        {unit.title ? (
                            <h3 className="px-2 pt-2 pb-1 text-sm font-semibold text-muted-foreground">
                                {unit.title}
                            </h3>
                        ) : null}
                        <ol>
                            {unit.lessons.map((l) => (
                                <li key={l.id}>
                                    <Link
                                        ref={l.current ? current : undefined}
                                        href={openLesson(l.id)}
                                        aria-current={
                                            l.current ? 'page' : undefined
                                        }
                                        className={cn(
                                            'flex min-h-touch items-start gap-3 rounded-reos-md px-2 py-2',
                                            l.current
                                                ? 'bg-reos-action-tint font-semibold text-reos-action-pressed'
                                                : 'hover:bg-reos-surface-muted',
                                        )}
                                    >
                                        {l.current ? (
                                            <PlayCircle
                                                aria-hidden
                                                className="mt-0.5 size-5 shrink-0"
                                            />
                                        ) : l.done ? (
                                            <CheckCircle2
                                                aria-hidden
                                                className="mt-0.5 size-5 shrink-0 text-reos-success"
                                            />
                                        ) : l.locked ? (
                                            <Lock
                                                aria-hidden
                                                className="mt-0.5 size-5 shrink-0 text-muted-foreground"
                                            />
                                        ) : (
                                            <Circle
                                                aria-hidden
                                                className="mt-0.5 size-5 shrink-0 text-muted-foreground"
                                            />
                                        )}
                                        <span className="min-w-0 flex-1">
                                            <span className="block">
                                                {l.title}
                                            </span>
                                            <span className="text-sm font-normal text-muted-foreground">
                                                {[
                                                    l.minutes
                                                        ? t(
                                                              'learn.outline.minutes',
                                                              {
                                                                  count: l.minutes,
                                                              },
                                                          )
                                                        : null,
                                                    l.done
                                                        ? t(
                                                              'learn.outline.completed',
                                                          )
                                                        : l.locked
                                                          ? t(
                                                                'learn.outline.locked',
                                                            )
                                                          : null,
                                                ]
                                                    .filter(Boolean)
                                                    .join(' · ')}
                                            </span>
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ol>
                    </section>
                ))}
            </div>
        </nav>
    );
}
