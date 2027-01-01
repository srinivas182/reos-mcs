import { Link, usePage } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import {
    Sidebar,
    SidebarContent,
    SidebarGroup,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import {
    roleNavigation,
    type BuiltNavItem,
    OPEN_GROUPS,
    type NavGroup,
} from '@/lib/navigation';
import { activeMembership } from '@/lib/roles';
import { cn, toUrl } from '@/lib/utils';
import { dashboard } from '@/routes';

/**
 * The web journey's sidebar (page 4): REOS mark, the organisation you're
 * working in, then the menu for your role. Dark navy in every theme.
 */
export function AppSidebar() {
    const { t } = useTranslation();
    const { props, url } = usePage();
    const { auth, messages, sessions } = props;
    const { setOpenMobile } = useSidebar();

    // On a phone the menu is a sheet over the page: close it once a link is
    // followed, so the new page shows (S23.11, Usha 16).
    useEffect(() => {
        setOpenMobile(false);
    }, [url, setOpenMobile]);
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const current = activeMembership(auth.roles);
    const items = roleNavigation(current?.role ?? null, {
        messages: messages !== null,
        sessions: sessions !== null,
    });
    const organisation = current?.organisation;
    // People on their own (REOS's own organisation, not super admins) have no brand to show.
    const showOrganisation =
        organisation !== undefined &&
        (organisation.type !== 'platform' || current?.role === 'super_admin');

    // Long menus (super admin) come in labelled groups; the group holding the
    // current page is open, and each group remembers being opened or closed.
    const groups: { group: NavGroup | null; entries: BuiltNavItem[] }[] = [];
    for (const entry of items) {
        const group = entry.group ?? null;
        const last = groups[groups.length - 1];
        if (last && last.group === group) {
            last.entries.push(entry);
        } else {
            groups.push({ group, entries: [entry] });
        }
    }
    const currentGroup = items.find((entry) =>
        isCurrentOrParentUrl(entry.section ?? entry.href),
    )?.group;
    // Groups start closed except the one holding the current page, which
    // always shows; a group someone opens stays open.
    const [openedGroups, setOpenedGroups] = useState<Set<NavGroup>>(
        () => new Set(readOpenedGroups()),
    );
    const openGroups = new Set<NavGroup>(
        groups
            .map((g) => g.group)
            .filter(
                (group): group is NavGroup =>
                    group !== null &&
                    (group === currentGroup || openedGroups.has(group)),
            ),
    );
    const toggleGroup = (group: NavGroup) => {
        const next = new Set(openedGroups);
        if (openGroups.has(group)) {
            next.delete(group);
        } else {
            next.add(group);
        }
        setOpenedGroups(next);
        saveOpenedGroups([...next]);
    };

    // Only the closest match is highlighted: Weekly progress, not also
    // Practice and exams above it (S23.8, B126).
    const matchLength = (entry: BuiltNavItem) =>
        isCurrentOrParentUrl(entry.section ?? entry.href)
            ? toUrl(entry.section ?? entry.href).length
            : -1;
    const best = items.reduce<BuiltNavItem | null>(
        (found, entry) =>
            matchLength(entry) > (found ? matchLength(found) : -1)
                ? entry
                : found,
        null,
    );

    const renderEntry = (entry: BuiltNavItem) => {
        const active = best !== null && entry.label === best.label;

        return (
            <SidebarMenuItem key={entry.label}>
                <SidebarMenuButton
                    asChild
                    isActive={active}
                    className={cn(
                        'h-12 gap-3 rounded-reos-md px-3 text-base text-sidebar-foreground [&>svg]:size-5',
                        'data-[active=true]:bg-sidebar-primary data-[active=true]:text-sidebar-primary-foreground',
                    )}
                >
                    <Link
                        href={entry.href}
                        prefetch
                        aria-current={active ? 'page' : undefined}
                    >
                        <entry.icon aria-hidden />
                        <span className="flex-1">
                            {t(`nav.${entry.label}`)}
                        </span>
                        {entry.label === 'messages' &&
                        messages !== null &&
                        messages.unread > 0 ? (
                            <span
                                className="rounded-full bg-reos-tone-danger-fg px-2 text-sm font-semibold text-background"
                                aria-label={t('messages.unreadCount', {
                                    count: messages.unread,
                                })}
                            >
                                {messages.unread}
                            </span>
                        ) : null}
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        );
    };

    return (
        <Sidebar collapsible="offcanvas" variant="sidebar">
            <SidebarHeader className="gap-4 px-4 pt-5">
                <Link
                    href={dashboard()}
                    className="flex min-h-12 items-center gap-3 rounded-reos-md focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none"
                >
                    <span
                        aria-hidden
                        className="flex size-9 items-center justify-center rounded-reos-sm bg-sidebar-primary text-sm font-bold text-sidebar-primary-foreground"
                    >
                        RP
                    </span>
                    <span className="text-lg font-bold">
                        {t('common.appName')}
                    </span>
                </Link>

                {showOrganisation ? (
                    <div className="rounded-reos-md bg-sidebar-accent px-3 py-2.5">
                        <p className="text-sm text-reos-nav-muted">
                            {organisation.type === 'platform'
                                ? t('nav.platform')
                                : t('nav.organisation')}
                        </p>
                        <p className="truncate font-semibold">
                            {organisation.name}
                        </p>
                    </div>
                ) : null}
            </SidebarHeader>

            {/* A visible scrollbar: long menus (brokers) continue below the fold (S23.4, B056). */}
            <SidebarContent className="[scrollbar-color:var(--sidebar-foreground)_transparent]">
                <SidebarGroup className="px-3 pb-6">
                    <nav aria-label={t('nav.mainMenu')}>
                        {groups.map(({ group, entries }) =>
                            group === null ? (
                                <SidebarMenu key="all" className="gap-1">
                                    {entries.map(renderEntry)}
                                </SidebarMenu>
                            ) : OPEN_GROUPS.includes(group) ? (
                                <div key={group} className="mt-4">
                                    <p className="px-3 pb-1 text-sm font-semibold text-reos-nav-muted">
                                        {t(`nav.groups.${group}`)}
                                    </p>
                                    <SidebarMenu className="gap-1">
                                        {entries.map(renderEntry)}
                                    </SidebarMenu>
                                </div>
                            ) : (
                                <NavSection
                                    key={group}
                                    title={t(`nav.groups.${group}`)}
                                    open={openGroups.has(group)}
                                    onToggle={() => toggleGroup(group)}
                                >
                                    {entries.map(renderEntry)}
                                </NavSection>
                            ),
                        )}
                    </nav>
                </SidebarGroup>
            </SidebarContent>
        </Sidebar>
    );
}

const OPENED_GROUPS_KEY = 'reos.nav.openedGroups';

function readOpenedGroups(): NavGroup[] {
    try {
        const raw = window.localStorage.getItem(OPENED_GROUPS_KEY);
        const value: unknown = raw ? JSON.parse(raw) : [];

        return Array.isArray(value) ? (value as NavGroup[]) : [];
    } catch {
        return [];
    }
}

function saveOpenedGroups(groups: NavGroup[]): void {
    try {
        window.localStorage.setItem(OPENED_GROUPS_KEY, JSON.stringify(groups));
    } catch {
        // Private browsing or storage off: groups simply start as they are.
    }
}

/** A labelled group of the menu that opens and closes (super admin, S22). */
function NavSection({
    title,
    open,
    onToggle,
    children,
}: {
    title: string;
    open: boolean;
    onToggle: () => void;
    children: ReactNode;
}) {
    const id = `nav-group-${title.toLowerCase().replace(/[^a-z0-9]+/g, '-')}`;

    return (
        <div className="mt-2 first:mt-0">
            <button
                type="button"
                aria-expanded={open}
                aria-controls={id}
                onClick={onToggle}
                className="flex min-h-12 w-full items-center justify-between rounded-reos-md px-3 text-sm font-semibold text-reos-nav-muted hover:text-sidebar-foreground focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none"
            >
                {title}
                <ChevronDown
                    aria-hidden
                    className={cn(
                        'size-4 transition-transform motion-reduce:transition-none',
                        open && 'rotate-180',
                    )}
                />
            </button>
            {open ? (
                <SidebarMenu id={id} className="gap-1">
                    {children}
                </SidebarMenu>
            ) : null}
        </div>
    );
}
