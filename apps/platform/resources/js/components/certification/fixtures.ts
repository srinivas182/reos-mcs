import type { CertBoard, CertStep } from './types';

const passed = (step: CertStep['step'], detail: string): CertStep => ({
    step,
    outcome: 'passed',
    ms: 40,
    detail,
});

/** Realistic REOS content: Follow Up Boss on the simulator and a sandbox pilot; Dotloop waiting for its partner. */
export const board: CertBoard = {
    totals: { integrations: 15, simulator: 15, pilot: 1 },
    rows: [
        {
            id: 'follow-up-boss',
            name: 'Follow Up Boss',
            category: 'crm',
            mode: 'sandbox',
            runs: {
                simulator: {
                    id: '0190b1c2-d3e4-7f5a-8b9c-0d1e2f3a4b5c',
                    status: 'passed',
                    at: '2026-11-29T06:00:00Z',
                    by: null,
                    steps: [
                        passed('connect', 'Lone Star Realty (demo)'),
                        passed('read', 'people: 24, tasks: 9'),
                        passed('write', 'note 1042'),
                        passed('webhooks', 'signed accepted, forged refused'),
                        passed('disconnect', 'revoked'),
                    ],
                },
                sandbox: {
                    id: '0190b1c2-d3e4-7f5a-8b9c-0d1e2f3a4b5d',
                    status: 'passed',
                    at: '2026-11-29T09:30:00Z',
                    by: 'Ops Srini',
                    steps: [
                        passed(
                            'connect',
                            'RealPod pilot · Follow Up Boss sandbox',
                        ),
                        passed('read', 'people: 3, tasks: 1'),
                        passed('write', 'note 88'),
                        {
                            step: 'webhooks',
                            outcome: 'skipped',
                            ms: 0,
                            detail: 'Checked on the simulator; partner webhooks are confirmed in their review.',
                        },
                        {
                            step: 'disconnect',
                            outcome: 'skipped',
                            ms: 0,
                            detail: 'The pilot account stays connected.',
                        },
                    ],
                },
                live: null,
            },
            certified: 'pilot',
            review: {
                status: 'approved',
                reference: 'FUB-SYS-REOS',
                submitted_on: '2026-11-02',
                decided_on: '2026-11-20',
                notes: 'System registration approved.',
            },
            pilots: [
                {
                    id: 31,
                    label: 'RealPod pilot · Follow Up Boss sandbox',
                    mode: 'sandbox',
                },
            ],
        },
        {
            id: 'dotloop',
            name: 'Dotloop',
            category: 'transactions',
            mode: 'simulator',
            runs: {
                simulator: {
                    id: '0190b1c2-d3e4-7f5a-8b9c-0d1e2f3a4b5e',
                    status: 'passed',
                    at: '2026-11-29T06:00:00Z',
                    by: null,
                    steps: [
                        passed('connect', 'Dotloop (demo)'),
                        passed('read', 'loops: 6'),
                        passed('write', 'document uploaded'),
                        passed('webhooks', 'signed accepted, forged refused'),
                        passed('disconnect', 'revoked'),
                    ],
                },
                sandbox: null,
                live: null,
            },
            certified: 'simulator',
            review: {
                status: 'submitted',
                reference: null,
                submitted_on: '2026-11-25',
                decided_on: null,
                notes: 'Partner application sent.',
            },
            pilots: [],
        },
    ],
};
