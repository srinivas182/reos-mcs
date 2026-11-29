/** Moderation (B18.1a): reported provider reviews and agent feedback. */
export type ModerationRow = {
    kind: 'provider_review' | 'agent_feedback';
    id: string;
    about: string;
    author: string;
    rating: number;
    text: string | null;
    reason: string | null;
    reported_at: string | null;
    decision: 'kept' | 'removed' | null;
    note: string | null;
    decided_at: string | null;
};

export type Decision = { decision: 'keep' | 'remove'; note: string };

export type ProviderReviewRow = {
    id: string;
    rating: number;
    body: string | null;
    agent: string;
    at: string | null;
    reported: boolean;
    decision: 'kept' | 'removed' | null;
};

export type ProviderReviews = {
    average: number | null;
    count: number;
    reviews: ProviderReviewRow[];
};
