import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { PostBody } from '@/components/site/post-body';
import { SiteSection } from '@/components/site/site-section';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';
import { blog } from '@/routes/site';
import type { SiteLanguage } from '@/types/site';

type Words = Partial<Record<SiteLanguage, string>>;
type Cover = {
    url: string;
    alt: Record<SiteLanguage, string>;
    width: number;
    height: number;
} | null;

/** One blog post on realpod.app (S22, A22.3). */
export default function Post({
    post,
}: {
    post: {
        slug: string;
        title: Words;
        summary: Words;
        body: Words;
        published_at: string | null;
        cover: Cover;
    };
}) {
    const { t, i18n } = useTranslation();
    const language: SiteLanguage = i18n.language.startsWith('es') ? 'es' : 'en';
    const title = post.title[language] || post.title.en || '';
    const summary = post.summary[language] || post.summary.en || '';
    const body = post.body[language] || post.body.en || '';
    const date = post.published_at
        ? new Intl.DateTimeFormat(i18n.language, { dateStyle: 'long' }).format(
              new Date(post.published_at),
          )
        : null;

    return (
        <>
            <Head title={title}>
                <meta name="description" content={summary} />
                <meta property="og:title" content={title} />
                <meta property="og:description" content={summary} />
                <meta property="og:type" content="article" />
            </Head>
            <SiteSection
                tone="blueprint"
                labelledBy="post-title"
                className="pt-10 lg:pt-14"
            >
                <div className="mx-auto max-w-3xl space-y-6">
                    <Link
                        href={blog()}
                        className="inline-flex min-h-12 items-center gap-2 font-semibold text-primary"
                    >
                        <ArrowLeft aria-hidden className="size-4" />
                        {t('site.blog.back')}
                    </Link>
                    <h1
                        id="post-title"
                        className="font-display text-4xl leading-[1.05] font-semibold tracking-[-0.02em] text-balance md:text-6xl"
                    >
                        {title}
                    </h1>
                    {summary ? (
                        <p className="text-xl leading-relaxed text-muted-foreground">
                            {summary}
                        </p>
                    ) : null}
                    {date ? (
                        <p className="text-sm text-muted-foreground">
                            {t('site.blog.published', { date })}
                        </p>
                    ) : null}
                </div>
            </SiteSection>
            <SiteSection tone="plain" className="pt-12 lg:pt-16">
                <article
                    className="mx-auto max-w-2xl space-y-10"
                    lang={post.body[language] ? language : 'en'}
                >
                    {post.cover ? (
                        <img
                            src={post.cover.url}
                            alt={post.cover.alt[language] || post.cover.alt.en}
                            width={post.cover.width}
                            height={post.cover.height}
                            className="w-full rounded-reos-lg"
                        />
                    ) : null}
                    <PostBody text={body} />
                    <div className="space-y-4 border-t border-border pt-10">
                        <p className="font-display text-2xl font-semibold">
                            {t('site.blog.cta')}
                        </p>
                        <p className="text-muted-foreground">
                            {t('site.blog.ctaText')}
                        </p>
                        <Button asChild size="lg">
                            <a href={`${home().url}#roles`}>
                                {t('site.blog.ctaButton')}
                            </a>
                        </Button>
                    </div>
                </article>
            </SiteSection>
        </>
    );
}
