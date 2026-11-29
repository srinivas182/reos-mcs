import { Head, router } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { ProgramsPanel } from '@/components/associations/activities';
import type { ProgramRow, Sponsorships } from '@/components/associations/types';
import { PageHeader } from '@/components/page-header';
import {
    completion,
    enrolments,
    status,
    store,
} from '@/routes/association/programs';

/** Programs and sponsorships (A18.1b, association journey). */
export default function AssociationPrograms({
    programs,
    sponsorships,
}: {
    programs: ProgramRow[];
    sponsorships: Sponsorships;
}) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('associations.programs.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('associations.programs.title')}
                    description={t('associations.programs.purpose')}
                />
                <ProgramsPanel
                    programs={programs}
                    sponsorships={sponsorships}
                    routes={{
                        store: store().url,
                        status: (id) => status(id).url,
                        enrolments: (id) => enrolments(id).url,
                        completion: (id) => completion(id).url,
                    }}
                    onChanged={() => router.reload({ only: ['programs'] })}
                />
            </div>
        </>
    );
}
