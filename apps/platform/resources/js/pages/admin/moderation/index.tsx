import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { ModerationQueue } from '@/components/moderation/queue';
import type { ModerationRow } from '@/components/moderation/types';
import { PageHeader } from '@/components/page-header';
import { decide } from '@/routes/moderation';

/** Moderation (B18.1a, back office: Moderation). */
export default function ModerationPage({
    waiting,
    decided,
}: {
    waiting: ModerationRow[];
    decided: ModerationRow[];
}) {
    const { t } = useTranslation();
    const [errors, setErrors] = useState<{ note?: string; decision?: string }>(
        {},
    );

    return (
        <>
            <Head title={t('moderation.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('moderation.title')}
                    description={t('moderation.purpose')}
                />
                <ModerationQueue
                    waiting={waiting}
                    decided={decided}
                    errors={errors}
                    onDecide={(row, d, done) =>
                        router.patch(
                            decide({ kind: row.kind, id: row.id }).url,
                            d,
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
