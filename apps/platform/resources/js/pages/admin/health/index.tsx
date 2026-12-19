import { Head, router } from '@inertiajs/react';
import { useEffect } from 'react';
import { useTranslation } from 'react-i18next';
import { HealthBoard } from '@/components/health/board';
import type { HealthBoard as Board } from '@/components/health/types';
import { PageHeader } from '@/components/page-header';
import { show as integrationShow } from '@/routes/integrations';
import { retry as retryJob } from '@/routes/platform-health';

/** Platform health (B18.2, back office: Platform health). Refreshes every 30 seconds. */
export default function PlatformHealthPage({ health }: { health: Board }) {
    const { t } = useTranslation();

    useEffect(() => {
        const timer = window.setInterval(
            () => router.reload({ only: ['health'] }),
            health.live.ttl * 1000,
        );

        return () => window.clearInterval(timer);
    }, [health.live.ttl]);

    return (
        <>
            <Head title={t('health.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('health.title')}
                    description={t('health.purpose')}
                />
                <HealthBoard
                    health={health}
                    manageHref={(id) => integrationShow(id).url}
                    onRetry={(id) =>
                        router.post(
                            retryJob(id).url,
                            {},
                            { preserveScroll: true },
                        )
                    }
                />
            </div>
        </>
    );
}
