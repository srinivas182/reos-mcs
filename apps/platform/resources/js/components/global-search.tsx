import { router, usePage } from '@inertiajs/react';
import {
    BookOpen,
    Building2,
    CornerDownLeft,
    FileText,
    Search,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useId, useMemo, useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { useTranslation } from 'react-i18next';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { getJson } from '@/lib/content';
import { roleNavigation } from '@/lib/navigation';
import { activeMembership } from '@/lib/roles';
import { cn, toUrl } from '@/lib/utils';
import { search as searchRoute } from '@/routes';
import { show as courseShow } from '@/routes/builder';
import { index as people } from '@/routes/people';
import { index as tenants } from '@/routes/tenants';

export type SearchHit = {
    key: string;
    group: 'pages' | 'courses' | 'lessons' | 'admin';
    icon: LucideIcon;
    title: string;
    meta?: string;
    href: string;
};

type Found = {
    courses: { id: number; title: string; lessons: number }[];
    lessons: { id: number; title: string; course_id: number; course: string }[];
};

/** Whether every word typed is in the text (any case). */
export function matchesAll(text: string, query: string): boolean {
    const words = query.toLowerCase().split(/\s+/).filter(Boolean);
    const haystack = text.toLowerCase();

    return words.length > 0 && words.every((w) => haystack.includes(w));
}

/**
 * The top bar's global search (S23.24): the person's own pages, the courses
 * and lessons they build, and for HQ the people and tenant lists. Opens
 * with the box or Ctrl K (⌘K); arrows move, Enter opens.
 */
export function GlobalSearch() {
    const { t } = useTranslation();
    const id = useId();
    const { props } = usePage();
    const { auth, messages, sessions } = props;
    const role = activeMembership(auth.roles)?.role ?? null;
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [found, setFound] = useState<Found | null>(null);
    const [active, setActive] = useState(0);
    const latest = useRef('');

    useEffect(() => {
        const onKey = (e: globalThis.KeyboardEvent) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                setOpen(true);
            }
        };
        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, []);

    // Courses and lessons come from the server, a moment after typing stops.
    useEffect(() => {
        const q = query.trim();
        latest.current = q;
        if (q.length < 2) {
            setFound(null);

            return;
        }
        const timer = window.setTimeout(() => {
            getJson<{ data: Found }>(searchRoute({ query: { q } }).url)
                .then(({ data }) => {
                    if (latest.current === q) setFound(data);
                })
                .catch(() => setFound(null));
        }, 200);

        return () => window.clearTimeout(timer);
    }, [query]);

    const pages = useMemo(
        () =>
            roleNavigation(role, {
                messages: messages !== null,
                sessions: sessions !== null,
            }).map((entry) => ({
                title: t(`nav.${entry.label}`),
                href: toUrl(entry.href),
                icon: entry.icon,
                group: entry.group ? t(`nav.groups.${entry.group}`) : undefined,
            })),
        [role, messages, sessions, t],
    );

    const q = query.trim();
    const hits: SearchHit[] = [
        ...pages
            .filter((p) =>
                q === '' ? true : matchesAll(`${p.title} ${p.group ?? ''}`, q),
            )
            .slice(0, q === '' ? 8 : 6)
            .map((p) => ({
                key: `page-${p.href}`,
                group: 'pages' as const,
                icon: p.icon,
                title: p.title,
                meta: p.group,
                href: p.href,
            })),
        ...(found?.courses ?? []).map((c) => ({
            key: `course-${c.id}`,
            group: 'courses' as const,
            icon: BookOpen,
            title: c.title,
            meta: t('search.lessonCount', { count: c.lessons }),
            href: courseShow(c.id).url,
        })),
        ...(found?.lessons ?? []).map((l) => ({
            key: `lesson-${l.id}`,
            group: 'lessons' as const,
            icon: FileText,
            title: l.title,
            meta: l.course,
            href: courseShow(l.course_id, {
                query: { tab: 'curriculum', lesson: l.id },
            }).url,
        })),
        ...(role === 'super_admin' && q.length >= 2
            ? [
                  {
                      key: 'admin-people',
                      group: 'admin' as const,
                      icon: Users,
                      title: t('search.findPeople', { query: q }),
                      href: people({ query: { search: q } }).url,
                  },
                  {
                      key: 'admin-tenants',
                      group: 'admin' as const,
                      icon: Building2,
                      title: t('search.findTenants', { query: q }),
                      href: tenants({ query: { search: q } }).url,
                  },
              ]
            : []),
    ];
    const current = Math.min(active, Math.max(hits.length - 1, 0));

    const go = (hit: SearchHit | undefined) => {
        if (!hit) return;
        setOpen(false);
        setQuery('');
        router.visit(hit.href);
    };

    const onKeyDown = (e: KeyboardEvent<HTMLInputElement>) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            setActive((current + 1) % Math.max(hits.length, 1));
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setActive((current - 1 + hits.length) % Math.max(hits.length, 1));
        } else if (e.key === 'Enter') {
            e.preventDefault();
            go(hits[current]);
        }
    };

    const groups = (['pages', 'courses', 'lessons', 'admin'] as const)
        .map((group) => ({
            group,
            items: hits.filter((h) => h.group === group),
        }))
        .filter((g) => g.items.length > 0);

    return (
        <>
            <button
                type="button"
                onClick={() => setOpen(true)}
                className="flex min-h-12 w-full max-w-md items-center gap-3 rounded-reos-md border border-input bg-background px-4 text-left text-muted-foreground hover:border-primary focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
            >
                <Search aria-hidden className="size-5 shrink-0" />
                <span className="min-w-0 flex-1 truncate">
                    {t('search.placeholder')}
                </span>
                <kbd className="hidden rounded-reos-sm border border-border bg-reos-surface-muted px-2 py-0.5 text-sm font-medium text-muted-foreground md:inline">
                    {t('search.shortcut')}
                </kbd>
            </button>

            <Dialog
                open={open}
                onOpenChange={(next) => {
                    setOpen(next);
                    if (!next) setQuery('');
                }}
            >
                <DialogContent className="top-[12%] translate-y-0 gap-0 overflow-hidden p-0 sm:max-w-2xl">
                    <DialogTitle className="sr-only">
                        {t('search.title')}
                    </DialogTitle>
                    <DialogDescription className="sr-only">
                        {t('search.help')}
                    </DialogDescription>
                    <div className="flex items-center gap-3 border-b border-border px-4">
                        <Search
                            aria-hidden
                            className="size-5 shrink-0 text-muted-foreground"
                        />
                        <input
                            autoFocus
                            role="combobox"
                            aria-expanded={hits.length > 0}
                            aria-controls={`${id}-list`}
                            aria-activedescendant={
                                hits[current]
                                    ? `${id}-${hits[current].key}`
                                    : undefined
                            }
                            aria-label={t('search.title')}
                            value={query}
                            onChange={(e) => {
                                setQuery(e.target.value);
                                setActive(0);
                            }}
                            onKeyDown={onKeyDown}
                            placeholder={t('search.placeholder')}
                            className="min-h-14 w-full bg-transparent text-base outline-none placeholder:text-muted-foreground"
                        />
                    </div>
                    <div
                        id={`${id}-list`}
                        role="listbox"
                        aria-label={t('search.results')}
                        className="max-h-[60vh] overflow-y-auto p-2"
                    >
                        {groups.length === 0 ? (
                            <p className="px-3 py-8 text-center text-muted-foreground">
                                {t('search.nothing', { query: q })}
                            </p>
                        ) : (
                            groups.map(({ group, items }) => (
                                <div
                                    key={group}
                                    role="group"
                                    aria-label={t(`search.groups.${group}`)}
                                    className="py-1"
                                >
                                    <p
                                        aria-hidden
                                        className="px-3 py-2 text-sm font-semibold text-muted-foreground"
                                    >
                                        {t(`search.groups.${group}`)}
                                    </p>
                                    {items.map((hit) => {
                                        const selected =
                                            hits[current]?.key === hit.key;
                                        const Icon = hit.icon;

                                        return (
                                            <div
                                                key={hit.key}
                                                id={`${id}-${hit.key}`}
                                                role="option"
                                                aria-selected={selected}
                                                onMouseEnter={() =>
                                                    setActive(hits.indexOf(hit))
                                                }
                                                onClick={() => go(hit)}
                                                className={cn(
                                                    'flex min-h-12 cursor-pointer items-center gap-3 rounded-reos-md px-3 py-2',
                                                    selected
                                                        ? 'bg-reos-action-tint text-foreground'
                                                        : 'text-foreground',
                                                )}
                                            >
                                                <Icon
                                                    aria-hidden
                                                    className="size-5 shrink-0 text-primary"
                                                />
                                                <span className="min-w-0 flex-1">
                                                    <span className="block truncate font-medium">
                                                        {hit.title}
                                                    </span>
                                                    {hit.meta ? (
                                                        <span className="block truncate text-sm text-muted-foreground">
                                                            {hit.meta}
                                                        </span>
                                                    ) : null}
                                                </span>
                                                {selected ? (
                                                    <CornerDownLeft
                                                        aria-hidden
                                                        className="size-4 shrink-0 text-muted-foreground"
                                                    />
                                                ) : null}
                                            </div>
                                        );
                                    })}
                                </div>
                            ))
                        )}
                    </div>
                </DialogContent>
            </Dialog>
        </>
    );
}
