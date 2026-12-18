import { Link } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Button } from '@/components/ui/button';
import type { PriceView } from '@/lib/billing';
import { money, priceLabel } from '@/lib/billing';
import { show as checkout } from '@/routes/checkout';

/**
 * A plan on Plan and billing (B5.1; web journey screen 29): its price in
 * the person's state, what it includes, any sponsor paying part, and
 * Choose plan, which opens checkout on realpod.app (screen 3).
 */
export function PlanCard({
    price,
    charge,
    sponsor,
    aiHelp,
    current = false,
    covered = false,
}: {
    price: PriceView;
    charge: number;
    sponsor: string | null;
    aiHelp: string | null;
    /** The plan they're on: says so instead of offering it (S23.6, B096). */
    current?: boolean;
    /** Everything in it is already theirs through another plan. */
    covered?: boolean;
}) {
    const { t, i18n } = useTranslation();

    return (
        <article className="flex flex-col gap-3 rounded-reos-lg border border-border bg-card p-5">
            <div className="space-y-1">
                <h3 className="font-semibold">{price.product}</h3>
                <p className="text-title font-semibold">
                    {priceLabel(t, price.interval, charge, i18n.language)}
                </p>
                {sponsor ? (
                    <p className="text-sm text-reos-tone-success-fg">
                        {t('billing.index.sponsorPays', { sponsor })} ·{' '}
                        <s>{money(price.amount, i18n.language)}</s>
                    </p>
                ) : null}
                {price.description ? (
                    <p className="text-body text-muted-foreground">
                        {price.description}
                    </p>
                ) : null}
            </div>
            <ul className="space-y-1.5">
                {price.includes.map((item) => (
                    <li key={item} className="flex gap-2 text-body">
                        <Check
                            aria-hidden
                            className="mt-0.5 size-5 shrink-0 text-reos-tone-success-fg"
                        />
                        {item}
                    </li>
                ))}
                {aiHelp ? (
                    <li className="flex gap-2 text-body">
                        <Check
                            aria-hidden
                            className="mt-0.5 size-5 shrink-0 text-reos-tone-success-fg"
                        />
                        {aiHelp}
                    </li>
                ) : null}
            </ul>
            {current ? (
                <p className="mt-auto flex min-h-12 items-center font-medium">
                    {t('billing.index.yourPlan')}
                </p>
            ) : covered ? (
                <p className="mt-auto flex min-h-12 items-center text-muted-foreground">
                    {t('billing.index.covered')}
                </p>
            ) : (
                <Button asChild className="mt-auto">
                    <Link href={checkout(price.id)}>
                        {t('billing.index.choose')}
                    </Link>
                </Button>
            )}
        </article>
    );
}
