export type ProblemKind = 'broken' | 'hard' | 'idea';

export type ProblemStatus =
    | 'new'
    | 'triaged'
    | 'fixing'
    | 'fixed'
    | 'wont_fix'
    | 'duplicate';

export type ProblemSeverity = 'blocker' | 'major' | 'minor';

/** What "Report a problem" sends (B19.4). */
export type ProblemDraft = {
    kind: ProblemKind;
    body: string;
    screenshot: File | null;
};

/** One report on the beta fix list. */
export type ProblemRow = {
    id: string;
    kind: ProblemKind;
    body: string;
    status: ProblemStatus;
    severity: ProblemSeverity | null;
    ease_of_use: boolean;
    created_at: string;
    reporter: { name: string | null; email: string | null };
    context: {
        surface?: 'web' | 'phone';
        path?: string;
        title?: string;
        role?: string;
        organisation?: { id: number; name: string };
        app_version?: string;
        build?: string;
        platform?: string;
        os?: string;
        device?: string;
        browser?: string;
        viewport?: string;
        locale?: string;
        text_size?: string;
        errors?: string[];
    };
    screenshot: boolean;
    duplicate_of: string | null;
    duplicates: number;
    assignee: { id: number; name: string | null } | null;
    issue_url: string | null;
    triage_note: string | null;
};

export type FixListSummary = {
    open_blockers: number;
    new_today: number;
    open: number;
    ease: { fixed: number; total: number };
    top: { id: string; body: string; status: ProblemStatus; count: number }[];
};

export type Triage = {
    severity: ProblemSeverity | null;
    status: ProblemStatus;
    ease_of_use: boolean;
    duplicate_of: string | null;
    assignee_id: number | null;
    issue_url: string | null;
    triage_note: string | null;
};

export const STATUSES: ProblemStatus[] = [
    'new',
    'triaged',
    'fixing',
    'fixed',
    'wont_fix',
    'duplicate',
];

export const SEVERITIES: ProblemSeverity[] = ['blocker', 'major', 'minor'];
