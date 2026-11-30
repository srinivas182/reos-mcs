import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { ResultsView } from '@/components/communities/owner';
import type { CommunityResults } from '@/components/communities/types';
import { PageHeader } from '@/components/page-header';
import { ProviderResultsView } from '@/components/providers/results';
import type { ProviderResults } from '@/components/providers/types';

/** Results (B21.4, provider journey): the network's results, then the community's (B17.2) for providers who run one. */
export default function ProviderResultsPage({
    results,
    community,
}: {
    results: ProviderResults;
    community: CommunityResults | null;
}) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('providers.results.title')} />
            <div className="space-y-8 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('providers.results.title')}
                    description={t('providers.results.purpose')}
                />
                <ProviderResultsView results={results} />
                {community === null ? null : (
                    <section
                        aria-labelledby="community-results"
                        className="space-y-4"
                    >
                        <h2
                            id="community-results"
                            className="text-xl font-semibold"
                        >
                            {t('providers.results.community')}
                        </h2>
                        <ResultsView results={community} />
                    </section>
                )}
            </div>
        </>
    );
}
