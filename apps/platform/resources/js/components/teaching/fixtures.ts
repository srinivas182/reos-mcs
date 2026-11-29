import type { Insights, Reviews, StudentRow } from './types';

/** Realistic REOS content for stories and tests (Texas Realty School, Dr. Rachel Hughes). */
export const students: StudentRow[] = [
    {
        id: 1,
        name: 'Dana Brooks',
        courses: [
            {
                id: 10,
                title: 'Principles of Real Estate II',
                percent: 35,
                completed: false,
            },
        ],
        last_active: '2026-11-15T18:20:00Z',
        practice: 58,
        at_risk: true,
        reasons: ['inactive', 'low_practice'],
    },
    {
        id: 2,
        name: 'James Carter',
        courses: [
            {
                id: 10,
                title: 'Principles of Real Estate II',
                percent: 82,
                completed: false,
            },
            { id: 11, title: 'Law of Agency', percent: 100, completed: true },
        ],
        last_active: '2026-11-28T14:05:00Z',
        practice: 81,
        at_risk: false,
        reasons: [],
    },
];

export const insights: Insights = {
    students: 24,
    answers: 612,
    topics: [
        {
            topic: 'math',
            missed: 61,
            answered: 140,
            students: 15,
            lesson: { id: 301, title: 'Proration at closing' },
        },
        {
            topic: 'agency',
            missed: 38,
            answered: 150,
            students: 11,
            lesson: { id: 302, title: 'Intermediary and appointments' },
        },
        {
            topic: 'contracts',
            missed: 22,
            answered: 130,
            students: 9,
            lesson: null,
        },
    ],
    questions: [
        {
            id: 9001,
            topic: 'math',
            question:
                'A buyer closes on June 20. The seller paid $4,380 in annual taxes. Using a 365-day year, what is the seller’s credit to the buyer?',
            missed: 14,
            answered: 22,
        },
        {
            id: 9002,
            topic: 'agency',
            question:
                'Under TREC rules, when may a broker appoint associates to each party in an intermediary transaction?',
            missed: 11,
            answered: 19,
        },
    ],
    lessons: [
        {
            id: 301,
            title: 'Proration at closing',
            course: 'Principles of Real Estate II',
        },
        {
            id: 302,
            title: 'Intermediary and appointments',
            course: 'Law of Agency',
        },
    ],
};

export const reviews: Reviews = {
    average: 4.7,
    count: 3,
    stars: { 5: 2, 4: 1, 3: 0, 2: 0, 1: 0 },
    reviews: [
        {
            uuid: '0b8f6a5e-1c2d-4e3f-8a9b-0c1d2e3f4a5b',
            student: 'Ava Martinez',
            rating: 5,
            tags: ['clear', 'helpful'],
            comment:
                'The proration walkthrough finally made it click. Thank you!',
            topic: 'Real estate math',
            rated_at: '2026-11-26T20:00:00Z',
            reply: null,
            replied_at: null,
        },
        {
            uuid: '1c9a7b6f-2d3e-4f5a-9b0c-1d2e3f4a5b6c',
            student: 'Marcus Lee',
            rating: 4,
            tags: ['clear'],
            comment: 'Great session; a few more practice questions would help.',
            topic: 'Agency',
            rated_at: '2026-11-22T17:30:00Z',
            reply: 'Thanks, Marcus. I added ten agency questions to your plan.',
            replied_at: '2026-11-23T09:00:00Z',
        },
    ],
};
