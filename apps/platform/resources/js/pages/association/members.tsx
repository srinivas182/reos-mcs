import { Head, router } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { MembersPanel, visitMembers } from '@/components/associations/members';
import type { MembersBoard } from '@/components/associations/types';
import { PageHeader } from '@/components/page-header';
import { importMethod, index, sync } from '@/routes/association/members';
import { preview } from '@/routes/association/members/import';

/** Members (A18.1a, association journey): synced from the membership system; members sign in with the association's login. */
export default function AssociationMembers({
    board,
    filters,
}: {
    board: MembersBoard;
    filters: { q: string | null; status: string | null };
}) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('associations.members.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('associations.members.title')}
                    description={t('associations.members.purpose')}
                />
                <MembersPanel
                    board={board}
                    filters={filters}
                    routes={{
                        sync: sync().url,
                        import: importMethod().url,
                        preview: preview().url,
                    }}
                    onChanged={() => router.reload({ only: ['board'] })}
                    onFilter={(f) => visitMembers(index().url, f)}
                />
            </div>
        </>
    );
}
