import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '@/components/page-header';
import { FixList } from '@/components/problems/fix-list';
import type {
    FixListSummary,
    ProblemRow,
    Triage,
} from '@/components/problems/types';
import { index, screenshot, triage } from '@/routes/beta';

/** Beta fix list (B19.4, back office): every problem report, triaged daily. */
export default function BetaFixListPage({
    day,
    status,
    reports,
    summary,
    assignees,
}: {
    day: string | null;
    status: string | null;
    reports: ProblemRow[];
    summary: FixListSummary;
    assignees: { id: number; name: string | null }[];
}) {
    const { t } = useTranslation();
    const [errors, setErrors] = useState<Partial<Record<keyof Triage, string>>>(
        {},
    );

    return (
        <>
            <Head title={t('problems.board.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('problems.board.title')}
                    description={t('problems.board.purpose')}
                />
                <FixList
                    summary={summary}
                    reports={reports}
                    filter={{ day, status }}
                    assignees={assignees}
                    screenshotUrl={(row) => screenshot(row.id).url}
                    onFilter={(f) =>
                        router.get(
                            index({
                                query: {
                                    ...(f.day ? { day: f.day } : {}),
                                    ...(f.status ? { status: f.status } : {}),
                                },
                            }).url,
                            {},
                            { preserveScroll: true },
                        )
                    }
                    onTriage={(row, data, done) =>
                        router.patch(triage(row.id).url, data, {
                            preserveScroll: true,
                            onSuccess: () => {
                                setErrors({});
                                done();
                            },
                            onError: (e) => setErrors(e),
                        })
                    }
                    errors={errors}
                />
            </div>
        </>
    );
}
