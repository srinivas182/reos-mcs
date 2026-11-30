import { useTranslation } from 'react-i18next';
import { Button } from '@/components/ui/button';
import { money } from '@/lib/billing';
import type { AssociationEventRow } from './types';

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

    if (event.mine === 'going') {
        return (
            <div className="flex flex-wrap items-center gap-3">
                <span className="inline-flex min-h-12 items-center font-medium">
                    {t('associations.mine.registered')}
                </span>
                {event.join_url ? (
                    <Button asChild>
                        <a
                            href={event.join_url}
                            rel="noreferrer"
                            target="_blank"
                        >
                            {t('associations.mine.join')}
                        </a>
                    </Button>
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
