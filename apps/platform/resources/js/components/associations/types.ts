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

/** What an import would do (B20.2b), before anything is kept. */
export type ImportPreview = {
    added: number;
    updated: number;
    dropped: number;
    linked: number;
    total: number;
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

export type AssociationEventRow = {
    id: string;
    title: string;
    about: string | null;
    format: string;
    starts_at: string;
    minutes: number;
    place: string | null;
    join_url: string | null;
    capacity: number | null;
    ce: {
        course_number: string;
        hours: number;
        course_code: string | null;
    } | null;
    status: string;
    going: number;
    attended: number;
    /** going, held (waiting for payment) or cancelled. */
    mine: string | null;
    /** Paid events (C21.7), in cents: null member price is free; null public price is members only. */
    price: { member: number | null; public: number | null };
    /** What this person pays; null when they can't register. */
    my_price: number | null;
    /** Where to pay while a seat is held. */
    checkout_url: string | null;
    /** The event's page to share, when anyone can register. */
    share_url: string | null;
};

export type ProgramRow = {
    id: string;
    title: string;
    about: string | null;
    audience: string;
    starts_on: string | null;
    ends_on: string | null;
    capacity: number | null;
    status: string;
    enrolled: number;
    completed: number;
    mine: string | null;
};

export type Sponsorships = {
    credits: number;
    seats: number;
    funded: boolean;
    codes: {
        code: string;
        state_code: string;
        seats: number;
        used: number;
        active: boolean;
        expires_at: string | null;
    }[];
};

export type AssociationReports = {
    members: { active: number; linked: number; sign_in_rate: number };
    ce: Record<CeState, number>;
    events: { held: number; going: number; attended: number; ce_hours: number };
    programs: { open: number; enrolled: number; completed: number };
    sponsorships: { credits: number; seats: number; codes_used: number };
};

export type MyAssociation = {
    id: number;
    name: string;
    nrds_id: string;
    events: AssociationEventRow[];
    programs: ProgramRow[];
};
