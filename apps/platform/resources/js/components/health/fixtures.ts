import type { HealthBoard } from './types';

/** Realistic REOS content: SkySlope paused by REOS, Follow Up Boss failing its checks. */
export const health: HealthBoard = {
    services: {
        ok: true,
        checked_at: '2026-11-29T15:04:00Z',
        parts: {
            database: { ok: true, ms: 3 },
            cache: { ok: true, ms: 1 },
            queue: { ok: true, ms: 2 },
            storage: { ok: true, ms: 18 },
        },
        uptime_day: 100,
        uptime_month: 99.98,
    },
    queues: {
        waiting: [
            { queue: 'default', size: 4 },
            { queue: 'billing', size: 0 },
            { queue: 'content', size: 12 },
            { queue: 'connections', size: 31 },
        ],
        failed: 2,
        failed_jobs: [
            {
                id: '6f1c2a4e-1b2c-4d5e-8f90-1a2b3c4d5e6f',
                job: 'SyncConnection',
                queue: 'connections',
                failed_at: '2026-12-19T08:35:00Z',
                error: 'RuntimeException: Follow Up Boss answered 503 Service Unavailable',
            },
            {
                id: '7a2d3b5f-2c3d-4e6f-9a01-2b3c4d5e6f70',
                job: 'ReviewContract',
                queue: 'content',
                failed_at: '2026-12-19T07:10:00Z',
                error: 'RuntimeException: The PDF has no text RealPod can read',
            },
        ],
    },
    errors: { requests: 48210, errors: 96, rate: 0.2 },
    integrations: [
        {
            id: 'skyslope',
            name: 'SkySlope',
            category: 'transactions',
            mode: 'live',
            paused: 'kill_switch',
            last_check: {
                outcome: 'passed',
                environment: 'live',
                at: '2026-11-29T14:00:00Z',
                message: 'Connected.',
            },
            failures: 0,
            connections: 38,
            demand: 0,
        },
        {
            id: 'follow-up-boss',
            name: 'Follow Up Boss',
            category: 'crm',
            mode: 'sandbox',
            paused: null,
            last_check: {
                outcome: 'failed',
                environment: 'sandbox',
                at: '2026-11-29T14:30:00Z',
                message: 'The vendor rejected the key.',
            },
            failures: 2,
            connections: 12,
            demand: 5,
        },
        {
            id: 'google-calendar',
            name: 'Google Calendar',
            category: 'calendar',
            mode: 'live',
            paused: null,
            last_check: null,
            failures: 0,
            connections: 214,
            demand: 0,
        },
    ],
    alerts: [
        {
            id: 7,
            kind: 'integration',
            subject: 'skyslope',
            detail: null,
            opened_at: '2026-11-29T14:55:00Z',
            resolved_at: null,
        },
        {
            id: 6,
            kind: 'queue',
            subject: 'connections',
            detail: '612',
            opened_at: '2026-11-29T09:10:00Z',
            resolved_at: '2026-11-29T09:24:00Z',
        },
    ],
    live: { paused: ['skyslope'], changed_at: '2026-11-29T14:55:00Z', ttl: 30 },
};
