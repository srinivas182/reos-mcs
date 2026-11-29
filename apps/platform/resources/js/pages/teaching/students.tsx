import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '@/components/page-header';
import { StudentsList } from '@/components/teaching/students';
import type { StudentRow } from '@/components/teaching/types';

/** Students (A18.3, instructor journey: Students). */
export default function TeachingStudentsPage({
    students,
}: {
    students: StudentRow[];
}) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('teaching.students.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('teaching.students.title')}
                    description={t('teaching.students.purpose')}
                />
                <StudentsList students={students} />
            </div>
        </>
    );
}
