import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '@/components/page-header';
import { ReviewsList } from '@/components/teaching/reviews';
import type { Reviews } from '@/components/teaching/types';
import { reply } from '@/routes/teaching';

/** Reviews (A18.3, instructor and mentor journeys: Reviews). */
export default function TeachingReviewsPage({ reviews }: { reviews: Reviews }) {
    const { t } = useTranslation();
    const [errors, setErrors] = useState<{ reply?: string }>({});

    return (
        <>
            <Head title={t('teaching.reviews.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('teaching.reviews.title')}
                    description={t('teaching.reviews.purpose')}
                />
                <ReviewsList
                    reviews={reviews}
                    errors={errors}
                    onReply={(row, text, done) =>
                        router.put(
                            reply(row.uuid).url,
                            { reply: text },
                            {
                                preserveScroll: true,
                                onSuccess: () => {
                                    setErrors({});
                                    done();
                                },
                                onError: (e) => setErrors(e),
                            },
                        )
                    }
                />
            </div>
        </>
    );
}
