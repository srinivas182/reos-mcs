import {
    DndContext,
    KeyboardSensor,
    PointerSensor,
    closestCenter,
    useSensor,
    useSensors,
} from '@dnd-kit/core';
import type { DragEndEvent } from '@dnd-kit/core';
import {
    SortableContext,
    arrayMove,
    sortableKeyboardCoordinates,
    useSortable,
    verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { router } from '@inertiajs/react';
import { ChevronDown, GripVertical, ListChecks, Search } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { statusTone } from '@/components/builder/types';
import { Checkbox } from '@/components/ui/checkbox';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { reorder } from '@/routes/builder/studio';
import type { OutlineLesson, OutlineUnit } from './types';
import { VideoThumb } from './video-thumb';

export type OutlineFilter = 'all' | 'review' | 'video' | 'published';

const FILTERS: OutlineFilter[] = ['all', 'review', 'video', 'published'];

/** Whether a lesson shows under a filter. */
export function matches(lesson: OutlineLesson, filter: OutlineFilter): boolean {
    switch (filter) {
        case 'review':
            return (
                lesson.status === 'in_review' ||
                lesson.video.state === 'review' ||
                lesson.to_review > 0
            );
        case 'video':
            return (
                lesson.ai &&
                ['placeholder', 'failed', 'none'].includes(
                    lesson.video.state,
                ) &&
                lesson.lines.total > 0
            );
        case 'published':
            return lesson.status === 'approved';
        default:
            return true;
    }
}

/**
 * The course outline (course studio, S23.23): every unit with its progress
 * and its lessons, each with a video tile, status and what's left to do.
 * Search and filters narrow it; tick lessons to make their videos together;
 * drag a lesson (or use its handle with the keyboard) to reorder it in its
 * unit. Clicking a lesson opens it in the workspace.
 */
export function StudioOutline({
    units,
    open,
    selected,
    onSelect,
    onOpen,
    openUnit = null,
    onOpenUnit,
}: {
    units: OutlineUnit[];
    open: number | null;
    selected: Set<number>;
    onSelect: (ids: number[], on: boolean) => void;
    onOpen: (id: number) => void;
    /** The unit whose check is open. */
    openUnit?: number | null;
    onOpenUnit?: (id: number) => void;
}) {
    const { t } = useTranslation();
    const [query, setQuery] = useState('');
    const [filter, setFilter] = useState<OutlineFilter>('all');
    const [closed, setClosed] = useState<Set<number>>(new Set());
    const q = query.trim().toLowerCase();

    const counts = useMemo(() => {
        const all = units.flatMap((u) => u.lessons);

        return Object.fromEntries(
            FILTERS.map((f) => [f, all.filter((l) => matches(l, f)).length]),
        ) as Record<OutlineFilter, number>;
    }, [units]);

    // Every lesson the search and filter show, to tick in one go (S23.24).
    const shownIds = units
        .flatMap((u) => u.lessons)
        .filter(
            (l) =>
                matches(l, filter) &&
                (q === '' || l.title.toLowerCase().includes(q)),
        )
        .map((l) => l.id);
    const allShown =
        shownIds.length > 0 && shownIds.every((id) => selected.has(id));

    return (
        <nav
            aria-label={t('courseStudio.outline.label')}
            className="flex min-h-0 flex-col rounded-reos-lg border border-border bg-card"
        >
            <div className="space-y-3 border-b border-border p-4">
                <div className="relative">
                    <Search
                        aria-hidden
                        className="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        type="search"
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                        placeholder={t('courseStudio.outline.search')}
                        aria-label={t('courseStudio.outline.search')}
                        className="pl-10"
                    />
                </div>
                <div
                    role="radiogroup"
                    aria-label={t('courseStudio.outline.filterLabel')}
                    className="flex flex-wrap gap-2"
                >
                    {FILTERS.map((f) => (
                        <button
                            key={f}
                            type="button"
                            role="radio"
                            aria-checked={filter === f}
                            onClick={() => setFilter(f)}
                            className={cn(
                                'inline-flex min-h-touch items-center gap-1.5 rounded-reos-pill border px-3 text-sm font-semibold transition-colors',
                                filter === f
                                    ? 'border-transparent bg-reos-action-tint text-reos-action-pressed'
                                    : 'border-border text-muted-foreground hover:bg-reos-surface-muted',
                            )}
                        >
                            {t(`courseStudio.outline.filters.${f}`)}
                            <span className="tabular-nums">{counts[f]}</span>
                        </button>
                    ))}
                </div>
                {shownIds.length > 0 ? (
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() => onSelect(shownIds, !allShown)}
                        className="self-start"
                    >
                        {allShown
                            ? t('courseStudio.outline.clearShown')
                            : t('courseStudio.outline.selectShown', {
                                  count: shownIds.length,
                              })}
                    </Button>
                ) : null}
            </div>

            <div className="min-h-0 flex-1 space-y-1 overflow-y-auto overscroll-contain p-2">
                {units.map((unit) => {
                    const lessons = unit.lessons.filter(
                        (l) =>
                            matches(l, filter) &&
                            (q === '' || l.title.toLowerCase().includes(q)),
                    );

                    if (
                        lessons.length === 0 &&
                        (q !== '' || filter !== 'all')
                    ) {
                        return null;
                    }

                    return (
                        <Unit
                            key={unit.id}
                            unit={unit}
                            lessons={lessons}
                            sortable={q === '' && filter === 'all'}
                            collapsed={closed.has(unit.id) && q === ''}
                            onToggle={() =>
                                setClosed((prev) => {
                                    const next = new Set(prev);
                                    if (next.has(unit.id)) {
                                        next.delete(unit.id);
                                    } else {
                                        next.add(unit.id);
                                    }

                                    return next;
                                })
                            }
                            open={open}
                            selected={selected}
                            onSelect={onSelect}
                            onOpen={onOpen}
                            checkOpen={openUnit === unit.id}
                            onOpenCheck={
                                onOpenUnit && q === '' && filter === 'all'
                                    ? () => onOpenUnit(unit.id)
                                    : undefined
                            }
                        />
                    );
                })}
            </div>
        </nav>
    );
}

