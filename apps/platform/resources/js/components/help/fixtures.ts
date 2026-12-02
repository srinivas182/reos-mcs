import type { HelpArticle, HelpSummary } from './types';

/** Help centre content for stories and tests (B20.2a). */
export const mine: HelpSummary[] = [
    {
        slug: 'today-and-contacts',
        title: 'Today and your contacts',
        summary:
            'Today shows what matters first each day: people to call, deadlines and appointments.',
        roles: ['agent', 'broker', 'mentor'],
    },
    {
        slug: 'getting-started',
        title: 'Getting started with RealPod',
        summary: 'RealPod is one place for your real estate work in Texas.',
        roles: ['all'],
    },
];

export const others: HelpSummary[] = [
    {
        slug: 'exam-prep',
        title: 'Studying for the exam',
        summary:
            'RealPod helps you study what you need, see how ready you are, and know when to book the exam.',
        roles: ['candidate'],
    },
];

export const article: HelpArticle = {
    slug: 'two-step-sign-in',
    title: 'Two-step sign-in',
    summary:
        'Two-step sign-in asks for a code from an authenticator app, or a passkey, after your password.',
    roles: ['all'],
    blocks: [
        { type: 'heading', text: 'Turning it on' },
        {
            type: 'list',
            ordered: true,
            items: [
                [
                    { text: 'On the RealPod website, open ', bold: false },
                    { text: 'Settings › Security', bold: true },
                    { text: '.', bold: false },
                ],
                [
                    {
                        text: 'Scan the code with an authenticator app.',
                        bold: false,
                    },
                ],
            ],
        },
        {
            type: 'paragraph',
            runs: [{ text: 'It takes about a minute.', bold: false }],
        },
    ],
    related: [mine[1]],
};
