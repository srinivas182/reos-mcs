import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { HelpArticleView } from '@/components/help/help-centre';
import type { HelpArticle } from '@/components/help/types';
import { PageHeader } from '@/components/page-header';
import { index, show } from '@/routes/help';

/** A help article (B20.2a): its title, summary as the purpose line, and text. */
export default function HelpArticlePage({ article }: { article: HelpArticle }) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={article.title} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={article.title}
                    description={article.summary}
                    back={
                        <Link
                            href={index().url}
                            className="inline-flex min-h-12 items-center gap-2 text-base font-medium hover:underline"
                        >
                            <ArrowLeft aria-hidden className="size-5" />
                            {t('help.back')}
                        </Link>
                    }
                />
                <HelpArticleView
                    article={article}
                    href={(slug) => show(slug).url}
                />
            </div>
        </>
    );
}
