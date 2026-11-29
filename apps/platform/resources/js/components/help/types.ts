/** Help centre articles (B20.2a), as the server sends them. */
export type HelpRun = { text: string; bold: boolean };

export type HelpBlock =
    | { type: 'heading'; text: string }
    | { type: 'paragraph'; runs: HelpRun[] }
    | { type: 'list'; ordered: boolean; items: HelpRun[][] };

export type HelpSummary = {
    slug: string;
    title: string;
    summary: string;
    roles: string[];
};

export type HelpArticle = HelpSummary & {
    blocks: HelpBlock[];
    related: HelpSummary[];
};
