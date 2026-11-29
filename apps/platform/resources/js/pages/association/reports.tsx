import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { ReportsView } from '@/components/associations/activities';
import type { AssociationReports } from '@/components/associations/types';
import { PageHeader } from '@/components/page-header';

/** Reports (A18.1b, association journey). */
export default function AssociationReportsPage({
    reports,
}: {
    reports: AssociationReports;
}) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('associations.reports.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('associations.reports.title')}
                    description={t('associations.reports.purpose')}
                />
                <ReportsView reports={reports} />
            </div>
        </>
    );
}
