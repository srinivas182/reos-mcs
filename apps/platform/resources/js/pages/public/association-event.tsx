import { Head, Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { EventDetails } from '@/components/associations/event-page';
import type { AssociationEventRow } from '@/components/associations/types';
import { Button } from '@/components/ui/button';
import { login } from '@/routes';

/** An association event's shared link, signed out (C21.7): the event and its prices, and sign in to register. */
export default function PublicAssociationEvent({
    association,
    event,
}: {
    association: string;
    member: boolean;
    event: AssociationEventRow;
}) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={event.title} />
            <div className="mx-auto max-w-2xl space-y-4 px-4 py-10">
                <h1 className="text-3xl font-semibold">{event.title}</h1>
                <EventDetails
                    association={association}
                    member={false}
                    event={event}
                    url={null}
                    onChanged={() => undefined}
                    signIn={
                        <Button asChild>
                            <Link href={login()}>
                                {t('associations.events.page.signIn')}
                            </Link>
                        </Button>
                    }
                />
            </div>
        </>
    );
}
