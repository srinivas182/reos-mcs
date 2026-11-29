import type { FixListSummary, ProblemRow } from './types';

/** Realistic reports from the closed beta (B19.4), for stories and tests. */
export const reports: ProblemRow[] = [
    {
        id: '0193a6f1-7c2e-7d41-9a3b-5f1c2e4d8a01',
        kind: 'broken',
        body: 'I tapped Send for signature on the Oak Street contract and nothing happened. Tried twice.',
        status: 'new',
        severity: 'blocker',
        ease_of_use: false,
        created_at: '2026-11-29T15:12:00Z',
        reporter: {
            name: 'James Miller',
            email: 'james.miller@lonestar.example',
        },
        context: {
            surface: 'web',
            path: '/deals/42',
            title: '1418 Oak Street · Deals',
            role: 'agent',
            organisation: { id: 3, name: 'Lone Star Realty' },
            app_version: '0.19.0',
            browser: 'Mozilla/5.0 (Macintosh) Safari/17.4',
            viewport: '1440x900',
            locale: 'en',
            text_size: 'standard',
            errors: [
                'TypeError: Cannot read properties of undefined (reading "envelope")',
            ],
        },
        screenshot: true,
        duplicate_of: null,
        duplicates: 2,
        assignee: { id: 9, name: 'Ops Srini' },
        issue_url: 'https://github.com/srinivas182/reos-mcs/issues/412',
        triage_note: null,
    },
    {
        id: '0193a6f1-9b10-7a55-8c2d-3e7f9a1b2c02',
        kind: 'hard',
        body: 'No encontré dónde cambiar mi fecha de examen. La busqué en Hoy y en Yo.',
        status: 'triaged',
        severity: 'major',
        ease_of_use: true,
        created_at: '2026-11-29T13:40:00Z',
        reporter: { name: 'Sofia Reyes', email: 'sofia.reyes@example.com' },
        context: {
            surface: 'phone',
            path: '/licence-journey',
            role: 'candidate',
            organisation: { id: 5, name: 'Texas Realty School' },
            app_version: '0.19.0',
            build: '412',
            platform: 'ios',
            os: 'iOS 19.1',
            device: 'iPhone 16',
            locale: 'es',
            text_size: 'largest',
        },
        screenshot: false,
        duplicate_of: null,
        duplicates: 0,
        assignee: null,
        issue_url: null,
        triage_note:
            'Exam date lives under Licence journey › Exam. Add a link from Today.',
    },
];

export const summary: FixListSummary = {
    open_blockers: 1,
    new_today: 2,
    open: 2,
    ease: { fixed: 6, total: 10 },
    top: [
        {
            id: reports[1].id,
            body: 'No encontré dónde cambiar mi fecha de examen.',
            status: 'triaged',
            count: 4,
        },
        {
            id: '0193a6f1-aa00-7000-8000-000000000003',
            body: 'The broker approval button is below the fold on a laptop.',
            status: 'fixed',
            count: 3,
        },
    ],
};

export const assignees = [
    { id: 9, name: 'Ops Srini' },
    { id: 10, name: 'Mayura Patel' },
];
