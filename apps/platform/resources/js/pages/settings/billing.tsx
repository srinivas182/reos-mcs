import { Form, Head, router, usePage } from '@inertiajs/react';
import { CreditCard, ExternalLink, Receipt } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { EmptyState } from '@/components/empty-state';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { PlanCard } from '@/components/plan-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { PriceView } from '@/lib/billing';
import { featureLabel, money } from '@/lib/billing';
import { codes, portal } from '@/routes/billing';

type Plan = PriceView & {
    charge: number;
    sponsor: string | null;
    ai_help: string | null;
    current?: boolean;
    covered?: boolean;
};

/**
 * Plan and billing (B5.1; web journey screen 29 and each role's equivalent):
 * plans for the person's role and state, what they have now, their
 * subscriptions (cards and cancelling at the gateway's portal) and every
 * receipt. Buying always happens here on the web, never in the app.
 */
export default function Billing({
    state,
    plans,
    access,
    subscriptions,
    orders,
    credits,
}: {
    /** AI credits (B5.3): this month's (expire at month end) and top-ups (never expire). */
    credits: {
        monthly: number;
        topup: number;
        allowance: number;
        used: number;
        sponsored: boolean;
    };
    state: string;
    plans: Plan[];
    access: {
        feature: string;
        source: 'order' | 'subscription' | 'sponsor' | 'admin';
        state: string | null;
        ends_at: string | null;
    }[];
    subscriptions: {
        id: number;
        product: string;
        status: 'active' | 'past_due' | 'canceled';
        current_period_end: string | null;
        grace_ends_at: string | null;
    }[];
    orders: {
        uuid: string;
        product: string;
        status: 'paid' | 'refunded';
        total: number | null;
        paid_at: string | null;
        receipt_url: string | null;
    }[];
}) {
    const { t, i18n } = useTranslation();
    // A code checked on realpod.app/packages comes here filled in (A8.3b).
    const prefill =
        new URLSearchParams(usePage().url.split('?')[1] ?? '').get('code') ??
        undefined;
    const date = (iso: string) =>
        new Date(iso).toLocaleDateString(i18n.language, {
            dateStyle: 'medium',
        });

    return (
        <>
            <Head title={t('billing.index.title')} />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('billing.index.access')}
                    description={t('billing.index.description')}
                />
                {access.length === 0 ? (
                    <p className="text-body text-muted-foreground">
                        {t('billing.index.noAccess')}
                    </p>
                ) : (
                    <ul className="divide-y divide-border rounded-reos-lg border border-border bg-card">
                        {access.map((row, i) => (
                            <li
                                key={`${row.feature}-${i}`}
                                className="flex flex-wrap justify-between gap-2 px-4 py-3"
                            >
                                <span className="font-medium">
                                    {featureLabel(t, row.feature)}
                                </span>
                                <span className="text-sm text-muted-foreground">
                                    {[
                                        t(
                                            `billing.index.sources.${row.source}`,
                                        ),
                                        row.ends_at
                                            ? t('billing.index.until', {
                                                  date: date(row.ends_at),
                                              })
                                            : t('billing.index.forever'),
                                    ].join(' · ')}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </div>

            <section
                aria-labelledby="ai-credits"
                className="space-y-3 rounded-reos-lg border border-border bg-card p-4"
            >
                <h2 id="ai-credits" className="font-semibold">
                    {t('billing.credits.title')}
                </h2>
                {credits.sponsored ? (
                    <p className="text-body text-muted-foreground">
                        {t('billing.credits.sponsored')}
                    </p>
                ) : (
                    <dl className="grid gap-3 sm:grid-cols-2">
                        <div>
                            <dt className="text-muted-foreground">
                                {t('billing.credits.monthly')}
                            </dt>
                            <dd className="text-title font-semibold tabular-nums">
                                {t('billing.credits.ofAllowance', {
                                    left: credits.monthly,
                                    allowance: credits.allowance,
                                })}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">
                                {t('billing.credits.topup')}
                            </dt>
                            <dd className="text-title font-semibold tabular-nums">
                                {credits.topup}
                            </dd>
                        </div>
                    </dl>
                )}
                <p className="text-sm text-muted-foreground">
                    {t('billing.credits.rules')}
                </p>
            </section>

            <Form
                {...codes.form()}
                options={{ preserveScroll: true }}
                resetOnSuccess
                className="flex flex-wrap items-end gap-3 rounded-reos-lg border border-border bg-card p-4"
            >
                {({ errors, processing }) => (
                    <>
                        <div className="grid min-w-56 flex-1 gap-2">
                            <Label htmlFor="sponsor-code">
                                {t('billing.codes.haveCode')}
                            </Label>
                            <Input
                                id="sponsor-code"
                                name="code"
                                autoComplete="off"
                                maxLength={40}
                                defaultValue={prefill}
                                className="font-mono uppercase"
                            />
                            <InputError message={errors.code} />
                        </div>
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={processing}
                        >
                            {t('billing.codes.use')}
                        </Button>
                    </>
                )}
            </Form>

            <div className="space-y-4">
                <Heading
                    variant="small"
                    title={t('billing.index.plansTitle', { state })}
                />
                {plans.length === 0 ? (
                    <EmptyState
                        icon={CreditCard}
                        title={t('billing.index.noPlansTitle')}
                        description={t('billing.index.noPlans')}
                    />
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2">
                        {plans.map((plan) => (
                            <PlanCard
                                key={plan.id}
                                price={plan}
                                charge={plan.charge}
                                sponsor={plan.sponsor}
                                aiHelp={plan.ai_help}
                                current={plan.current}
                                covered={plan.covered}
                            />
                        ))}
                    </div>
                )}
            </div>

            {subscriptions.length > 0 ? (
                <div className="space-y-4">
                    <Heading
                        variant="small"
                        title={t('billing.index.subscriptions')}
                    />
                    <ul className="divide-y divide-border rounded-reos-lg border border-border bg-card">
                        {subscriptions.map((s) => (
                            <li key={s.id} className="space-y-1 px-4 py-3">
                                <p className="font-medium">
                                    {s.product} ·{' '}
                                    {t(`billing.index.statuses.${s.status}`)}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {s.status === 'past_due' && s.grace_ends_at
                                        ? t('billing.index.grace', {
                                              date: date(s.grace_ends_at),
                                          })
                                        : s.status === 'active' &&
                                            s.current_period_end
                                          ? t('billing.index.renews', {
                                                date: date(
                                                    s.current_period_end,
                                                ),
                                            })
                                          : null}
                                </p>
                            </li>
                        ))}
                    </ul>
                    <Button
                        variant="outline"
                        onClick={() => router.post(portal().url)}
                    >
                        <CreditCard aria-hidden />
                        {t('billing.index.manage')}
                    </Button>
                </div>
            ) : null}

            <div className="space-y-4">
                <Heading variant="small" title={t('billing.index.orders')} />
                {orders.length === 0 ? (
                    <EmptyState
                        icon={Receipt}
                        title={t('billing.index.noOrders')}
                        description={t('billing.index.noOrdersBody')}
                    />
                ) : (
                    <ul className="divide-y divide-border rounded-reos-lg border border-border bg-card">
                        {orders.map((o) => (
                            <li
                                key={o.uuid}
                                className="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                            >
                                <span>
                                    <span className="font-medium">
                                        {o.product}
                                    </span>
                                    <span className="block text-sm text-muted-foreground">
                                        {[
                                            o.paid_at ? date(o.paid_at) : null,
                                            o.total !== null
                                                ? money(o.total, i18n.language)
                                                : null,
                                            t(
                                                `billing.index.orderStatus.${o.status}`,
                                            ),
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                </span>
                                {o.receipt_url ? (
                                    <Button variant="outline" asChild>
                                        <a
                                            href={o.receipt_url}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <ExternalLink aria-hidden />
                                            {t('billing.index.receipt')}
                                        </a>
                                    </Button>
                                ) : null}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}
