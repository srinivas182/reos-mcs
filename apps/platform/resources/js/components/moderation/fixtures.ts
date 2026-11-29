import type { ModerationRow, ProviderReviews } from './types';

/** Realistic REOS content for stories and tests. */
export const waiting: ModerationRow[] = [
    {
        kind: 'provider_review',
        id: '0190a1b2-c3d4-7e5f-8a9b-0c1d2e3f4a5b',
        about: 'Lone Star Home Inspections',
        author: 'Ava M.',
        rating: 1,
        text: 'Call me at 512-555-0199 for the real story.',
        reason: 'Shares a phone number and isn’t about the inspection.',
        reported_at: '2026-11-27T15:00:00Z',
        decision: null,
        note: null,
        decided_at: null,
    },
    {
        kind: 'agent_feedback',
        id: '0190a1b2-c3d4-7e5f-8a9b-0c1d2e3f4a5c',
        about: 'Marcus Lee',
        author: 'Priya Shah',
        rating: 2.3,
        text: 'Slow to send the amendment.',
        reason: 'The delay was the lender’s, not mine.',
        reported_at: '2026-11-28T10:30:00Z',
        decision: null,
        note: null,
        decided_at: null,
    },
];

export const decided: ModerationRow[] = [
    {
        kind: 'provider_review',
        id: '0190a1b2-c3d4-7e5f-8a9b-0c1d2e3f4a5d',
        about: 'Hill Country Title',
        author: 'James C.',
        rating: 2,
        text: 'Closing ran 40 minutes late.',
        reason: 'Unfair.',
        reported_at: '2026-11-20T15:00:00Z',
        decision: 'kept',
        note: 'It describes the agent’s own experience and follows the rules.',
        decided_at: '2026-11-21T09:00:00Z',
    },
];

export const providerReviews: ProviderReviews = {
    average: 4.5,
    count: 2,
    reviews: [
        {
            id: '0190a1b2-c3d4-7e5f-8a9b-0c1d2e3f4a60',
            rating: 5,
            body: 'Thorough report the same day, with photos my buyers understood.',
            agent: 'Ava M.',
            at: '2026-11-25T18:00:00Z',
            reported: false,
            decision: null,
        },
        {
            id: '0190a1b2-c3d4-7e5f-8a9b-0c1d2e3f4a61',
            rating: 4,
            body: 'Good work, but rescheduled once.',
            agent: 'Marcus L.',
            at: '2026-11-18T18:00:00Z',
            reported: true,
            decision: null,
        },
    ],
};
