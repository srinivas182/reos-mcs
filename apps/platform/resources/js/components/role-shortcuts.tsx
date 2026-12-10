import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import type { BuiltNavItem } from '@/lib/navigation';

type Props = {
    /** The role's menu, as in the sidebar. Dashboard and Messages are left out. */
    items: BuiltNavItem[];
};

const LEFT_OUT = new Set(['dashboard', 'messages']);

/**
 * "Your work" on the dashboard (S23.1): the role's own areas as large
 * tiles, for roles whose dashboard has no cards of its own yet. Replaces the
 * "on its way" note, so every dashboard leads somewhere.
 */
export function RoleShortcuts({ items }: Props) {
    const { t } = useTranslation();
    const shown = items.filter((entry) => !LEFT_OUT.has(entry.label));

    if (shown.length === 0) {
        return null;
    }

    return (
        <section aria-labelledby="role-shortcuts" className="space-y-3">
            <h2 id="role-shortcuts" className="text-lg font-semibold">
                {t('dashboard.shortcuts')}
            </h2>
            <ul className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                {shown.map((entry) => (
                    <li key={entry.label}>
                        <Link
                            href={entry.href}
                            className="flex min-h-16 items-center gap-3 rounded-reos-lg border border-border bg-card px-4 py-3 text-body font-medium text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <span className="flex size-10 shrink-0 items-center justify-center rounded-reos-md bg-reos-tone-info-bg text-reos-tone-info-fg">
                                <entry.icon aria-hidden className="size-5" />
                            </span>
                            <span className="flex-1">
                                {t(`nav.${entry.label}`)}
                            </span>
                            <ChevronRight
                                aria-hidden
                                className="size-5 text-muted-foreground"
                            />
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    );
}
