import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '@/components/page-header';
import { InsightsView } from '@/components/teaching/insights';
import type { Insights, NudgeValues } from '@/components/teaching/types';
import { nudge } from '@/routes/teaching';

/** Insights (A18.3, instructor journey: Insights): most-missed topics and nudges. */
export default function TeachingInsightsPage({
    insights,
}: {
    insights: Insights;
}) {
    const { t } = useTranslation();
    const [errors, setErrors] = useState<
        Partial<Record<keyof NudgeValues, string>>
    >({});

    return (
        <>
            <Head title={t('teaching.insights.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('teaching.insights.title')}
                    description={t('teaching.insights.purpose')}
                />
                <InsightsView
                    insights={insights}
                    errors={errors}
                    onNudge={(values, done) =>
                        router.post(nudge().url, values, {
                            preserveScroll: true,
                            onSuccess: () => {
                                setErrors({});
                                done();
                            },
                            onError: (e) => setErrors(e),
                        })
                    }
                />
            </div>
        </>
    );
}
