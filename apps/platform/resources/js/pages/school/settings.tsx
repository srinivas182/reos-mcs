import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '@/components/page-header';
import {
    type InstructorShare,
    InstructorShares,
} from '@/components/school/instructor-shares';
import {
    SchoolSettingsForm,
    type SchoolSettingsValues,
} from '@/components/school/settings-form';
import { update } from '@/routes/school/settings';
import { share } from '@/routes/school/settings/instructors';

/** School settings (A18.2, school admin journey: Settings), with a share per instructor (C21.7). */
export default function SchoolSettingsPage({
    settings,
    school,
    instructors,
}: {
    settings: SchoolSettingsValues;
    school: string;
    instructors: InstructorShare[];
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
                <InstructorShares
                    instructors={instructors}
                    fallback={settings.instructor_share}
                    url={(id) => share(id).url}
                />
            </div>
        </>
    );
}
