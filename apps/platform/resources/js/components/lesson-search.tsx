import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useId, useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { Input } from '@/components/ui/input';
import { getJson } from '@/lib/content';
import { cn } from '@/lib/utils';
import { courses as coursesApi } from '@/routes/api/learn';
import { index as learn, lesson as lessonPage } from '@/routes/learn';

export type LessonOption = { id: number; title: string; course: string };

type CourseRow = {
    title: string;
    lessons: { id: number; title: string; locked: boolean }[];
};

/** Lessons whose title has every word typed, best (title starts with it) first. */
export function matchLessons(
    lessons: LessonOption[],
    query: string,
    limit = 6,
): LessonOption[] {
    const words = query.toLowerCase().split(/\s+/).filter(Boolean);
    if (words.length === 0) return [];
    const hits = lessons.filter((l) => {
        const title = `${l.title} ${l.course}`.toLowerCase();

        return words.every((w) => title.includes(w));
    });
    const first = query.trim().toLowerCase();

    return hits
        .sort(
            (a, b) =>
                Number(b.title.toLowerCase().startsWith(first)) -
                Number(a.title.toLowerCase().startsWith(first)),
        )
        .slice(0, limit);
}

/**
 * The top bar's "Search your lessons" (A5.3b): as the learner types, the
 * lessons whose names match are listed under the box to open straight away
 * (S23.8, Usha's suggestion); Enter without choosing one searches inside
 * the lessons as before.
 */
export function LessonSearch() {
    const { t } = useTranslation();
    const id = useId();
    const [query, setQuery] = useState('');
    const [lessons, setLessons] = useState<LessonOption[] | null>(null);
    const [active, setActive] = useState(-1);
    const [open, setOpen] = useState(false);
    const loading = useRef(false);
    const shown = lessons ? matchLessons(lessons, query) : [];
    const expanded = open && shown.length > 0;

    const load = () => {
        if (lessons !== null || loading.current) return;
        loading.current = true;
        getJson<{ data: CourseRow[] }>(coursesApi().url)
            .then(({ data }) =>
                setLessons(
                    data.flatMap((c) =>
                        c.lessons
                            .filter((l) => !l.locked)
                            .map((l) => ({
                                id: l.id,
                                title: l.title,
                                course: c.title,
                            })),
                    ),
                ),
            )
            .catch(() => setLessons([]))
            .finally(() => {
                loading.current = false;
            });
    };

    const go = (lesson: LessonOption) => {
        setOpen(false);
        router.visit(lessonPage(lesson.id).url);
    };

    const onKeyDown = (e: KeyboardEvent<HTMLInputElement>) => {
        if (!expanded) return;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            setActive((a) => (a + 1) % shown.length);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setActive((a) => (a <= 0 ? shown.length - 1 : a - 1));
        } else if (e.key === 'Enter' && active >= 0 && shown[active]) {
            e.preventDefault();
            go(shown[active]);
        } else if (e.key === 'Escape') {
            setOpen(false);
        }
    };

    return (
        <form
            action={learn().url}
            method="get"
            role="search"
            className="hidden max-w-md flex-1 sm:block"
        >
            <label htmlFor="top-search" className="sr-only">
                {t('nav.search')}
            </label>
            <div className="relative">
                <Search
                    aria-hidden
                    className="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    id="top-search"
                    name="q"
                    type="search"
                    maxLength={300}
                    autoComplete="off"
                    role="combobox"
                    aria-expanded={expanded}
                    aria-controls={`${id}-list`}
                    aria-autocomplete="list"
                    aria-activedescendant={
                        expanded && active >= 0
                            ? `${id}-option-${active}`
                            : undefined
                    }
                    placeholder={t('nav.search')}
                    className="pl-10"
                    value={query}
                    onFocus={load}
                    onChange={(e) => {
                        setQuery(e.target.value);
                        setActive(-1);
                        setOpen(true);
                    }}
                    onKeyDown={onKeyDown}
                    onBlur={() => setOpen(false)}
                />
                <ul
                    id={`${id}-list`}
                    role="listbox"
                    aria-label={t('nav.lessonSuggestions')}
                    className={cn(
                        'absolute top-full right-0 left-0 z-50 mt-1 overflow-hidden rounded-reos-md border border-border bg-popover shadow-md',
                        expanded ? 'block' : 'hidden',
                    )}
                >
                    {shown.map((lesson, i) => (
                        <li
                            key={lesson.id}
                            id={`${id}-option-${i}`}
                            role="option"
                            aria-selected={i === active}
                            className={cn(
                                'flex min-h-12 cursor-pointer flex-col justify-center px-3 py-2',
                                i === active ? 'bg-accent' : 'hover:bg-muted',
                            )}
                            // Before blur, so the choice isn't lost.
                            onMouseDown={(e) => {
                                e.preventDefault();
                                go(lesson);
                            }}
                        >
                            <span className="font-medium">{lesson.title}</span>
                            <span className="text-sm text-muted-foreground">
                                {lesson.course}
                            </span>
                        </li>
                    ))}
                </ul>
            </div>
        </form>
    );
}
