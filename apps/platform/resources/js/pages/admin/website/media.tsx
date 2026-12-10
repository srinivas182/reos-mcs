import { Head, router, useForm } from '@inertiajs/react';
import { ImageIcon, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { WebsiteTabs } from '@/components/site/website-tabs';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { undoToast } from '@/lib/undo-toast';
import { destroy, restore, store, update } from '@/routes/website/media';
import type { SiteLanguage } from '@/types/site';

type Media = {
    id: number;
    url: string;
    alt: Record<SiteLanguage, string>;
    width: number;
    height: number;
    bytes: number;
    inUse: boolean;
    created_at: string | null;
};

/**
 * Website images (S22, A22.3; super admin): upload a photo with alt text in
 * English and Spanish, change the alt text, or remove an unused image
 * (with Undo).
 */
export default function WebsiteMedia({
    media,
    minWidth,
}: {
    media: Media[];
    minWidth: number;
}) {
    const { t } = useTranslation();
    const form = useForm<{
        image: File | null;
        alt: Record<SiteLanguage, string>;
    }>({ image: null, alt: { en: '', es: '' } });

    const upload = (event: FormEvent) => {
        event.preventDefault();
        form.post(store().url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                toast.success(t('website.media.uploaded'));
            },
        });
    };

    return (
        <>
            <Head title={t('website.media.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('website.media.title')}
                    description={t('website.media.purpose')}
                />
                <WebsiteTabs current="media" />
                <form
                    onSubmit={upload}
                    className="space-y-4 rounded-reos-lg border border-border bg-card p-5"
                    aria-labelledby="upload-title"
                >
                    <h2 id="upload-title" className="text-lg font-semibold">
                        {t('website.media.upload')}
                    </h2>
                    <div className="space-y-1.5">
                        <Label htmlFor="media-file">
                            {t('website.media.file')}
                        </Label>
                        <Input
                            id="media-file"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            aria-describedby="media-file-help media-file-error"
                            onChange={(e) =>
                                form.setData(
                                    'image',
                                    e.target.files?.[0] ?? null,
                                )
                            }
                        />
                        <p
                            id="media-file-help"
                            className="text-sm text-muted-foreground"
                        >
                            {t('website.media.fileHelp', { min: minWidth })}
                        </p>
                        {form.errors.image ? (
                            <p
                                id="media-file-error"
                                className="text-sm text-destructive"
                            >
                                {form.errors.image}
                            </p>
                        ) : null}
                    </div>
                    <AltFields
                        id="new"
                        value={form.data.alt}
                        errors={form.errors as Record<string, string>}
                        onChange={(alt) => form.setData('alt', alt)}
                    />
                    <Button
                        type="submit"
                        disabled={form.processing || form.data.image === null}
                    >
                        {t('website.media.add')}
                    </Button>
                </form>
                {media.length === 0 ? (
                    <EmptyState
                        icon={ImageIcon}
                        title={t('website.media.emptyTitle')}
                        description={t('website.media.emptyText')}
                    />
                ) : (
                    <ul className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                        {media.map((item) => (
                            <MediaCard key={item.id} item={item} />
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

function AltFields({
    id,
    value,
    errors,
    onChange,
}: {
    id: string;
    value: Record<SiteLanguage, string>;
    errors: Record<string, string>;
    onChange: (alt: Record<SiteLanguage, string>) => void;
}) {
    const { t } = useTranslation();

    return (
        <fieldset className="space-y-2">
            <legend className="text-base font-semibold">
                {t('website.media.alt')}
            </legend>
            <p className="text-sm text-muted-foreground">
                {t('website.media.altHelp')}
            </p>
            <div className="grid gap-3 md:grid-cols-2">
                {(['en', 'es'] as const).map((lang) => (
                    <div key={lang} className="space-y-1.5">
                        <Label
                            htmlFor={`alt-${id}-${lang}`}
                            className="text-sm text-muted-foreground"
                        >
                            {t(`website.admin.languages.${lang}`)}
                        </Label>
                        <Input
                            id={`alt-${id}-${lang}`}
                            lang={lang}
                            maxLength={200}
                            value={value[lang]}
                            aria-invalid={
                                errors[`alt.${lang}`] ? true : undefined
                            }
                            onChange={(e) =>
                                onChange({ ...value, [lang]: e.target.value })
                            }
                        />
                        {errors[`alt.${lang}`] ? (
                            <p className="text-sm text-destructive">
                                {errors[`alt.${lang}`]}
                            </p>
                        ) : null}
                    </div>
                ))}
            </div>
        </fieldset>
    );
}

function MediaCard({ item }: { item: Media }) {
    const { t, i18n } = useTranslation();
    const [alt, setAlt] = useState(item.alt);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const language: SiteLanguage = i18n.language.startsWith('es') ? 'es' : 'en';

    const save = () =>
        router.patch(
            update(item.id).url,
            { alt },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setErrors({});
                    toast.success(t('website.media.saved'));
                },
                onError: setErrors,
            },
        );

    const remove = () =>
        router.delete(destroy(item.id).url, {
            preserveScroll: true,
            onSuccess: () =>
                undoToast({
                    message: t('website.media.removed'),
                    onUndo: () =>
                        router.post(
                            restore(item.id).url,
                            {},
                            { preserveScroll: true },
                        ),
                }),
            onError: (bag) => toast.error(bag.image ?? ''),
        });

    return (
        <li className="overflow-hidden rounded-reos-lg border border-border bg-card">
            <img
                src={item.url}
                alt={item.alt[language] || item.alt.en}
                width={item.width}
                height={item.height}
                loading="lazy"
                className="aspect-video w-full object-cover"
            />
            <div className="space-y-4 p-4">
                <p className="flex items-center justify-between gap-2 text-sm text-muted-foreground">
                    {t('website.media.size', {
                        width: item.width,
                        height: item.height,
                        kb: Math.round(item.bytes / 1024),
                    })}
                    {item.inUse ? (
                        <Badge variant="secondary">
                            {t('website.media.inUse')}
                        </Badge>
                    ) : null}
                </p>
                <AltFields
                    id={String(item.id)}
                    value={alt}
                    errors={errors}
                    onChange={setAlt}
                />
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" onClick={save}>
                        {t('website.media.save')}
                    </Button>
                    {item.inUse ? null : (
                        <Button variant="ghost" onClick={remove}>
                            <Trash2 aria-hidden />
                            {t('website.media.remove')}
                        </Button>
                    )}
                </div>
            </div>
        </li>
    );
}