function Unit({
    unit,
    lessons,
    sortable,
    collapsed,
    onToggle,
    open,
    selected,
    onSelect,
    onOpen,
    checkOpen,
    onOpenCheck,
}: {
    unit: OutlineUnit;
    lessons: OutlineLesson[];
    sortable: boolean;
    collapsed: boolean;
    onToggle: () => void;
    open: number | null;
    selected: Set<number>;
    onSelect: (ids: number[], on: boolean) => void;
    onOpen: (id: number) => void;
    checkOpen: boolean;
    onOpenCheck?: () => void;
}) {
    const { t } = useTranslation();
    // The order on screen, changed at once on drop, then saved.
    const [order, setOrder] = useState(lessons.map((l) => l.id));
    const ids = lessons.map((l) => l.id).join(',');
    useEffect(
        () => setOrder(ids === '' ? [] : ids.split(',').map(Number)),
        [ids],
    );
    const byId = new Map(lessons.map((l) => [l.id, l]));
    const shown = order
        .map((id) => byId.get(id))
        .filter((l) => l !== undefined);
    const published = unit.lessons.filter(
        (l) => l.status === 'approved',
    ).length;
    const total = unit.lessons.length;
    const percent = total === 0 ? 0 : Math.round((published / total) * 100);
    const selectable = lessons.map((l) => l.id);
    const all =
        selectable.length > 0 && selectable.every((id) => selected.has(id));
    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 6 } }),
        useSensor(KeyboardSensor, {
            coordinateGetter: sortableKeyboardCoordinates,
        }),
    );

    const dropped = ({ active, over }: DragEndEvent) => {
        if (!over || active.id === over.id) {
            return;
        }
        const from = order.indexOf(Number(active.id));
        const to = order.indexOf(Number(over.id));
        setOrder(arrayMove(order, from, to));
        router.post(
            reorder(Number(active.id)).url,
            { index: to },
            { preserveScroll: true, preserveState: true },
        );
    };

    return (
        <section
            aria-labelledby={`unit-${unit.id}`}
            className="rounded-reos-md"
        >
            <div className="flex items-center gap-2 px-2 pt-3 pb-2">
                <Checkbox
                    checked={all}
                    disabled={selectable.length === 0}
                    onCheckedChange={(on) => onSelect(selectable, on === true)}
                    aria-label={t('courseStudio.outline.selectUnit', {
                        unit: unit.title,
                    })}
                />
                <button
                    type="button"
                    onClick={onToggle}
                    aria-expanded={!collapsed}
                    className="flex min-h-touch min-w-0 flex-1 items-center gap-2 rounded-reos-sm text-left"
                >
                    <span className="min-w-0 flex-1">
                        <span
                            id={`unit-${unit.id}`}
                            className="block truncate font-semibold"
                        >
                            {unit.title}
                        </span>
                        <span className="mt-1 flex items-center gap-2">
                            <span
                                aria-hidden
                                className="h-1.5 flex-1 overflow-hidden rounded-reos-pill bg-reos-surface-muted"
                            >
                                <span
                                    className={cn(
                                        'block h-full rounded-reos-pill',
                                        percent >= 85
                                            ? 'bg-reos-success'
                                            : 'bg-reos-action',
                                    )}
                                    style={{ width: `${percent}%` }}
                                />
                            </span>
                            <span className="text-sm text-muted-foreground tabular-nums">
                                {t('courseStudio.outline.published', {
                                    done: published,
                                    total,
                                })}
                            </span>
                        </span>
                    </span>
                    <ChevronDown
                        aria-hidden
                        className={cn(
                            'size-5 shrink-0 text-muted-foreground transition-transform',
                            collapsed && '-rotate-90',
                        )}
                    />
                </button>
            </div>
            {collapsed ? null : (
                <DndContext
                    sensors={sensors}
                    collisionDetection={closestCenter}
                    onDragEnd={dropped}
                >
                    <SortableContext
                        items={order}
                        strategy={verticalListSortingStrategy}
                    >
                        <ol className="space-y-0.5">
                            {shown.map((lesson) => (
                                <Row
                                    key={lesson.id}
                                    lesson={lesson}
                                    sortable={sortable}
                                    open={open === lesson.id}
                                    checked={selected.has(lesson.id)}
                                    onCheck={(on) => onSelect([lesson.id], on)}
                                    onOpen={() => onOpen(lesson.id)}
                                />
                            ))}
                        </ol>
                    </SortableContext>
                    {onOpenCheck &&
                    unit.checkpoint &&
                    unit.checkpoint.questions + unit.checkpoint.flashcards >
                        0 ? (
                        <button
                            type="button"
                            onClick={onOpenCheck}
                            aria-current={checkOpen ? 'true' : undefined}
                            className={cn(
                                'mt-0.5 ml-10 flex min-h-touch w-[calc(100%-2.5rem)] items-center gap-3 rounded-reos-md border border-dashed px-3 py-1.5 text-left',
                                checkOpen
                                    ? 'border-reos-action bg-reos-action-tint'
                                    : 'border-border hover:bg-reos-surface-muted',
                            )}
                        >
                            <span
                                aria-hidden
                                className="inline-flex h-10 w-[4.5rem] shrink-0 items-center justify-center rounded-reos-sm bg-reos-tone-warning-bg text-reos-tone-warning-fg"
                            >
                                <ListChecks className="size-5" />
                            </span>
                            <span className="min-w-0 flex-1">
                                <span className="block font-medium">
                                    {t('courseStudio.check.title')}
                                </span>
                                <span className="block text-sm text-muted-foreground">
                                    {t('courseStudio.check.summary', {
                                        questions: unit.checkpoint.questions,
                                        cards: unit.checkpoint.flashcards,
                                    })}
                                </span>
                            </span>
                        </button>
                    ) : null}
                </DndContext>
            )}
        </section>
    );
}

