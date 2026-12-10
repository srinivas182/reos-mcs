import { Head, Link } from '@inertiajs/react';
import { Newspaper, Pencil, Plus } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { WebsiteTabs } from '@/components/site/website-tabs';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, edit } from '@/routes/website/posts';
import type { SiteLanguage } from '@/types/site';

type PostRow = {
    id: number;
    slug: string;
    title: Partial<Record<SiteLanguage, string>>;
    status: 'draft' | 'published';
    live: boolean;
    published_at: string | null;
    updated_at: string | null;
};

/** The website's blog (S22, A22.3; super admin): drafts first, then published posts. */
export default function WebsitePosts({ posts }: { posts: PostRow[] }) {
    const { t, i18n } = useTranslation();
    const language: SiteLanguage = i18n.language.startsWith('es') ? 'es' : 'en';
    const date = new Intl.DateTimeFormat(i18n.language, {
        dateStyle: 'medium',
    });
    const state = (post: PostRow) =>
        post.status === 'draft'
            ? 'draft'
            : post.live
              ? 'published'
              : 'scheduled';

    return (
        <>
            <Head title={t('website.posts.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('website.posts.title')}
                    description={t('website.posts.purpose')}
                    actions={
                        <Button asChild>
                            <Link href={create()}>
                                <Plus aria-hidden />
                                {t('website.posts.new')}
                            </Link>
                        </Button>
                    }
                />
                <WebsiteTabs current="posts" />
                {posts.length === 0 ? (
                    <EmptyState
                        icon={Newspaper}
                        title={t('website.posts.emptyTitle')}
                        description={t('website.posts.emptyText')}
                    />
                ) : (
                    <div className="overflow-x-auto rounded-reos-lg border border-border bg-card">
                        <table className="w-full text-left text-base">
                            <thead className="border-b border-border text-sm text-muted-foreground">
                                <tr>
                                    <th
                                        scope="col"
                                        className="px-5 py-3 font-medium"
                                    >
                                        {t('website.posts.columns.post')}
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-5 py-3 font-medium"
                                    >
                                        {t('website.posts.columns.status')}
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-5 py-3 font-medium"
                                    >
                                        {t('website.posts.columns.date')}
                                    </th>
                                    <th scope="col" className="px-5 py-3">
                                        <span className="sr-only">
                                            {t('website.posts.edit')}
                                        </span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {posts.map((post) => (
                                    <tr
                                        key={post.id}
                                        className="border-b border-border last:border-0"
                                    >
                                        <th
                                            scope="row"
                                            className="px-5 py-4 font-semibold text-foreground"
                                        >
                                            {post.title[language] ||
                                                post.title.en}
                                            <span className="block text-sm font-normal text-muted-foreground">
                                                /blog/{post.slug}
                                            </span>
                                        </th>
                                        <td className="px-5 py-4">
                                            <Badge
                                                variant={
                                                    state(post) === 'published'
                                                        ? 'outline'
                                                        : 'secondary'
                                                }
                                            >
                                                {t(
                                                    `website.posts.statuses.${state(post)}`,
                                                )}
                                            </Badge>
                                        </td>
                                        <td className="px-5 py-4 text-muted-foreground">
                                            {post.published_at
                                                ? date.format(
                                                      new Date(
                                                          post.published_at,
                                                      ),
                                                  )
                                                : null}
                                        </td>
                                        <td className="px-5 py-4 text-right">
                                            <Button
                                                asChild
                                                variant="outline"
                                                size="sm"
                                            >
                                                <Link href={edit(post.id)}>
                                                    <Pencil aria-hidden />
                                                    {t('website.posts.edit')}
                                                    <span className="sr-only">
                                                        :{' '}
                                                        {post.title[language] ||
                                                            post.title.en}
                                                    </span>
                                                </Link>
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}
