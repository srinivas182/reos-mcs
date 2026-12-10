import { Head, Link } from '@inertiajs/react';
import { Newspaper } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { EmptyState } from '@/components/empty-state';
import { SiteSection } from '@/components/site/site-section';
import { Button } from '@/components/ui/button';
import { blog, post as postPage } from '@/routes/site';
import type { SiteLanguage } from '@/types/site';

type Words = Partial<Record<SiteLanguage, string>>;
type Cover = {
    url: string;
    alt: Record<SiteLanguage, string>;
    width: number;
    height: number;
} | null;
type Summary = {
    slug: string;
    title: Words;
    summary: Words;
    published_at: string | null;
    cover: Cover;
};

/** The blog on realpod.app (S22, A22.3): guides and news, newest first. */
export default function Blog({
    posts,
    pages,
}: {
    posts: Summary[];
    pages: { current: number; last: number };
}) {
    const { t, i18n } = useTranslation();
    const language: SiteLanguage = i18n.language.startsWith('es') ? 'es' : 'en';
    const date = new Intl.DateTimeFormat(i18n.language, { dateStyle: 'long' });

    return (
        <>
            <Head title={t('site.blog.metaTitle')}>
                <meta name="description" content={t('site.blog.intro')} />
            </Head>
            <SiteSection
                tone="blueprint"
                labelledBy="blog-title"
                className="pt-14 lg:pt-20"
            >
                <div className="max-w-3xl space-y-6">
                    <h1
                        id="blog-title"
                        className="font-display text-5xl leading-[1.02] font-semibold tracking-[-0.03em] text-balance md:text-6xl"
                    >
                        {t('site.blog.title')}
                    </h1>
                    <p className="max-w-xl text-xl leading-relaxed text-muted-foreground">
                        {t('site.blog.intro')}
                    </p>
                </div>
            </SiteSection>
            <SiteSection tone="plain">
                {posts.length === 0 ? (
                    <EmptyState
                        icon={Newspaper}
                        title={t('site.blog.emptyTitle')}
                        description={t('site.blog.emptyText')}
                    />
                ) : (
                    <ul className="grid gap-x-8 gap-y-14 md:grid-cols-2 lg:grid-cols-3">
                        {posts.map((p) => (
                            <li key={p.slug}>
                                <Link
                                    href={postPage(p.slug)}
                                    className="group block space-y-4 rounded-reos-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
                                >
                                    {p.cover ? (
                                        <img
                                            src={p.cover.url}
                                            alt=""
                                            width={p.cover.width}
                                            height={p.cover.height}
                                            loading="lazy"
                                            className="aspect-[3/2] w-full rounded-reos-lg object-cover"
                                        />
                                    ) : (
                                        <span
                                            aria-hidden
                                            className="block aspect-[3/2] rounded-reos-lg border border-reos-site-line bg-reos-site-paper bg-[linear-gradient(var(--reos-site-line)_1px,transparent_1px),linear-gradient(90deg,var(--reos-site-line)_1px,transparent_1px)] bg-[size:32px_32px]"
                                        />
                                    )}
                                    {p.published_at ? (
                                        <span className="block text-sm text-muted-foreground">
                                            {date.format(
                                                new Date(p.published_at),
                                            )}
                                        </span>
                                    ) : null}
                                    <span className="block font-display text-2xl leading-tight font-semibold text-foreground group-hover:text-primary">
                                        {p.title[language] || p.title.en}
                                    </span>
                                    <span className="block text-muted-foreground">
                                        {p.summary[language] || p.summary.en}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
                {pages.last > 1 ? (
                    <nav
                        aria-label={t('site.blog.title')}
                        className="mt-14 flex justify-between gap-4"
                    >
                        {pages.current > 1 ? (
                            <Button asChild variant="outline">
                                <Link
                                    href={blog({
                                        query: { page: pages.current - 1 },
                                    })}
                                >
                                    {t('site.blog.newer')}
                                </Link>
                            </Button>
                        ) : (
                            <span />
                        )}
                        {pages.current < pages.last ? (
                            <Button asChild variant="outline">
                                <Link
                                    href={blog({
                                        query: { page: pages.current + 1 },
                                    })}
                                >
                                    {t('site.blog.older')}
                                </Link>
                            </Button>
                        ) : null}
                    </nav>
                ) : null}
            </SiteSection>
        </>
    );
}
