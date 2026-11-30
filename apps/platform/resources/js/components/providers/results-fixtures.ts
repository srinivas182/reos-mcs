import type { ProviderResults } from './types';

/** Tina Brooks (Brooks Closings) from June to November 2026 (B21.4). */
export const brooksResults: ProviderResults = {
    since: '2026-06-01',
    totals: {
        sent: 24,
        accepted: 14,
        declined: 3,
        no_answer: 5,
        waiting: 2,
        connected: 6,
        connections: 19,
        files: 11,
    },
    rate: 64,
    reply_minutes: 38,
    rating: { average: 4.8, count: 9 },
    months: [
        { month: '2026-06', sent: 2, accepted: 1, connected: 0 },
        { month: '2026-07', sent: 4, accepted: 2, connected: 1 },
        { month: '2026-08', sent: 5, accepted: 3, connected: 1 },
        { month: '2026-09', sent: 3, accepted: 2, connected: 2 },
        { month: '2026-10', sent: 6, accepted: 4, connected: 1 },
        { month: '2026-11', sent: 4, accepted: 2, connected: 1 },
    ],
};
