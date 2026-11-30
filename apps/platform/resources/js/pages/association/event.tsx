import { Head, router } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { EventDetails } from '@/components/associations/event-page';
import type { AssociationEventRow } from '@/components/associations/types';
import { PageHeader } from '@/components/page-header';
import { register } from '@/routes/my-association';

/** An association event, signed in (C21.7): the person's price and Register, member or not. */
export default function AssociationEventPage({
    association,
    member,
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
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={event.title}
                    description={t('associations.events.page.purpose', {
                        association,
                    })}
                />
                <EventDetails
                    association={association}
                    member={member}
                    event={event}
                    url={register(event.id).url}
                    onChanged={() => router.reload({ only: ['event'] })}
                />
            </div>
        </>
    );
}
