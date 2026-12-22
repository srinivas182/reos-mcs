import { CalendarDays } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { deleteJson, postJson } from '@/lib/content';
import { useCeNote, useWhen } from './activities';
import { EventSignUp, usePriceLine } from './event-sign-up';
import type { AssociationEventRow } from './types';

/**
 * An association event's page (C21.7): what, when, where, the CE it counts
 * for and the prices, then the person's own Register (or Sign in, from the
 * public page).
 */
export function EventDetails({
    association,
    member,
    event,
    url,
    onChanged,
    signIn,
}: {
    association: string;
    member: boolean;
    event: AssociationEventRow;
    /** Where registering goes; null on the public page. */
    url: string | null;
    onChanged: () => void;
    /** The sign-in button, on the public page. */
    signIn?: React.ReactNode;
}) {
    const { t } = useTranslation();
    const when = useWhen();
    const ce = useCeNote();
    const priceLine = usePriceLine();
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const work = async <T,>(job: () => Promise<T>): Promise<T | null> => {
        setBusy(true);
        setError(null);
        try {
            return await job();
        } catch (e) {
            setError(e instanceof Error ? e.message : String(e));

            return null;
        } finally {
            setBusy(false);
        }
    };

    return (
        <article
            className="space-y-4 rounded-reos-lg border border-border bg-card p-5"
            aria-labelledby="event-title"
        >
            <div className="space-y-1">
                <h2
                    id="event-title"
                    className="flex items-center gap-2 text-title font-semibold"
                >
                    <CalendarDays aria-hidden className="size-5" />
                    {event.title}
                </h2>
                <p className="text-body text-muted-foreground">
                    {t('associations.events.page.by', { association })}
                </p>
            </div>
            {event.about ? <p className="text-body">{event.about}</p> : null}
            <p className="text-body">
                {t(`associations.events.formats.${event.format}`, {
                    defaultValue: event.format,
                })}
                {' · '}
                {when(event.starts_at, event.minutes)}
                {event.place ? (
                    <>
                        {' · '}
                        <a
                            href={`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(event.place)}`}
                            target="_blank"
                            rel="noreferrer"
                            className="text-primary underline underline-offset-4"
                            aria-label={t('associations.events.mapFor', {
                                place: event.place,
                            })}
                        >
                            {event.place}
                        </a>
                    </>
                ) : null}
            </p>
            <p className="text-body font-medium">{ce(event)}</p>
            {priceLine(event) ? (
                <p className="text-body">{priceLine(event)}</p>
            ) : null}
            {member ? (
                <p className="text-body text-muted-foreground">
                    {t('associations.events.page.memberNote')}
                </p>
            ) : null}
            {url === null ? (
                signIn
            ) : (
                <EventSignUp
                    event={event}
                    busy={busy}
                    onRegister={async () => {
                        const r = await work(() =>
                            postJson<{
                                status: string;
                                checkout_url: string | null;
                            }>(url),
                        );
                        if (r?.status === 'going') {
                            toast.success(t('associations.mine.registered'));
                            onChanged();
                        }

                        return r ?? { status: 'error', checkout_url: null };
                    }}
                    onCancel={() =>
                        void work(() => deleteJson(url)).then(() => {
                            toast.success(t('associations.mine.unregistered'));
                            onChanged();
                        })
                    }
                    onPay={(to) => window.location.assign(to)}
                />
            )}
            <InputError message={error ?? undefined} />
        </article>
    );
}
