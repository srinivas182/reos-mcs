import { useTranslation } from 'react-i18next';
import { Button } from '@/components/ui/button';
import { money } from '@/lib/billing';
import { dateTime } from '@/lib/when';
import type { AssociationEventRow } from './types';

/** How long before the start Join online opens. */
export const JOIN_EARLY_MINUTES = 15;

type Registered = { status: string; checkout_url: string | null };

/** "Members $15 · Everyone else $25", or nothing for a free event (C21.7). */
export function usePriceLine() {
    const { t, i18n } = useTranslation();

    return (e: AssociationEventRow): string | null => {
        const { member, public: open } = e.price;

        if ((member ?? 0) === 0 && (open ?? 0) === 0) {
            return open === null ? null : t('associations.events.prices.free');
        }

        return [
            member === null || member === 0
                ? t('associations.events.prices.memberFree')
                : t('associations.events.prices.member', {
                      price: money(member, i18n.language),
                  }),
            open === null
                ? t('associations.events.prices.membersOnly')
                : t('associations.events.prices.public', {
                      price: money(open, i18n.language),
                  }),
        ].join(' · ');
    };
}

/**
 * Register for an association event (A18.1b), paid or free (C21.7): the
 * person's price, Register (to checkout for a paid seat), Finish paying
 * for a held seat, and Join and Cancel once registered.
 */
export function EventSignUp({
    event,
    busy,
    onRegister,
    onCancel,
    onPay,
}: {
    event: AssociationEventRow;
    busy: boolean;
    /** Registers; a paid seat comes back held with where to pay. */
    onRegister: () => Promise<Registered>;
    onCancel: () => void;
    /** Opens checkout (the page, or the browser on the phone). */
    onPay: (url: string) => void;
}) {
    const { t, i18n } = useTranslation();
    const full = event.capacity !== null && event.going >= event.capacity;
    const paid = (event.my_price ?? 0) > 0;
    const price = paid ? money(event.my_price ?? 0, i18n.language) : null;
    const opens =
        new Date(event.starts_at).getTime() - JOIN_EARLY_MINUTES * 60_000;
    const open = Date.now() >= opens;
    const opensAt = dateTime(new Date(opens).toISOString(), i18n.language);

    if (event.mine === 'going') {
        return (
            <div className="flex flex-wrap items-center gap-3">
                <span className="inline-flex min-h-12 items-center font-medium">
                    {t('associations.mine.registered')}
                </span>
                {/* Join opens shortly before the start, like sessions (S23.15, Usha bug 4). */}
                {event.join_url && open ? (
                    <Button asChild>
                        <a
                            href={event.join_url}
                            rel="noreferrer"
                            target="_blank"
                        >
                            {t('associations.mine.join')}
                        </a>
                    </Button>
                ) : event.join_url ? (
                    <>
                        <Button disabled>{t('associations.mine.join')}</Button>
                        <span className="text-sm text-muted-foreground">
                            {t('associations.mine.joinOpens', {
                                time: opensAt,
                            })}
                        </span>
                    </>
                ) : null}
                <Button variant="outline" disabled={busy} onClick={onCancel}>
                    {t('associations.mine.unregister')}
                </Button>
                {(event.price.member ?? 0) > 0 ||
                (event.price.public ?? 0) > 0 ? (
                    <p className="w-full text-sm text-muted-foreground">
                        {t('associations.events.prices.refundRule')}
                    </p>
                ) : null}
            </div>
        );
    }

    if (event.mine === 'held' && event.checkout_url) {
        const url = event.checkout_url;

        return (
            <div className="flex flex-wrap items-center gap-3">
                <Button disabled={busy} onClick={() => onPay(url)}>
                    {t('associations.events.prices.finishPaying', { price })}
                </Button>
                <Button variant="outline" disabled={busy} onClick={onCancel}>
                    {t('associations.events.prices.letGo')}
                </Button>
            </div>
        );
    }

    if (event.my_price === null) {
        return (
            <p className="text-body text-muted-foreground">
                {t('associations.events.prices.membersOnlyHint')}
            </p>
        );
    }

    return (
        <Button
            disabled={busy || full}
            onClick={() =>
                void onRegister().then((r) => {
                    if (r.status === 'held' && r.checkout_url) {
                        onPay(r.checkout_url);
                    }
                })
            }
        >
            {full
                ? t('associations.mine.full')
                : paid
                  ? t('associations.events.prices.registerFor', { price })
                  : t('associations.mine.register')}
        </Button>
    );
}
