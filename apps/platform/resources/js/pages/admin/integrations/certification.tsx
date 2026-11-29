import { Head, Link, router } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { CertificationBoard } from '@/components/certification/board';
import type { CertBoard } from '@/components/certification/types';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { index as integrationsIndex } from '@/routes/integrations';
import { run } from '@/routes/integrations/certification';
import { update as updateReview } from '@/routes/integrations/review';

/** Integration certification (B18.3, back office: Integrations › Certification). */
export default function CertificationPage(board: CertBoard) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('certification.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('certification.title')}
                    description={t('certification.purpose')}
                    actions={
                        <Button asChild variant="outline">
                            <Link href={integrationsIndex().url}>
                                {t('certification.back')}
                            </Link>
                        </Button>
                    }
                />
                <CertificationBoard
                    board={board}
                    onRun={(row, level, connection) =>
                        router.post(
                            run(row.id).url,
                            { level, connection },
                            { preserveScroll: true },
                        )
                    }
                    onReview={(row, values) =>
                        router.put(updateReview(row.id).url, values, {
                            preserveScroll: true,
                        })
                    }
                />
            </div>
        </>
    );
}
