/** Daily goals, points and rewards (A13.3a), as the pages and API send them. */
export type GoalKey = 'conversations' | 'ce_lesson' | 'follow_ups' | 'post';
export type Mode = 'launch' | 'grow' | 'lead' | 'own';

export type GoalRow = {
    key: GoalKey;
    done: number;
    target: number;
    points: number;
    met: boolean;
    bonus: number;
};

export type Today = {
    day: string;
    mode: string;
    goals: GoalRow[];
    points_today: number;
    bonus_today: number;
    all_done: boolean;
    all_done_points: number;
    streak: number;
    best_streak: number;
    balance: number;
    campaigns: {
        id: string;
        title: string;
        goal: string;
        multiplier: number;
        ends_on: string;
    }[];
};

export type RewardOption = {
    price: number;
    kind: 'credit_pack' | 'plan';
    name: string;
    points: number;
    credits: number | null;
    interval: 'once' | 'month' | 'year';
    affordable: boolean;
};

export type HistoryRow = {
    reason: string;
    points: number;
    memo: string | null;
    at: string;
};

export type RewardsSummary = {
    balance: number;
    value_cents: number;
    options: RewardOption[];
    history: HistoryRow[];
};

export type Campaign = {
    id: string;
    title: string;
    goal: string;
    multiplier: number;
    starts_on: string;
    ends_on: string;
    budget: number;
    spent: number;
    planned_ends_on?: string | null;
    planned_budget?: number | null;
    active: boolean;
    closed: boolean;
    /** The team it's for (B21.5); null for the whole brokerage. */
    team: string | null;
};

/** A team a broker can aim a campaign at (B21.5). */
export type TeamOption = { id: number; name: string };

/** One line of a points statement (B21.5): a campaign, or one mentor's sessions. */
export type StatementLine = {
    kind: string;
    label: string;
    team: string | null;
    count: number;
    points: number;
};

export type StatementTotals = {
    campaign_points: number;
    session_points: number;
    total_points: number;
    lines: StatementLine[];
};

/** A closed month (B21.5). */
export type PointsStatementRow = StatementTotals & {
    id: string;
    month: string;
    status: string;
    closed_at: string;
    paid_at: string | null;
    payment_note: string | null;
};

/** What the brokerage owes for points, this month so far, and past months. */
export type PointsStatements = {
    owed: number;
    current: StatementTotals & { month: string };
    statements: PointsStatementRow[];
};

export type ModeTargets = Record<
    Mode,
    { targets: Record<GoalKey, number>; own: boolean }
>;

export type Rates = {
    points: Record<GoalKey, number>;
    all_done: number;
    daily_cap: number;
    targets: Record<Mode, Record<GoalKey, number>>;
};
