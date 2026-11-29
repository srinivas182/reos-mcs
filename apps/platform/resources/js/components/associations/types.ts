/** Association members (A18.1a): synced from the membership system, and their CE. */
export type MemberRow = {
    id: number;
    nrds_id: string;
    name: string;
    email: string | null;
    member_type: string;
    status: string;
    local_association: string | null;
    office_name: string | null;
    linked: boolean;
    synced_at: string;
};

export type SyncRun = {
    source: string;
    status: string;
    added: number;
    updated: number;
    dropped: number;
    linked: number;
    error?: string | null;
    at?: string;
};

export type MembersBoard = {
    counts: {
        active: number;
        suspended: number;
        dropped: number;
        linked: number;
        unlinked: number;
    };
    last_sync: (SyncRun & { error: string | null; at: string }) | null;
    members: MemberRow[];
    total: number;
    mode: string;
};

export type CeState =
    | 'done'
    | 'on_track'
    | 'behind'
    | 'overdue'
    | 'no_licence'
    | 'not_linked';

export type CeRow = {
    id: number;
    nrds_id: string;
    name: string;
    office_name: string | null;
    ce: string;
    hours_done: number;
    hours_required: number;
    due_on: string | null;
    days_left: number | null;
    nudged_at: string | null;
};

export type MemberCe = { counts: Record<CeState, number>; members: CeRow[] };