function Row({
    lesson,
    sortable,
    open,
    checked,
    onCheck,
    onOpen,
}: {
    lesson: OutlineLesson;
    sortable: boolean;
    open: boolean;
    checked: boolean;
    onCheck: (on: boolean) => void;
    onOpen: () => void;
}) {
    const { t } = useTranslation();
    const drag = useSortable({ id: lesson.id, disabled: !sortable });
    const todo =
        lesson.flags > 0
            ? t('courseStudio.outline.flags', { count: lesson.flags })
            : lesson.lines.total > 0 &&
                lesson.lines.approved < lesson.lines.total
              ? t('courseStudio.outline.lines', {
                    done: lesson.lines.approved,
                    total: lesson.lines.total,
                })
              : lesson.to_review > 0
                ? t('courseStudio.outline.items', { count: lesson.to_review })
                : null;

    return (
        <li
            ref={drag.setNodeRef}
            style={{
                transform: CSS.Transform.toString(drag.transform),
                transition: drag.transition,
            }}
            className={cn(
                'group flex items-center gap-2 rounded-reos-md px-2 py-1.5',
                open ? 'bg-reos-action-tint' : 'hover:bg-reos-surface-muted',
                drag.isDragging && 'relative z-10 bg-card shadow-lg',
            )}
        >
            <Checkbox
                checked={checked}
                onCheckedChange={(on) => onCheck(on === true)}
                aria-label={t('courseStudio.outline.select', {
                    lesson: lesson.title,
                })}
            />
            <button
                type="button"
                onClick={onOpen}
                aria-current={open ? 'true' : undefined}
                className="flex min-h-touch min-w-0 flex-1 items-center gap-3 rounded-reos-sm text-left"
            >
                <VideoThumb video={lesson.video} />
                <span className="min-w-0 flex-1">
                    <span
                        className={cn(
                            'line-clamp-2',
                            open ? 'font-semibold' : 'font-medium',
                        )}
                    >
                        {lesson.title}
                    </span>
                    <span className="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted-foreground">
                        <span
                            className={cn(
                                'inline-flex rounded-reos-pill px-2 font-semibold',
                                statusTone(lesson.status),
                            )}
                        >
                            {t(`courseStudio.status.${lesson.status}`)}
                        </span>
                        {todo ? <span>{todo}</span> : null}
                    </span>
                </span>
            </button>
            {sortable ? (
                <button
                    type="button"
                    {...drag.attributes}
                    {...drag.listeners}
                    aria-label={t('courseStudio.outline.move', {
                        lesson: lesson.title,
                    })}
                    className="inline-flex size-touch shrink-0 cursor-grab items-center justify-center rounded-reos-sm text-muted-foreground opacity-60 group-hover:opacity-100 focus-visible:opacity-100 active:cursor-grabbing"
                >
                    <GripVertical aria-hidden className="size-5" />
                </button>
            ) : null}
        </li>
    );
}
