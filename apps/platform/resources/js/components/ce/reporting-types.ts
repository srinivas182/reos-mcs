/** CE reporting to TREC (A11.3): what `CeReporting::overview()` sends. */
export type ReadyRow = {
    completion: number;
    student: string;
    licence: string | null;
    course: string;
    course_number: string | null;
    hours: number;
    completed_on: string;
    problem: 'no_licence' | 'no_approval' | null;
    rejected: string | null;
    /** A corrected licence number is saved (A18.2). */
    fixed?: boolean;
    /** When the school asked the student to check their licence. */
    asked_at?: string | null;
    /** Days since the student finished. */
    waiting_days?: number;
    /** The student's license had expired by today. */
    licence_expired?: boolean;
};

export type ReportStatus = 'pending_upload' | 'submitted' | 'reported';
export type LineStatus = 'included' | 'reported' | 'rejected';

export type ReportSummary = {
    id: string;
    from_on: string;
    to_on: string;
    method: 'file' | 'reos';
    status: ReportStatus;
    reference: string | null;
    /** TREC's answer for a batch REOS submitted (A18.2). */
    trec_status?: 'accepted' | 'partly_rejected' | 'rejected' | null;
    trec_checked_at?: string | null;
    count: number;
    reported: number;
    rejected: number;
    created_by: string | null;
    created_at: string | null;
    lines: {
        completion: number;
        student: string;
        course: string;
        status: LineStatus;
        reason: string | null;
    }[];
};

export type Reporting = {
    ready: ReadyRow[];
    rejected: ReadyRow[];
    reports: ReportSummary[];
    reos: 'available' | 'simulated' | 'unavailable' | 'needs_authority';
};
