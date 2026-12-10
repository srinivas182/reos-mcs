import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, ExternalLink, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { undoToast } from '@/lib/undo-toast';
import { post as postPage } from '@/routes/site';
import { destroy, index, restore, store, update } from '@/routes/website/posts';
import type { SiteLanguage } from '@/types/site';

type Words = Record<SiteLanguage, string>;
type Media = { id: number; url: string; alt: Words };
type Post = {
    id: number;
    slug: string;
    title: Words;
    summary: Words;
    body: Words;
    cover_media_id: number | null;
    status: 'draft' | 'published';
    published_at: string | null;
    live: boolean;
};

/** Writing a blog post (S22, A22.3; super admin): English and Spanish side by side. */
export default function WebsitePost({
    post,
    media,
}: {
    post: Post | null;
    media: Media[];
}) {
    const { t, i18n } = useTranslation();
    const language: SiteLanguage = i18n.language.startsWith('es') ? 'es' : 'en';
    const empty = { en: '', es: '' };
    const form = useForm({
        slug: post?.slug ?? '',
        title: post?.title ?? empty,
        summary: post?.summary ?? empty,
        body: post?.body ?? empty,
        cover_media_id: post?.cover_media_id ?? null,
        status: post?.status ?? 'draft',
        published_at: post?.published_at ? post.published_at.slice(0, 16) : '',
    });
    const errors = form.errors as Record<string, string>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => toast.success(t('website.posts.saved')),
        };
        if (post) {
            form.put(update(post.id).url, options);
        } else {
            form.post(store().url, options);
        }
    };

    const remove = () => {
        if (!post) {
            return;
        }
        router.delete(destroy(post.id).url, {
            onSuccess: () =>
                undoToast({
                    message: t('website.posts.removed'),
                    onUndo: () => router.post(restore(post.id).url),
                }),
        });
    };

    const words = (
        key: 'title' | 'summary' | 'body',
        label: string,
        max: number,
        help?: string,
    ) => (
        <fieldset className="space-y-2">
            <legend className="text-base font-semibold">{label}</legend>
            {help ? (
                <p className="text-sm text-muted-foreground">{help}</p>
            ) : null}
            <div className="grid gap-4 md:grid-cols-2">
                {(['en', 'es'] as const).map((lang) => {
                    const id = `post-${key}-${lang}`;
                    const error = errors[`${key}.${lang}`];
                    const props = {
                        id,
                        lang,
                        maxLength: max,
                        value: form.data[key][lang],
                        'aria-invalid': error ? true : undefined,
                        onChange: (e: { target: { value: string } }) =>
                            form.setData(key, {
                                ...form.data[key],
                                [lang]: e.target.value,
                            }),
                    };

                    return (
                        <div key={lang} className="space-y-1.5">
                            <Label
                                htmlFor={id}
                                className="text-sm text-muted-foreground"
                            >
                                {t(`website.admin.languages.${lang}`)}
                            </Label>
                            {key === 'title' ? (
                                <Input {...props} />
                            ) : (
                                <Textarea
                                    {...props}
                                    rows={key === 'body' ? 18 : 3}
                                />
                            )}
                            {error ? (
                                <p className="text-sm text-destructive">
                                    {error}
                                </p>
                            ) : null}
                        </div>
                    );
                })}
            </div>
        </fieldset>
    );

    const heading = post
        ? t('website.posts.editTitle')
        : t('website.posts.newTitle');

    return (
        <>
            <Head title={heading} />
            <form onSubmit={submit} className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    back={
                        <Link
                            href={index()}
                            className="inline-flex min-h-12 items-center gap-2 text-primary"
                        >
                            <ArrowLeft aria-hidden className="size-4" />
                            {t('website.posts.back')}
                        </Link>
                    }
                    title={
                        post
                            ? post.title[language] || post.title.en || heading
                            : heading
                    }
                    description={t('website.posts.purpose')}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            {post?.live ? (
                                <Button asChild variant="outline">
                                    <a
                                        href={postPage(post.slug).url}
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        <ExternalLink aria-hidden />
                                        {t('website.posts.view')}
                                    </a>
                                </Button>
                            ) : null}
                            <Button type="submit" disabled={form.processing}>
                                {t('website.posts.save')}
                            </Button>
                        </div>
                    }
                />
                <section
                    className="grid gap-4 rounded-reos-lg border border-border bg-card p-5 md:grid-cols-2"
                    aria-label={t('website.admin.settings')}
                >
                    <div className="space-y-1.5">
                        <Label htmlFor="post-slug">
                            {t('website.posts.slug')}
                        </Label>
                        <Input
                            id="post-slug"
                            value={form.data.slug}
                            maxLength={80}
                            aria-describedby="post-slug-help"
                            aria-invalid={errors.slug ? true : undefined}
                            onChange={(e) =>
                                form.setData(
                                    'slug',
                                    e.target.value.toLowerCase(),
                                )
                            }
                        />
                        <p
                            id="post-slug-help"
                            className="text-sm text-muted-foreground"
                        >
                            {t('website.posts.slugHelp')}
                        </p>
                        {errors.slug ? (
                            <p className="text-sm text-destructive">
                                {errors.slug}
                            </p>
                        ) : null}
                    </div>
                    <div className="space-y-1.5">
                        <Label htmlFor="post-cover">
                            {t('website.posts.cover')}
                        </Label>
                        <select
                            id="post-cover"
                            value={form.data.cover_media_id ?? ''}
                            onChange={(e) =>
                                form.setData(
                                    'cover_media_id',
                                    e.target.value === ''
                                        ? null
                                        : Number(e.target.value),
                                )
                            }
                            className="flex min-h-12 w-full rounded-reos-md border border-input bg-card px-3 text-base"
                        >
                            <option value="">
                                {t('website.posts.noCover')}
                            </option>
                            {media.map((m) => (
                                <option key={m.id} value={m.id}>
                                    {m.alt[language] || m.alt.en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="space-y-1.5">
                        <Label htmlFor="post-status">
                            {t('website.posts.status')}
                        </Label>
                        <select
                            id="post-status"
                            value={form.data.status}
                            onChange={(e) =>
                                form.setData(
                                    'status',
                                    e.target.value as 'draft' | 'published',
                                )
                            }
                            className="flex min-h-12 w-full rounded-reos-md border border-input bg-card px-3 text-base"
                        >
                            <option value="draft">
                                {t('website.posts.statuses.draft')}
                            </option>
                            <option value="published">
                                {t('website.posts.statuses.published')}
                            </option>
                        </select>
                    </div>
                    <div className="space-y-1.5">
                        <Label htmlFor="post-date">
                            {t('website.posts.date')}
                        </Label>
                        <Input
                            id="post-date"
                            type="datetime-local"
                            value={form.data.published_at}
                            aria-describedby="post-date-help"
                            onChange={(e) =>
                                form.setData('published_at', e.target.value)
                            }
                        />
                        <p
                            id="post-date-help"
                            className="text-sm text-muted-foreground"
                        >
                            {t('website.posts.dateHelp')}
                        </p>
                    </div>
                </section>
                <section
                    className="space-y-6 rounded-reos-lg border border-border bg-card p-5"
                    aria-label={t('website.admin.words')}
                >
                    {words('title', t('website.posts.postTitle'), 140)}
                    {words(
                        'summary',
                        t('website.posts.summary'),
                        300,
                        t('website.posts.summaryHelp'),
                    )}
                    {words(
                        'body',
                        t('website.posts.body'),
                        20000,
                        t('website.posts.bodyHelp'),
                    )}
                </section>
                {post ? (
                    <Button type="button" variant="ghost" onClick={remove}>
                        <Trash2 aria-hidden />
                        {t('website.posts.remove')}
                    </Button>
                ) : null}
            </form>
        </>
    );
}
