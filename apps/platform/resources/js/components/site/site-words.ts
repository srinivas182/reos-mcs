import { createContext, useContext } from 'react';
import { useTranslation } from 'react-i18next';
import type { SiteMedia, SiteText, SiteWords } from '@/types/site';

/**
 * What every section on a website page needs to know about the visit: the
 * live state (for "{state}" in the words) and whether the contact form was
 * just sent. The page provides it; stories use the defaults.
 */
export type SiteVisit = {
    state: string;
    contactSent: boolean;
    /** Uploaded photos the page's sections show, by id (A22.3). */
    media?: Record<string, SiteMedia>;
};

export const SiteVisitContext = createContext<SiteVisit>({
    state: 'Texas',
    contactSent: false,
});

export function useSiteVisit(): SiteVisit {
    return useContext(SiteVisitContext);
}

/**
 * Words for the visitor's language, falling back to English field by field,
 * with "{state}" replaced by the live state (or "Texas and Florida" once
 * several are live). Site words are plain text written in the builder.
 */
export function useSiteWords(): (text: SiteText) => SiteWords {
    const { i18n } = useTranslation();
    const { state } = useSiteVisit();
    const language = i18n.language.startsWith('es') ? 'es' : 'en';

    return (text) => {
        const chosen = text[language] ?? {};
        const english = text.en ?? {};
        const out: SiteWords = {};
        for (const key of new Set([
            ...Object.keys(english),
            ...Object.keys(chosen),
        ])) {
            const value = chosen[key] || english[key] || '';
            out[key] = value.replaceAll('{state}', state);
        }

        return out;
    };
}
