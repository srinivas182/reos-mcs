import type {
    OutlineUnit,
    QuizOptions,
    StudioLesson,
    StudioVideoSettings,
} from './types';

/** Realistic course studio data: RealPod's Texas exam prep (S23.23). */
export const studioVideo: StudioVideoSettings = {
    vendor: 'heygen',
    live: true,
    cost_per_minute: 3.5,
    languages: 2,
};

export const studioQuiz: QuizOptions = {
    topics: [
        'agency',
        'contracts',
        'finance',
        'math',
        'ownership',
        'state_rules',
    ],
    portions: ['national', 'state'],
    difficulties: ['easy', 'medium', 'hard'],
};

const lesson = (
    id: number,
    title: string,
    status: OutlineUnit['lessons'][number]['status'],
    state: OutlineUnit['lessons'][number]['video']['state'],
    extra: Partial<OutlineUnit['lessons'][number]> = {},
): OutlineUnit['lessons'][number] => ({
    id,
    title,
    status,
    ai: state !== 'none',
    flags: 0,
    lines: { approved: 12, total: 12 },
    to_review: 0,
    video: {
        state,
        seconds: state === 'ready' ? 142 : null,
        estimate: 236,
    },
    ...extra,
});

export const studioOutline: OutlineUnit[] = [
    {
        id: 1,
        title: 'N8 Real Estate Math',
        lessons: [
            lesson(
                11,
                'N8.1 The one method: Part ÷ Whole = Rate',
                'approved',
                'ready',
            ),
            lesson(12, 'N8.2 Area and measurement', 'approved', 'making'),
            lesson(
                13,
                'N8.3 Commissions and splits',
                'approved',
                'placeholder',
            ),
            lesson(
                14,
                'N8.4 Loans: LTV, points and interest',
                'approved',
                'review',
            ),
        ],
    },
    {
        id: 2,
        title: 'T4 Agency and Brokerage in Texas',
        lessons: [
            lesson(
                21,
                'T4.1 The IABS and saying who you represent',
                'approved',
                'placeholder',
            ),
            lesson(
                22,
                'T4.2 Written agreements before showing (SB 1968)',
                'in_review',
                'placeholder',
                {
                    lines: { approved: 4, total: 12 },
                    to_review: 13,
                },
            ),
            lesson(
                23,
                'T4.3 Intermediary practice and appointments',
                'draft',
                'none',
                {
                    ai: false,
                    lines: { approved: 0, total: 0 },
                },
            ),
        ],
    },
];

export const studioLesson: StudioLesson = {
    lesson: {
        id: 22,
        title: 'T4.2 Written agreements before showing (SB 1968)',
        status: 'in_review',
        course: { id: 5, title: 'Texas Sales Agent Exam Prep' },
    },
    version: {
        id: 90,
        version: 1,
        status: 'ready',
        review_state: 'in_review',
        review_note: null,
        vendor: 'heygen',
        credits: 0,
    },
    versions: [
        {
            version: 1,
            status: 'ready',
            review_state: 'in_review',
            created_at: '2027-01-01T10:00:00Z',
        },
    ],
    lines: [
        {
            n: 0,
            en: "The Garcias want to see three homes on Saturday. Under the 2026 rules, Ana can't show them a single home until they sign a written agreement with her.",
            es: 'Los García quieren ver tres casas el sábado. Con las reglas de 2026, Ana no puede mostrarles ni una casa hasta que firmen un acuerdo por escrito con ella.',
            source: 'T4.2 Written agreements before showing (SB 1968)',
            page: null,
            status: 'approved',
            rerecord: false,
            suggestion: null,
            comments: [],
            flags: [],
        },
        {
            n: 1,
            en: 'Since January 1, 2026, a license holder working with a buyer of residential property must have a written agreement before showing any residential property.',
            es: 'Desde el 1 de enero de 2026, el titular de licencia que trabaja con un comprador de propiedad residencial debe tener un acuerdo por escrito antes de mostrar cualquier propiedad residencial.',
            source: 'T4.2 Written agreements before showing (SB 1968)',
            page: null,
            status: 'to_review',
            rerecord: false,
            suggestion: null,
            comments: [],
            flags: [],
        },
    ],
    videos: [
        {
            language: 'en',
            status: 'ready',
            simulated: true,
            seconds: 120,
            url: null,
        },
        {
            language: 'es',
            status: 'ready',
            simulated: true,
            seconds: 126,
            url: null,
        },
    ],
    items: [
        {
            id: 301,
            kind: 'flashcard',
            after_line: null,
            status: 'to_review',
            content: {
                en: {
                    front: 'Showing-only agreement limits',
                    back: 'Non-exclusive, no more than 14 days',
                },
                es: {
                    front: 'Límites del acuerdo solo de visita',
                    back: 'No exclusivo, 14 días como máximo',
                },
            },
        },
    ],
    questions: [
        {
            id: 401,
            course: 'Texas Sales Agent Exam Prep',
            lesson: 'T4.2 Written agreements before showing (SB 1968)',
            topic: 'state_rules',
            difficulty: 'medium',
            portion: 'state',
            status: 'to_review',
            source: 'TREC, What Changes in 2026 About Buyer/Tenant Representation in Texas',
            en: {
                prompt: 'Under SB 1968, when must a license holder have a written agreement with a residential buyer?',
                options: [
                    'At closing',
                    'Before showing any residential property',
                    'Within 14 days of the first showing',
                    'Only if the buyer asks',
                ],
                explanation:
                    'Since January 1, 2026, the written agreement must be in place before showing residential property.',
            },
            es: {
                prompt: 'Según SB 1968, ¿cuándo debe tener un titular de licencia un acuerdo por escrito con un comprador residencial?',
                options: [
                    'Al cierre',
                    'Antes de mostrar cualquier propiedad residencial',
                    'Dentro de 14 días de la primera visita',
                    'Solo si el comprador lo pide',
                ],
                explanation:
                    'Desde el 1 de enero de 2026, el acuerdo debe existir antes de mostrar una propiedad residencial.',
            },
            correct: 1,
        },
    ],
    blockers: [
        { text: '8 lines still to approve' },
        { text: '2 check-ins or flashcards to review' },
    ],
    pending_rerecord: 0,
    video: { state: 'placeholder', seconds: 126, estimate: 236 },
};
