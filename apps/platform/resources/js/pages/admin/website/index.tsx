import { Head, Link } from '@inertiajs/react';
import { ExternalLink, Pencil } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '@/components/page-header';
import { WebsiteTabs } from '@/components/site/website-tabs';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { timeAgo } from '@/lib/time-ago';
import { edit } from '@/routes/website';
import type { SiteLanguage } from '@/types/site';

type PageRow = {
    id: number;
    slug: string;
    path: string;
    kind: string;
    title: Partial<Record<SiteLanguage, string>>;
    draft: boolean;
    sections: number;
    published_at: string | null;
    updated_at: string | null;
    editor: string | null;
};

/**
 * Website (S22, A22.2; super admin back office): the pages of realpod.app,
 * whether each has a draft waiting, and who changed it last.
 */
export default function WebsitePages({
    pages,
    newRequests,
}: {
    pages: PageRow[];
    newRequests: number;
}) {
    const { t, i18n } = useTranslation();
    const language: SiteLanguage = i18n.language.startsWith('es') ? 'es' : 'en';

    return (
        <>
            <Head title={t('website.admin.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('website.admin.title')}
                    description={t('website.admin.purpose')}
                />
                <WebsiteTabs current="pages" newRequests={newRequests} />
                <div className="overflow-x-auto rounded-reos-lg border border-border bg-card">
                    <table className="w-full text-left text-base">
                        <thead className="border-b border-border text-sm text-muted-foreground">
                            <tr>
                                <th
                                    scope="col"
                                    className="px-5 py-3 font-medium"
                                >
                                    {t('website.admin.columns.page')}
                                </th>
                                <th
                                    scope="col"
                                    className="px-5 py-3 font-medium"
                                >
                                    {t('website.admin.columns.address')}
                                </th>
                                <th
                                    scope="col"
                                    className="px-5 py-3 font-medium"
                                >
                                    {t('website.admin.columns.status')}
                                </th>
                                <th
                                    scope="col"
                                    className="px-5 py-3 font-medium"
                                >
                                    {t('website.admin.columns.changed')}
                                </th>
                                <th scope="col" className="px-5 py-3">
                                    <span className="sr-only">
                                        {t('website.admin.edit')}
                                    </span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {pages.map((page) => (
                                <tr
                                    key={page.id}
                                    className="border-b border-border last:border-0"
                                >
                                    <th
                                        scope="row"
                                        className="px-5 py-4 font-semibold text-foreground"
                                    >
                                        {page.title[language] || page.title.en}
                                        <span className="block text-sm font-normal text-muted-foreground">
                                            {t('website.admin.sectionsCount', {
                                                count: page.sections,
                                            })}
                                        </span>
                                    </th>
                                    <td className="px-5 py-4">
                                        <a
                                            href={page.path}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="inline-flex items-center gap-1.5 text-primary underline-offset-4 hover:underline"
                                        >
                                            {page.path}
                                            <ExternalLink
                                                aria-hidden
                                                className="size-4"
                                            />
                                            <span className="sr-only">
                                                {t('website.admin.view')}
                                            </span>
                                        </a>
                                    </td>
                                    <td className="px-5 py-4">
                                        <Badge
                                            variant={
                                                page.draft
                                                    ? 'secondary'
                                                    : 'outline'
                                            }
                                        >
                                            {page.draft
                                                ? t(
                                                      'website.admin.status.draft',
                                                  )
                                                : t(
                                                      'website.admin.status.published',
                                                  )}
                                        </Badge>
                                    </td>
                                    <td className="px-5 py-4 text-muted-foreground">
                                        {page.updated_at
                                            ? page.editor
                                                ? t('website.admin.changedBy', {
                                                      when: timeAgo(
                                                          page.updated_at,
                                                          i18n.language,
                                                      ),
                                                      name: page.editor,
                                                  })
                                                : timeAgo(
                                                      page.updated_at,
                                                      i18n.language,
                                                  )
                                            : null}
                                    </td>
                                    <td className="px-5 py-4 text-right">
                                        <Button
                                            asChild
                                            variant="outline"
                                            size="sm"
                                        >
                                            <Link href={edit(page.id)}>
                                                <Pencil aria-hidden />
                                                {t('website.admin.edit')}
                                                <span className="sr-only">
                                                    :{' '}
                                                    {page.title[language] ||
                                                        page.title.en}
                                                </span>
                                            </Link>
                                        </Button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}
