import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '@/components/page-header';
import {
    SchoolSettingsForm,
    type SchoolSettingsValues,
} from '@/components/school/settings-form';
import { update } from '@/routes/school/settings';

/** School settings (A18.2, school admin journey: Settings). */
export default function SchoolSettingsPage({
    settings,
    school,
}: {
    settings: SchoolSettingsValues;
    school: string;
}) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('schoolSettings.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('schoolSettings.title')}
                    description={`${school} · ${t('schoolSettings.purpose')}`}
                />
                <SchoolSettingsForm settings={settings} url={update().url} />
            </div>
        </>
    );
}
