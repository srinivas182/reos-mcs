/**
 * The public website's pages and sections (S22, ADR 0114), as the server
 * sends them. Words come in English and Spanish; the page shows the
 * visitor's language and falls back to English for anything left empty.
 */
export type SiteLanguage = 'en' | 'es';

export type SiteWords = Record<string, string>;

export type SiteText = { en: SiteWords; es: SiteWords };

export type SiteItem = {
    id: string;
    settings: Record<string, string | null>;
    text: SiteText;
};

export type SiteBlockType =
    | 'hero'
    | 'path'
    | 'features'
    | 'showcase'
    | 'stats'
    | 'packages'
    | 'faq'
    | 'cta'
    | 'app'
    | 'text'
    | 'contact';

export type SiteBlock = {
    id: string;
    type: SiteBlockType;
    hidden: boolean;
    settings: Record<string, string | null>;
    text: SiteText;
    items: SiteItem[];
};

export type SitePlan = {
    id: number;
    product: string;
    description: string | null;
    includes: string[];
    interval: 'once' | 'month' | 'year';
    amount: number;
    charge: number | null;
};

export type SitePageMeta = {
    slug: string;
    kind: string;
    title: Partial<Record<SiteLanguage, string>>;
    description: Partial<Record<SiteLanguage, string>>;
};

export type SiteVisual =
    | 'plat'
    | 'lesson'
    | 'readiness'
    | 'compliance'
    | 'today'
    | 'approvals'
    | 'recruiting'
    | 'classes'
    | 'events'
    | 'directory'
    | 'none';

export type SiteTone = 'plain' | 'blueprint' | 'ink';

/** An uploaded photo from the media library (A22.3), as a section shows it. */
export type SiteMedia = {
    id: number;
    url: string;
    alt: Record<SiteLanguage, string>;
    width: number;
    height: number;
};
