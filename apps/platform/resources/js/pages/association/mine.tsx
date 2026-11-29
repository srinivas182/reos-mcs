import { Head, router } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { MyAssociationPanel } from '@/components/associations/activities';
import type { MyAssociation } from '@/components/associations/types';
import { PageHeader } from '@/components/page-header';
import { enrol, register } from '@/routes/my-association';

/** My association (A18.1b): events to register for and programs to join. */
export default function MyAssociationPage({
    associations,
}: {
    associations: MyAssociation[];
}) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('associations.mine.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={
                        associations[0]?.name ?? t('associations.mine.title')
                    }
                    description={t('associations.mine.purpose')}
                />
                <MyAssociationPanel
                    associations={associations}
                    routes={{
                        register: (id) => register(id).url,
                        enrol: (id) => enrol(id).url,
                    }}
                    onChanged={() => router.reload({ only: ['associations'] })}
                />
            </div>
        </>
    );
}
