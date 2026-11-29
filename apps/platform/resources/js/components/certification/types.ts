/** Integration certification (B18.3). */
export type CertLevel = 'simulator' | 'sandbox' | 'live';

export type CertStep = {
    step: 'connect' | 'read' | 'write' | 'webhooks' | 'disconnect';
    outcome: 'passed' | 'failed' | 'skipped';
    ms: number;
    detail: string | null;
};

export type CertRun = {
    id: string;
    status: 'passed' | 'failed';
    at: string | null;
    steps: CertStep[];
    by: string | null;
};

export type ReviewStatus =
    | 'not_needed'
    | 'not_started'
    | 'submitted'
    | 'in_review'
    | 'changes_requested'
    | 'approved';

export type CertRow = {
    id: string;
    name: string;
    category: string;
    mode: string;
    runs: Record<CertLevel, CertRun | null>;
    certified: 'pilot' | 'simulator' | null;
    review: {
        status: ReviewStatus;
        reference: string | null;
        submitted_on: string | null;
        decided_on: string | null;
        notes: string | null;
    };
    pilots: { id: number; label: string | null; mode: string }[];
};

export type CertBoard = {
    rows: CertRow[];
    totals: { integrations: number; simulator: number; pilot: number };
};
