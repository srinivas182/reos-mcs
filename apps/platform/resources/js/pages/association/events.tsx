import { Head, router } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { EventsPanel } from '@/components/associations/activities';
import type { AssociationEventRow } from '@/components/associations/types';
import { PageHeader } from '@/components/page-header';
import {
    attendance,
    destroy,
    roster,
    store,
} from '@/routes/association/events';

/** Events (A18.1b, association journey): CE events put the completion in each attendee's CE wallet. */
export default function AssociationEvents({
    events,
}: {
    events: AssociationEventRow[];
}) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('associations.events.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('associations.events.title')}
                    description={t('associations.events.purpose')}
                />
                <EventsPanel
                    events={events}
                    routes={{
                        store: store().url,
                        destroy: (id) => destroy(id).url,
                        roster: (id) => roster(id).url,
                        attendance: (id) => attendance(id).url,
                    }}
                    onChanged={() => router.reload({ only: ['events'] })}
                />
            </div>
        </>
    );
}
