import { Head, router } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { HelpIndex } from '@/components/help/help-centre';
import type { HelpSummary } from '@/components/help/types';
import { PageHeader } from '@/components/page-header';
import { index, show } from '@/routes/help';

/** Help (B20.2a): from the person menu in the top bar. */
export default function HelpPage({
    query,
    results,
    mine,
    others,
}: {
    query: string;
    results: HelpSummary[] | null;
    mine: HelpSummary[];
    others: HelpSummary[];
}) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('help.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('help.title')}
                    description={t('help.purpose')}
                />
                <HelpIndex
                    query={query}
                    results={results}
                    mine={mine}
                    others={others}
                    href={(slug) => show(slug).url}
                    onSearch={(q) =>
                        router.get(
                            index({ query: q === '' ? {} : { q } }).url,
                            {},
                            { preserveScroll: true },
                        )
                    }
                />
            </div>
        </>
    );
}
