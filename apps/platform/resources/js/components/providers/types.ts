export type FieldType = 'text' | 'list' | 'yes_no';

export type JoinField = {
    key: string;
    label: string;
    type: FieldType;
    options: string[];
};

export type CategoryCard = {
    key: string;
    name: string;
    description: string | null;
    licence: {
        kind: 'nmls' | 'trec_inspector' | 'tdi' | 'business';
        label: string | null;
    };
    fields: JoinField[];
    areas_on_pro: number;
    prices: {
        basic: number | null;
        pro: number | null;
        premium: number | null;
    };
};

export type Answer = string | boolean | string[];

export type Joining = {
    category: CategoryCard | null;
    fields: Record<string, Answer>;
    missing: string[];
};

export type JoinRoutes = {
    request: string;
    category: string;
    fields: string;
};

export type StepKey =
    | 'welcome'
    | 'category'
    | 'licence'
    | 'areas'
    | 'plan'
    | 'rules';

export type LicenceRow = {
    id: number;
    kind: string;
    number: string;
    status: string;
    name_on_record: string | null;
    licence_type: string | null;
    expires_on: string | null;
    checked_via: string | null;
    review_note: string | null;
    consumer_url: string | null;
};

export type AreaRow = {
    id: number;
    kind: 'city' | 'zip' | 'radius';
    city: string | null;
    postal_code: string | null;
    radius_miles: number | null;
    agents: number;
    providers: number;
};

export type Tier = 'basic' | 'pro' | 'premium';

export type Onboarding = {
    status: string;
    hidden_reason: string | null;
    steps: { key: StepKey; done: boolean }[];
    done: number;
    joining: Joining;
    licence: {
        kind: string;
        licences: LicenceRow[];
        business: { name: string | null; address: string | null } | null;
        verified: boolean;
    };
    areas: AreaRow[];
    plans: { tier: Tier; monthly: number; areas: number }[];
    tier: string | null;
    rules: {
        version: string;
        keys: string[];
        accepted_at: string | null;
        current: boolean;
    };
};

export type OnboardingRoutes = JoinRoutes & {
    status: string;
    welcome: string;
    business: string;
    licence: string;
    areas: string;
    area: (id: number) => string;
    plan: string;
    rules: string;
};

export type ProviderCard = {
    id: number;
    name: string;
    category: string | null;
    photo_url: string | null;
    logo_url: string | null;
    bio: string | null;
    services: string[];
    specialities: string[];
    response_hours: number | null;
    resources: { title: string; url: string }[];
    sessions: { title: string; minutes: number }[];
    licence: {
        kind: string;
        number: string | null;
        verified: boolean;
        checked_at: string | null;
        via: string | null;
    };
    areas: string[];
    tier: string | null;
    live: boolean;
};

export type ComplianceIssue = {
    code: string;
    severity: 'block' | 'warn';
    phrase: string | null;
    fix: string | null;
    reason: string | null;
    citation: string;
    url: string;
    source: 'rule' | 'claude';
};

export type ProfileDraft = {
    bio: string | null;
    bio_es: string | null;
    services: string[];
    specialities: string[];
    response_hours: number | null;
    resources: { title: string; url: string }[];
    sessions: { title: string; minutes: number }[];
};

export type ProfileBuilderData = {
    draft: ProfileDraft;
    issues: ComplianceIssue[];
    published_at: string | null;
    preview: ProviderCard | null;
    /** True while the draft is blocked: the preview is the last version that passed (S23.6, B103). */
    preview_published?: boolean;
    response_choices: number[];
};

/** Agents in my areas (B16.1). */
export type AgentLevel = 'new' | 'active' | 'top';

export type RequestUsage = {
    tier: string | null;
    limit: number;
    used: number;
    left: number;
    resets_on: string;
};

export type AreaAgent = {
    id: number;
    name: string;
    brokerage: string | null;
    level: AgentLevel;
    sides: number;
    cities: string[];
    request: { id: string; status: string; sent_at: string } | null;
    can_request: boolean;
};

export type AgentsInAreaView = {
    areas: { id: number; label: string }[];
    filters: { level: AgentLevel | null; area: number | null };
    counts: Record<AgentLevel, number>;
    agents: AreaAgent[];
    usage: RequestUsage;
};

export type SentRequest = {
    id: string;
    agent: string;
    status: string;
    message: string | null;
    sent_at: string;
    expires_at: string;
};

/** The private network (B16.2). */
export type NetworkCard = {
    id: number;
    name: string;
    category: string | null;
    photo_url: string | null;
};

export type ProviderConnection = {
    id: string;
    side: 'agent' | 'provider';
    with: string;
    provider: NetworkCard;
    connected_at: string | null;
    i_shared: boolean;
    they_shared: boolean;
    contacts: { email: string | null; phone: string | null } | null;
    conversation: string | null;
    blocked: boolean;
};

export type PendingProviderRequest = {
    id: string;
    provider: NetworkCard;
    message: string | null;
    sent_at: string;
    expires_at: string;
};

export type ProviderPreferences = {
    all: boolean;
    categories: { key: string; name: string; on: boolean }[];
};

export type AgentNetwork = {
    pending: PendingProviderRequest[];
    connections: ProviderConnection[];
    preferences: ProviderPreferences;
};

/** Providers near you (B16.3). */
export type ProviderRating = { average: number | null; count: number };

export type NearProvider = {
    id: number;
    name: string;
    category: string | null;
    category_key: string | null;
    photo_url: string | null;
    licence_verified: boolean;
    areas: string[];
    response_hours: number | null;
    tier: string | null;
    rating: ProviderRating;
    near: boolean;
    connection: string | null;
};

export type NearYouData = {
    cities: string[];
    categories: { key: string; name: string; count: number }[];
    providers: NearProvider[];
};

export type ProviderNetworkInfo = {
    rating: ProviderRating;
    reviews: {
        id: string;
        rating: number;
        body: string | null;
        agent: string;
        at: string;
    }[];
    connection: { id: string; status: string } | null;
    can_connect: boolean;
    can_review: boolean;
    review_from: string | null;
    my_review: { rating: number; body: string | null } | null;
};

/** A provider's results over six months (B21.4). Never referral fees or closings (RESPA). */
export type ProviderResults = {
    since: string;
    totals: {
        sent: number;
        accepted: number;
        declined: number;
        no_answer: number;
        waiting: number;
        connected: number;
        connections: number;
        files: number;
    };
    rate: number | null;
    reply_minutes: number | null;
    rating: { average: number | null; count: number };
    months: {
        month: string;
        sent: number;
        accepted: number;
        connected: number;
    }[];
};
