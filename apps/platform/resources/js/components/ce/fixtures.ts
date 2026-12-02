import type { Certificate, Wallet } from './types';

/** James Miller's Texas licence: 7 of 18 hours, one outside course self-reported, renewal in January. */
export function wallet(overrides: Partial<Wallet> = {}): Wallet {
    return {
        licence: {
            id: 1,
            state_code: 'TX',
            state_name: 'Texas',
            number: '0798765',
            type: 'sales_agent',
            status: 'active',
            expires_on: '2027-01-15',
            sponsor_name: 'Linda Park',
        },
        ce: {
            state: 'TX',
            due_on: '2027-01-15',
            period_start: '2025-01-15',
            days_left: 52,
            first_renewal: false,
            hours_required: 18,
            hours_done: 7,
            hours_left: 11,
            complete: false,
            parts: [
                {
                    code: 'legal_update_1',
                    title: 'Legal Update I: Laws, Rules and Forms',
                    kind: 'mandatory',
                    hours: 4,
                    hours_done: 4,
                    done: true,
                },
                {
                    code: 'legal_update_2',
                    title: 'Legal Update II: Agency, Ethics and Hot Topics',
                    kind: 'mandatory',
                    hours: 4,
                    hours_done: 0,
                    done: false,
                },
                {
                    code: 'contracts',
                    title: 'Real estate contracts',
                    kind: 'mandatory',
                    hours: 3,
                    hours_done: 0,
                    done: false,
                },
                {
                    code: 'electives',
                    title: 'Electives',
                    kind: 'elective',
                    hours: 7,
                    hours_done: 3,
                    done: false,
                },
            ],
            deferral: { fee_usd: 200, days: 60 },
            sources: [],
        },
        completions: [
            {
                id: 2,
                title: 'Negotiation essentials',
                hours: 3,
                completed_on: '2026-10-02',
                provider: 'Champions School',
                course_code: null,
                status: 'self_reported',
                certificate: true,
                reporting: null,
            },
            {
                id: 1,
                title: 'Legal Update I',
                hours: 4,
                completed_on: '2026-03-01',
                provider: 'RealPod',
                course_code: 'legal_update_1',
                status: 'reos_reported',
                certificate: false,
                reporting: {
                    status: 'reported',
                    reference: 'CE-2026-118844',
                    reason: null,
                    steps: [
                        { code: 'completed', state: 'done' },
                        { code: 'final_passed', state: 'done' },
                        { code: 'reported', state: 'done' },
                        { code: 'member_record', state: 'not_connected' },
                        { code: 'certificate', state: 'done' },
                    ],
                },
            },
        ],
        trec: {
            mce: 'outstanding',
            education: 'none',
            checked_at: '2026-11-24T11:30:00Z',
        },
        renewal: {
            due_on: '2027-01-15',
            ready: false,
            renewed_at: null,
            confirmed_at: null,
            renewed_until: null,
            steps: [
                {
                    code: 'ce_reported',
                    title: 'CE reported',
                    detail: 'Finish your CE at least 10 days before your license expires.',
                    url: 'https://trec.texas.gov/',
                    done: false,
                },
                {
                    code: 'sponsor',
                    title: 'Sponsoring broker',
                    detail: 'An active sales agent license needs a sponsoring broker on your TREC record.',
                    url: 'https://www.trec.texas.gov/apps/license-holder-search/',
                    done: true,
                },
                {
                    code: 'renew',
                    title: 'Renew with TREC',
                    detail: 'Renew in REALM once you have the renewal notice.',
                    url: 'https://aca-prod.accela.com/TREC/Default.aspx',
                    done: false,
                },
                {
                    code: 'confirm',
                    title: 'Confirmed',
                    detail: "RealPod checks TREC's record each night.",
                    url: null,
                    done: false,
                },
            ],
        },
        buy: {
            price: 7,
            product: 'Agent Core',
            amount: 2900,
            interval: 'month',
        },
        unlocked: false,
        ...overrides,
    };
}

/** James's Legal Update I certificate, reported to TREC. */
export function certificate(overrides: Partial<Certificate> = {}): Certificate {
    return {
        id: 1,
        holder: 'James Miller',
        licence: '0798765',
        state_code: 'TX',
        title: 'Legal Update I',
        hours: 4,
        completed_on: '2026-03-01',
        provider: 'Texas Realty School',
        course_number: '40123',
        status: 'reos_reported',
        issued: true,
        reporting: wallet().completions[1]?.reporting ?? null,
        ...overrides,
    };
}
