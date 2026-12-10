import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowLeft,
    ArrowUp,
    ChevronDown,
    Eye,
    LayoutTemplate,
    EyeOff,
    Plus,
    RotateCcw,
    Trash2,
    X,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { undoToast } from '@/lib/undo-toast';
import { cn } from '@/lib/utils';
import {
    discard as discardDraft,
    index as pagesIndex,
    preview as previewPage,
    publish as publishPage,
    reset as resetPage,
    update,
} from '@/routes/website';
import type {
    SiteBlock,
    SiteBlockType,
    SiteItem,
    SiteLanguage,
} from '@/types/site';

type Words = Record<string, number>;
type Settings = Record<
    string,
    'href' | 'icon' | 'visual' | 'buyer' | 'tone' | 'side' | 'media'
>;
type Media = { id: number; url: string; alt: Record<SiteLanguage, string> };

type Schema = {
    type: SiteBlockType;
    words: Words;
    settings: Settings;
    itemWords: Words;
    itemSettings: Settings;
    maxItems: number;
};

type Options = Record<'icon' | 'visual' | 'tone' | 'side' | 'buyer', string[]>;

/** Word and setting names as BlockType declares them (for their labels). */
type FieldName =
    | 'badge'
    | 'title'
    | 'intro'
    | 'primary'
    | 'secondary'
    | 'button'
    | 'empty'
    | 'soon'
    | 'body'
    | 'success'
    | 'text'
    | 'link'
    | 'value'
    | 'label'
    | 'question'
    | 'answer';
type SettingName =
    | 'visual'
    | 'primary_href'
    | 'secondary_href'
    | 'button_href'
    | 'tone'
    | 'side'
    | 'buyer'
    | 'icon'
    | 'href'
    | 'image';

type Props = {
    page: {
        id: number;
        slug: string;
        path: string;
        title: Record<SiteLanguage, string>;
        description: Record<SiteLanguage, string>;
        blocks: SiteBlock[];
        draft: boolean;
        hasDefault: boolean;
        published_at: string | null;
    };
    schema: Schema[];
    options: Options;
    maxBlocks: number;
    /** Photos from the media library (A22.3). */
    media: Media[];
};

const LANGUAGES: SiteLanguage[] = ['en', 'es'];
/** Fields long enough to deserve a text box rather than one line. */
const LONG = 200;

const newId = () =>
    typeof crypto !== 'undefined' && 'randomUUID' in crypto
        ? crypto.randomUUID()
        : `id-${Date.now()}-${Math.random().toString(16).slice(2)}`;

const emptyWords = (words: Words) =>
    Object.fromEntries(Object.keys(words).map((field) => [field, '']));

const emptySettings = (settings: Settings) =>
    Object.fromEntries(
        Object.entries(settings).map(([name, kind]) => [
            name,
            kind === 'tone' ? 'plain' : kind === 'buyer' ? 'candidate' : null,
        ]),
    );

/**
 * Editing one page of the website (S22, A22.2; super admin): the browser
 * title and search description, then each section with its words in
 * English and Spanish side by side and its settings. Saving keeps a draft;
 * Publish puts it live. Removing a section or item offers Undo.
 */
