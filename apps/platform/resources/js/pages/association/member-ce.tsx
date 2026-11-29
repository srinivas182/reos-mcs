import { Head, router } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { MemberCePanel } from '@/components/associations/member-ce';
import type { MemberCe } from '@/components/associations/types';
import { PageHeader } from '@/components/page-header';
import { index, nudge } from '@/routes/association/member-ce';

/** Member CE (A18.1a, association journey): members' CE against their Texas licence, with nudges. */
export default function AssociationMemberCe({
    ce,
    filter,
}: {
    ce: MemberCe;
    filter: string | null;
}) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('associations.ce.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('associations.ce.title')}
                    description={t('associations.ce.purpose')}
                />
                <MemberCePanel
                    ce={ce}
                    filter={filter}
                    nudgeUrl={nudge().url}
                    onFilter={(state) =>
                        router.get(
                            index().url,
                            state === null ? {} : { ce: state },
                            { preserveState: true },
                        )
                    }
                    onChanged={() => router.reload({ only: ['ce'] })}
                />
            </div>
        </>
    );
}
