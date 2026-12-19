import { Link } from '@inertiajs/react';

export type SummaryItem = {
    key: string;
    label: string;
    value: number;
    href: string;
};

/**
 * A short Today for roles without a full one (providers, guide 07; association
 * admins, guide 08): a few numbers, each a link to the page that acts on it
 * (S23.13, B297, B306).
 */
export function RoleSummary({
    id,
    title,
    items,
}: {
    id: string;
    title: string;
    items: SummaryItem[];
}) {
    return (
        <section
            aria-labelledby={id}
            className="space-y-3 rounded-reos-lg border border-border bg-card p-5"
        >
            <h2 id={id} className="text-lg font-semibold">
                {title}
            </h2>
            <ul className="grid gap-3 sm:grid-cols-3">
                {items.map((item) => (
                    <li key={item.key}>
                        <Link
                            href={item.href}
                            className="flex min-h-12 flex-col rounded-reos-md border border-border p-4 hover:bg-muted"
                        >
                            <span className="text-2xl font-semibold">
                                {item.value}
                            </span>
                            <span className="text-base text-muted-foreground">
                                {item.label}
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    );
}
