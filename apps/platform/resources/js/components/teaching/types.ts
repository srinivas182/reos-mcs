/** Teaching (A18.3): the instructor's students, insights and session reviews. */
export type TopicKey =
    | 'agency'
    | 'contracts'
    | 'math'
    | 'ownership'
    | 'finance'
    | 'state_rules';

export type StudentRow = {
    id: number;
    name: string;
    courses: {
        id: number;
        title: string;
        percent: number;
        completed: boolean;
    }[];
    last_active: string | null;
    practice: number | null;
    at_risk: boolean;
    reasons: ('inactive' | 'low_practice')[];
};

export type TopicRow = {
    topic: TopicKey;
    missed: number;
    answered: number;
    students: number;
    lesson: { id: number; title: string } | null;
};

export type Insights = {
    students: number;
    answers: number;
    topics: TopicRow[];
    questions: {
        id: number;
        topic: TopicKey;
        question: string;
        missed: number;
        answered: number;
    }[];
    lessons: { id: number; title: string; course: string }[];
};

export type ReviewRow = {
    uuid: string;
    student: string;
    rating: number;
    tags: string[];
    comment: string | null;
    topic: string;
    rated_at: string | null;
    reply: string | null;
    replied_at: string | null;
};

export type Reviews = {
    average: number | null;
    count: number;
    stars: Record<string, number>;
    reviews: ReviewRow[];
};

export type NudgeValues = {
    topic: TopicKey;
    lesson_id: number | null;
    note: string;
};