export default function EditWebsitePage({
    page,
    schema,
    options,
    maxBlocks,
    media,
}: Props) {
    const { t, i18n } = useTranslation();
    const language: SiteLanguage = i18n.language.startsWith('es') ? 'es' : 'en';
    const types = useMemo(
        () =>
            Object.fromEntries(schema.map((s) => [s.type, s])) as Record<
                SiteBlockType,
                Schema
            >,
        [schema],
    );

    const [title, setTitle] = useState(page.title);
    const [description, setDescription] = useState(page.description);
    const [blocks, setBlocks] = useState<SiteBlock[]>(page.blocks);
    const [open, setOpen] = useState<Set<string>>(new Set());
    const [adding, setAdding] = useState<SiteBlockType>('features');
    const [dirty, setDirty] = useState(false);
    const [busy, setBusy] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const pageName = page.title[language] || page.title.en;

    const change = (next: SiteBlock[]) => {
        setBlocks(next);
        setDirty(true);
    };
    const patch = (id: string, fn: (block: SiteBlock) => SiteBlock) =>
        change(blocks.map((block) => (block.id === id ? fn(block) : block)));

    const save = (
        body: {
            title: typeof title;
            description: typeof description;
            blocks: SiteBlock[];
        },
        after?: () => void,
    ) => {
        setBusy(true);
        router.put(update(page.id).url, body, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                setDirty(false);
                setErrors({});
                if (after) {
                    after();
                } else {
                    toast.success(t('website.admin.saved'));
                }
            },
            onError: (bag) => setErrors(bag),
            onFinish: () => setBusy(false),
        });
    };
    const current = () => ({ title, description, blocks });

    const publish = () => {
        const go = () =>
            router.post(
                publishPage(page.id).url,
                {},
                {
                    preserveScroll: true,
                    onSuccess: () =>
                        toast.success(t('website.admin.published')),
                },
            );
        if (dirty) {
            save(current(), go);
        } else {
            go();
        }
    };

    const preview = () => {
        const url = previewPage(page.id).url;
        if (dirty) {
            save(current(), () => window.open(url, '_blank', 'noopener'));
        } else {
            window.open(url, '_blank', 'noopener');
        }
    };

    /** Discard and reset can be undone by saving what was there before. */
    const replaceDraft = (action: 'discard' | 'reset') => {
        const before = current();
        const done = () => {
            undoToast({
                message: t(
                    action === 'discard'
                        ? 'website.admin.discarded'
                        : 'website.admin.resetDone',
                ),
                onUndo: () => save(before),
            });
        };
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                setDirty(false);
                done();
            },
        };
        if (action === 'discard') {
            router.delete(discardDraft(page.id).url, options);
        } else {
            router.post(resetPage(page.id).url, {}, options);
        }
    };

    const move = (index: number, by: -1 | 1) => {
        const next = [...blocks];
        const [block] = next.splice(index, 1);
        next.splice(index + by, 0, block);
        change(next);
    };

    const remove = (index: number) => {
        const before = blocks;
        change(blocks.filter((_, i) => i !== index));
        undoToast({
            message: t('website.admin.removed'),
            onUndo: () => change(before),
        });
    };

    const add = () => {
        const s = types[adding];
        const block: SiteBlock = {
            id: newId(),
            type: adding,
            hidden: false,
            settings: emptySettings(s.settings),
            text: { en: emptyWords(s.words), es: emptyWords(s.words) },
            items: [],
        };
        change([...blocks, block]);
        setOpen(new Set([...open, block.id]));
    };

    const toggle = (id: string) => {
        const next = new Set(open);
        if (next.has(id)) {
            next.delete(id);
        } else {
            next.add(id);
        }
        setOpen(next);
    };

    return (
        <>
            <Head title={t('website.admin.editTitle', { page: pageName })} />
            <div className="space-y-6 px-4 py-6 pb-32 md:px-8">
                <PageHeader
                    back={
                        <Link
                            href={pagesIndex()}
                            className="inline-flex min-h-12 items-center gap-2 text-primary"
                        >
                            <ArrowLeft aria-hidden className="size-4" />
                            {t('website.admin.back')}
                        </Link>
                    }
                    title={t('website.admin.editTitle', { page: pageName })}
                    description={t('website.admin.editPurpose')}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button
                                variant="outline"
                                onClick={preview}
                                disabled={busy}
                            >
                                <Eye aria-hidden />
                                {t('website.admin.preview')}
                            </Button>
                            <Button
                                onClick={publish}
                                disabled={busy || (!dirty && !page.draft)}
                            >
                                {t('website.admin.publish')}
                            </Button>
                        </div>
                    }
                />

                <p
                    role="status"
                    className="rounded-reos-md border border-border bg-muted px-4 py-3 text-base text-foreground"
                >
                    {dirty
                        ? t('website.admin.unsaved')
                        : page.draft
                          ? t('website.admin.draftNotice')
                          : t('website.admin.liveNotice')}
                </p>

                <section
                    aria-labelledby="details-title"
                    className="space-y-4 rounded-reos-lg border border-border bg-card p-5"
                >
                    <div>
                        <h2
                            id="details-title"
                            className="text-lg font-semibold"
                        >
                            {t('website.admin.details')}
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            {t('website.admin.detailsHelp')}
                        </p>
                    </div>
                    <TwoLanguages
                        id="page-title"
                        label={t('website.admin.pageTitle')}
                        max={120}
                        value={title}
                        errors={errors}
                        errorKey="title"
                        onChange={(lang, value) => {
                            setTitle({ ...title, [lang]: value });
                            setDirty(true);
                        }}
                    />
                    <TwoLanguages
                        id="page-description"
                        label={t('website.admin.description')}
                        max={300}
                        value={description}
                        errors={errors}
                        errorKey="description"
                        onChange={(lang, value) => {
                            setDescription({ ...description, [lang]: value });
                            setDirty(true);
                        }}
                    />
                </section>

                <section aria-labelledby="sections-title" className="space-y-4">
                    <h2 id="sections-title" className="text-lg font-semibold">
                        {t('website.admin.sections')}
                    </h2>
                    {blocks.length === 0 ? (
                        <EmptyState
                            icon={LayoutTemplate}
                            title={t('website.admin.emptyTitle')}
                            description={t('website.admin.emptyText')}
                        />
                    ) : (
                        <ol className="space-y-3">
                            {blocks.map((block, index) => {
                                const s = types[block.type];
                                const isOpen = open.has(block.id);
                                const heading =
                                    block.text[language]?.title ||
                                    block.text.en?.title ||
                                    block.text.en?.question ||
                                    '';
                                const panel = `section-panel-${block.id}`;
                                const hasError = Object.keys(errors).some(
                                    (key) => key.startsWith(`blocks.${index}.`),
                                );

                                return (
                                    <li
                                        key={block.id}
                                        className={cn(
                                            'rounded-reos-lg border bg-card',
                                            hasError
                                                ? 'border-destructive'
                                                : 'border-border',
                                        )}
                                    >
                                        <div className="flex flex-wrap items-center gap-2 p-3">
                                            <button
                                                type="button"
                                                aria-expanded={isOpen}
                                                aria-controls={panel}
                                                onClick={() => toggle(block.id)}
                                                className="flex min-h-12 flex-1 items-center gap-3 rounded-reos-md px-2 text-left focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                                            >
                                                <ChevronDown
                                                    aria-hidden
                                                    className={cn(
                                                        'size-5 shrink-0 transition-transform motion-reduce:transition-none',
                                                        isOpen && 'rotate-180',
                                                    )}
                                                />
                                                <span className="min-w-0">
                                                    <span className="block font-semibold text-foreground">
                                                        {t(
                                                            `website.admin.types.${block.type}.name`,
                                                        )}
                                                    </span>
                                                    {heading ? (
                                                        <span className="block truncate text-sm text-muted-foreground">
                                                            {heading}
                                                        </span>
                                                    ) : null}
                                                </span>
                                            </button>
                                            {block.hidden ? (
                                                <Badge variant="outline">
                                                    {t('website.admin.hidden')}
                                                </Badge>
                                            ) : null}
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={t(
                                                    'website.admin.moveUp',
                                                )}
                                                disabled={index === 0}
                                                onClick={() => move(index, -1)}
                                            >
                                                <ArrowUp aria-hidden />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={t(
                                                    'website.admin.moveDown',
                                                )}
                                                disabled={
                                                    index === blocks.length - 1
                                                }
                                                onClick={() => move(index, 1)}
                                            >
                                                <ArrowDown aria-hidden />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={
                                                    block.hidden
                                                        ? t(
                                                              'website.admin.show',
                                                          )
                                                        : t(
                                                              'website.admin.hide',
                                                          )
                                                }
                                                onClick={() =>
                                                    patch(block.id, (b) => ({
                                                        ...b,
                                                        hidden: !b.hidden,
                                                    }))
                                                }
                                            >
                                                {block.hidden ? (
                                                    <Eye aria-hidden />
                                                ) : (
                                                    <EyeOff aria-hidden />
                                                )}
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={t(
                                                    'website.admin.remove',
                                                )}
                                                onClick={() => remove(index)}
                                            >
                                                <Trash2 aria-hidden />
                                            </Button>
                                        </div>
                                        {isOpen && s ? (
                                            <div
                                                id={panel}
                                                className="space-y-6 border-t border-border p-5"
                                            >
                                                <p className="text-sm text-muted-foreground">
                                                    {t(
                                                        `website.admin.types.${block.type}.help`,
                                                    )}{' '}
                                                    {t(
                                                        'website.admin.stateHelp',
                                                    )}
                                                </p>
                                                {Object.entries(s.words).map(
                                                    ([field, max]) => (
                                                        <TwoLanguages
                                                            key={field}
                                                            id={`${block.id}-${field}`}
                                                            label={t(
                                                                `website.admin.fields.${field as FieldName}`,
                                                            )}
                                                            help={
                                                                field === 'body'
                                                                    ? t(
                                                                          'website.admin.bodyHelp',
                                                                      )
                                                                    : undefined
                                                            }
                                                            max={max}
                                                            value={{
                                                                en:
                                                                    block.text
                                                                        .en?.[
                                                                        field
                                                                    ] ?? '',
                                                                es:
                                                                    block.text
                                                                        .es?.[
                                                                        field
                                                                    ] ?? '',
                                                            }}
                                                            errors={errors}
                                                            errorKey={`blocks.${index}.text`}
                                                            field={field}
                                                            onChange={(
                                                                lang,
                                                                value,
                                                            ) =>
                                                                patch(
                                                                    block.id,
                                                                    (b) => ({
                                                                        ...b,
                                                                        text: {
                                                                            ...b.text,
                                                                            [lang]: {
                                                                                ...b
                                                                                    .text[
                                                                                    lang
                                                                                ],
                                                                                [field]:
                                                                                    value,
                                                                            },
                                                                        },
                                                                    }),
                                                                )
                                                            }
                                                        />
                                                    ),
                                                )}
                                                <SettingsFields
                                                    prefix={block.id}
                                                    settings={s.settings}
                                                    values={block.settings}
                                                    options={options}
                                                    media={media}
                                                    errors={errors}
                                                    errorKey={`blocks.${index}.settings`}
                                                    onChange={(name, value) =>
                                                        patch(
                                                            block.id,
                                                            (b) => ({
                                                                ...b,
                                                                settings: {
                                                                    ...b.settings,
                                                                    [name]: value,
                                                                },
                                                            }),
                                                        )
                                                    }
                                                />
                                                {s.maxItems > 0 ? (
                                                    <ItemsEditor
                                                        block={block}
                                                        schema={s}
                                                        options={options}
                                                        errors={errors}
                                                        errorKey={`blocks.${index}.items`}
                                                        onChange={(items) =>
                                                            patch(
                                                                block.id,
                                                                (b) => ({
                                                                    ...b,
                                                                    items,
                                                                }),
                                                            )
                                                        }
                                                    />
                                                ) : null}
                                            </div>
                                        ) : null}
                                    </li>
                                );
                            })}
                        </ol>
                    )}

                    {blocks.length < maxBlocks ? (
                        <div className="flex flex-col gap-3 rounded-reos-lg border border-dashed border-border p-4 sm:flex-row sm:items-end">
                            <div className="flex-1 space-y-2">
                                <Label htmlFor="add-kind">
                                    {t('website.admin.kind')}
                                </Label>
                                <select
                                    id="add-kind"
                                    value={adding}
                                    onChange={(event) =>
                                        setAdding(
                                            event.target.value as SiteBlockType,
                                        )
                                    }
                                    className="flex min-h-12 w-full rounded-reos-md border border-input bg-card px-3 text-base"
                                >
                                    {schema.map((s) => (
                                        <option key={s.type} value={s.type}>
                                            {t(
                                                `website.admin.types.${s.type}.name`,
                                            )}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <Button variant="outline" onClick={add}>
                                <Plus aria-hidden />
                                {t('website.admin.addSection')}
                            </Button>
                        </div>
                    ) : null}
                </section>
            </div>

            <div className="fixed inset-x-0 bottom-0 z-30 border-t border-border bg-background/95 backdrop-blur md:left-(--sidebar-width)">
                <div className="flex flex-wrap items-center justify-end gap-2 px-4 py-3 md:px-8">
                    {page.hasDefault ? (
                        <Button
                            variant="ghost"
                            onClick={() => replaceDraft('reset')}
                            disabled={busy}
                        >
                            <RotateCcw aria-hidden />
                            {t('website.admin.reset')}
                        </Button>
                    ) : null}
                    {page.draft ? (
                        <Button
                            variant="ghost"
                            onClick={() => replaceDraft('discard')}
                            disabled={busy}
                        >
                            <X aria-hidden />
                            {t('website.admin.discard')}
                        </Button>
                    ) : null}
                    <Button
                        variant="outline"
                        onClick={() => save(current())}
                        disabled={busy || !dirty}
                    >
                        {t('website.admin.save')}
                    </Button>
                </div>
            </div>
        </>
    );
}

/** One field in English and Spanish, side by side (stacked on phones). */
function TwoLanguages({
    id,
    label,
    help,
    max,
    value,
    errors,
    errorKey,
    field,
    onChange,
}: {
    id: string;
    label: string;
    help?: string;
    max: number;
    value: Record<SiteLanguage, string>;
    errors: Record<string, string>;
    errorKey: string;
    field?: string;
    onChange: (language: SiteLanguage, value: string) => void;
}) {
    const { t } = useTranslation();

    return (
        <fieldset className="space-y-2">
            <legend className="text-base font-semibold text-foreground">
                {label}
            </legend>
            {help ? (
                <p className="text-sm text-muted-foreground">{help}</p>
            ) : null}
            <div className="grid gap-4 md:grid-cols-2">
                {LANGUAGES.map((lang) => {
                    const key = field
                        ? `${errorKey}.${lang}.${field}`
                        : `${errorKey}.${lang}`;
                    const error = errors[key];
                    const inputId = `${id}-${lang}`;
                    const props = {
                        id: inputId,
                        value: value[lang],
                        maxLength: max,
                        lang,
                        'aria-invalid': error ? true : undefined,
                        'aria-describedby': error
                            ? `${inputId}-error`
                            : undefined,
                    };

                    return (
                        <div key={lang} className="space-y-1.5">
                            <Label
                                htmlFor={inputId}
                                className="text-sm text-muted-foreground"
                            >
                                {t(`website.admin.languages.${lang}`)}
                            </Label>
                            {max > LONG ? (
                                <Textarea
                                    {...props}
                                    rows={max > 1000 ? 8 : 3}
                                    onChange={(e) =>
                                        onChange(lang, e.target.value)
                                    }
                                />
                            ) : (
                                <Input
                                    {...props}
                                    onChange={(e) =>
                                        onChange(lang, e.target.value)
                                    }
                                />
                            )}
                            {error ? (
                                <p
                                    id={`${inputId}-error`}
                                    className="text-sm text-destructive"
                                >
                                    {error}
                                </p>
                            ) : null}
                        </div>
                    );
                })}
            </div>
        </fieldset>
    );
}

function SettingsFields({
    prefix,
    settings,
    values,
    options,
    media,
    errors,
    errorKey,
    onChange,
}: {
    prefix: string;
    settings: Settings;
    values: Record<string, string | null>;
    options: Options;
    media: Media[];
    errors: Record<string, string>;
    errorKey: string;
    onChange: (name: string, value: string | null) => void;
}) {
    const { t, i18n } = useTranslation();
    const language: SiteLanguage = i18n.language.startsWith('es') ? 'es' : 'en';
    const entries = Object.entries(settings);
    if (entries.length === 0) {
        return null;
    }
    const optionLabel = (
        kind: Exclude<Settings[string], 'href' | 'media'>,
        option: string,
    ): string =>
        ({
            icon: () => t(`website.admin.icons.${option as 'book'}`),
            visual: () => t(`website.admin.visuals.${option as 'plat'}`),
            tone: () => t(`website.admin.tones.${option as 'plain'}`),
            side: () => t(`website.admin.sides.${option as 'left'}`),
            buyer: () => t(`website.admin.buyers.${option as 'candidate'}`),
        })[kind]();

    return (
        <div className="grid gap-4 md:grid-cols-2">
            {entries.map(([name, kind]) => {
                const id = `${prefix}-${name}`;
                const error = errors[`${errorKey}.${name}`];

                return (
                    <div key={name} className="space-y-1.5">
                        <Label htmlFor={id}>
                            {t(
                                `website.admin.settingNames.${name as SettingName}`,
                            )}
                        </Label>
                        {kind === 'media' ? (
                            <select
                                id={id}
                                value={values[name] ?? ''}
                                aria-invalid={error ? true : undefined}
                                onChange={(e) =>
                                    onChange(
                                        name,
                                        e.target.value === ''
                                            ? null
                                            : e.target.value,
                                    )
                                }
                                className="flex min-h-12 w-full rounded-reos-md border border-input bg-card px-3 text-base"
                            >
                                <option value="">
                                    {t('website.admin.noPhoto')}
                                </option>
                                {media.map((m) => (
                                    <option key={m.id} value={String(m.id)}>
                                        {m.alt[language] || m.alt.en}
                                    </option>
                                ))}
                            </select>
                        ) : kind === 'href' ? (
                            <>
                                <Input
                                    id={id}
                                    value={values[name] ?? ''}
                                    placeholder="/for/agents"
                                    aria-describedby={`${id}-help${error ? ` ${id}-error` : ''}`}
                                    aria-invalid={error ? true : undefined}
                                    onChange={(e) =>
                                        onChange(
                                            name,
                                            e.target.value.trim() === ''
                                                ? null
                                                : e.target.value.trim(),
                                        )
                                    }
                                />
                                <p
                                    id={`${id}-help`}
                                    className="text-sm text-muted-foreground"
                                >
                                    {t('website.admin.hrefHelp')}
                                </p>
                            </>
                        ) : (
                            <select
                                id={id}
                                value={values[name] ?? ''}
                                aria-invalid={error ? true : undefined}
                                onChange={(e) =>
                                    onChange(
                                        name,
                                        e.target.value === ''
                                            ? null
                                            : e.target.value,
                                    )
                                }
                                className="flex min-h-12 w-full rounded-reos-md border border-input bg-card px-3 text-base"
                            >
                                {kind === 'icon' ? (
                                    <option value="">
                                        {t('website.admin.none')}
                                    </option>
                                ) : null}
                                {options[kind].map((option) => (
                                    <option key={option} value={option}>
                                        {optionLabel(kind, option)}
                                    </option>
                                ))}
                            </select>
                        )}
                        {error ? (
                            <p
                                id={`${id}-error`}
                                className="text-sm text-destructive"
                            >
                                {error}
                            </p>
                        ) : null}
                    </div>
                );
            })}
        </div>
    );
}

function ItemsEditor({
    block,
    schema,
    options,
    errors,
    errorKey,
    onChange,
}: {
    block: SiteBlock;
    schema: Schema;
    options: Options;
    errors: Record<string, string>;
    errorKey: string;
    onChange: (items: SiteItem[]) => void;
}) {
    const { t } = useTranslation();
    const items = block.items;

    const move = (index: number, by: -1 | 1) => {
        const next = [...items];
        const [item] = next.splice(index, 1);
        next.splice(index + by, 0, item);
        onChange(next);
    };
    const remove = (index: number) => {
        const before = items;
        onChange(items.filter((_, i) => i !== index));
        undoToast({
            message: t('website.admin.itemRemoved'),
            onUndo: () => onChange(before),
        });
    };
    const add = () =>
        onChange([
            ...items,
            {
                id: newId(),
                settings: emptySettings(schema.itemSettings),
                text: {
                    en: emptyWords(schema.itemWords),
                    es: emptyWords(schema.itemWords),
                },
            },
        ]);

    return (
        <fieldset className="space-y-3">
            <legend className="text-base font-semibold">
                {t('website.admin.items')}
            </legend>
            <ol className="space-y-3">
                {items.map((item, index) => (
                    <li
                        key={item.id}
                        className="space-y-4 rounded-reos-md border border-border p-4"
                    >
                        <div className="flex items-center gap-2">
                            <p className="flex-1 font-semibold">
                                {t('website.admin.item', { n: index + 1 })}
                            </p>
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label={t('website.admin.moveUp')}
                                disabled={index === 0}
                                onClick={() => move(index, -1)}
                            >
                                <ArrowUp aria-hidden />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label={t('website.admin.moveDown')}
                                disabled={index === items.length - 1}
                                onClick={() => move(index, 1)}
                            >
                                <ArrowDown aria-hidden />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label={t('website.admin.removeItem')}
                                onClick={() => remove(index)}
                            >
                                <Trash2 aria-hidden />
                            </Button>
                        </div>
                        {Object.entries(schema.itemWords).map(
                            ([field, max]) => (
                                <TwoLanguages
                                    key={field}
                                    id={`${item.id}-${field}`}
                                    label={t(
                                        `website.admin.fields.${field as FieldName}`,
                                    )}
                                    max={max}
                                    value={{
                                        en: item.text.en?.[field] ?? '',
                                        es: item.text.es?.[field] ?? '',
                                    }}
                                    errors={errors}
                                    errorKey={`${errorKey}.${index}.text`}
                                    field={field}
                                    onChange={(lang, value) =>
                                        onChange(
                                            items.map((it) =>
                                                it.id === item.id
                                                    ? {
                                                          ...it,
                                                          text: {
                                                              ...it.text,
                                                              [lang]: {
                                                                  ...it.text[
                                                                      lang
                                                                  ],
                                                                  [field]:
                                                                      value,
                                                              },
                                                          },
                                                      }
                                                    : it,
                                            ),
                                        )
                                    }
                                />
                            ),
                        )}
                        <SettingsFields
                            prefix={item.id}
                            settings={schema.itemSettings}
                            values={item.settings}
                            options={options}
                            media={[]}
                            errors={errors}
                            errorKey={`${errorKey}.${index}.settings`}
                            onChange={(name, value) =>
                                onChange(
                                    items.map((it) =>
                                        it.id === item.id
                                            ? {
                                                  ...it,
                                                  settings: {
                                                      ...it.settings,
                                                      [name]: value,
                                                  },
                                              }
                                            : it,
                                    ),
                                )
                            }
                        />
                    </li>
                ))}
            </ol>
            {items.length < schema.maxItems ? (
                <Button variant="outline" onClick={add}>
                    <Plus aria-hidden />
                    {t('website.admin.addItem')}
                </Button>
            ) : null}
        </fieldset>
    );
}
