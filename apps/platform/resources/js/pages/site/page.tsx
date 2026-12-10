import { Head, usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { Button } from '@/components/ui/button';
import { SiteBlockView } from '@/components/site/site-blocks';
import { SiteVisitContext } from '@/components/site/site-words';
import { liveStateWording } from '@/lib/live-states';
import type {
    SiteBlock,
    SiteMedia,
    SitePageMeta,
    SitePlan,
} from '@/types/site';

type Props = {
    page: SitePageMeta;
    blocks: SiteBlock[];
    /** Live prices for each Packages section, by section id. */
    plans: Record<string, SitePlan[]>;
    /** Uploaded photos the sections show, by id (A22.3). */
    media?: Record<string, SiteMedia>;
    /**
     * Set when a super admin previews a draft from the website builder (A22.2).
     * Not "preview": that shared prop is the preview server's banner (P7.0).
     */
    draftPreview?: { back: string };
};

/**
 * A page of the public website on realpod.app (web journey screen 1 and the
 * pages around it, S22): home, each audience's landing page, about, pricing
 * and contact, each built from sections in the website builder.
 */
export default function SitePage({
    page,
    blocks,
    plans,
    media,
    draftPreview,
}: Props) {
    const { t, i18n } = useTranslation();
    const { liveStates, flash } = usePage().props;
    const states = liveStateWording(liveStates ?? [], i18n.language);
    const language = i18n.language.startsWith('es') ? 'es' : 'en';
    const title = page.title[language] || page.title.en || '';
    const description = page.description[language] || page.description.en || '';

    return (
        <>
            <Head title={title}>
                <meta name="description" content={description} />
                <meta property="og:title" content={title} />
                <meta property="og:description" content={description} />
            </Head>
            {draftPreview ? (
                <div
                    role="status"
                    className="sticky top-0 z-50 flex flex-wrap items-center justify-center gap-3 bg-reos-site-ink px-4 py-3 text-reos-on-site-ink"
                >
                    <span className="font-semibold">
                        {t('website.admin.previewBanner')}
                    </span>
                    <Button asChild size="sm" variant="secondary">
                        <a href={draftPreview.back}>
                            {t('website.admin.previewBack')}
                        </a>
                    </Button>
                </div>
            ) : null}
            <SiteVisitContext
                value={{
                    state:
                        states.single ??
                        (states.count > 0 ? states.list : 'Texas'),
                    contactSent: Boolean(flash?.contactSent),
                    media: media ?? {},
                }}
            >
                {blocks.map((block, index) => (
                    <SiteBlockView
                        key={block.id}
                        block={block}
                        plans={plans[block.id] ?? []}
                        first={index === 0}
                    />
                ))}
            </SiteVisitContext>
        </>
    );
}
