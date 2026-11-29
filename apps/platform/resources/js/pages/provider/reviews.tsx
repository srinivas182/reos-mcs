import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { ProviderReviewsList } from '@/components/moderation/provider-reviews';
import type { ProviderReviews } from '@/components/moderation/types';
import { PageHeader } from '@/components/page-header';
import { report, unreport } from '@/routes/provider-reviews';

/** Reviews (B18.1a, provider journey: Reviews). */
export default function ProviderReviewsPage({
    reviews,
}: {
    reviews: ProviderReviews;
}) {
    const { t } = useTranslation();
    const [error, setError] = useState<string | undefined>();

    return (
        <>
            <Head title={t('moderation.provider.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('moderation.provider.title')}
                    description={t('moderation.provider.purpose')}
                />
                <ProviderReviewsList
                    reviews={reviews}
                    error={error}
                    onReport={(row, reason, done) =>
                        router.post(
                            report(row.id).url,
                            { reason },
                            {
                                preserveScroll: true,
                                onSuccess: () => {
                                    setError(undefined);
                                    done();
                                },
                                onError: (e) => setError(e.reason ?? e.review),
                            },
                        )
                    }
                    onUndo={(row) =>
                        router.delete(unreport(row.id).url, {
                            preserveScroll: true,
                        })
                    }
                />
            </div>
        </>
    );
}
