import type { LessonStatus } from '@/components/builder/types';
import type {
    QuestionRow,
    ReviewItemRow,
    ReviewLine,
    ReviewVersion,
} from '@/components/review/types';

/** A lesson's video, as the course studio shows it (S23.23). */
export type VideoState =
    | 'none'
    | 'placeholder'
    | 'making'
    | 'review'
    | 'ready'
    | 'failed';

export type StudioVideo = {
    state: VideoState;
    /** The current video's length, when it has one. */
    seconds: number | null;
    /** Seconds a new video would run, in all its languages. */
    estimate: number;
};

export type OutlineLesson = {
    id: number;
    title: string;
    status: LessonStatus;
    /** Written by AI (a script with lines) rather than by hand. */
    ai: boolean;
    flags: number;
    lines: { approved: number; total: number };
    /** Check-ins, flashcards and questions still to review. */
    to_review: number;
    video: StudioVideo;
};

export type OutlineUnit = {
    id: number;
    title: string;
    /** The unit check after its lessons: their questions and flashcards together. */
    checkpoint?: { questions: number; approved: number; flashcards: number };
    lessons: OutlineLesson[];
};

/** One unit of an exam's blueprint (Outcomes tab). */
export type BlueprintUnit = {
    key: string;
    title: string;
    portion: string;
    questions: number;
    lessons: number;
};

export type StudioVideoSettings = {
    vendor: string;
    /** False while the video vendor isn't connected: videos are placeholders. */
    live: boolean;
    cost_per_minute: number | null;
    languages: number;
};

export type StudioRender = {
    language: 'en' | 'es';
    status: string;
    simulated: boolean;
    seconds: number | null;
    url: string | null;
    /** What the video vendor said when this video failed (S23.24). */
    failure?: string | null;
};

export type StudioLesson = {
    lesson: {
        id: number;
        title: string;
        status: LessonStatus;
        course: { id: number; title: string };
    };
    version: ReviewVersion;
    versions: {
        version: number;
        status: string;
        review_state: string | null;
        created_at: string | null;
    }[];
    lines: ReviewLine[];
    videos: StudioRender[];
    items: ReviewItemRow[];
    questions: QuestionRow[];
    blockers: { text: string }[];
    pending_rerecord: number;
    video: StudioVideo;
};

export type QuizOptions = {
    topics: string[];
    portions: string[];
    difficulties: string[];
};

/** "2 min 30 s", or "45 s" under a minute. */
export function duration(seconds: number): string {
    const m = Math.floor(seconds / 60);
    const s = Math.round(seconds % 60);

    return m === 0 ? `${s} s` : s === 0 ? `${m} min` : `${m} min ${s} s`;
}

/** "2:30", for a thumbnail. */
export function clock(seconds: number): string {
    const m = Math.floor(seconds / 60);
    const s = Math.round(seconds % 60);

    return `${m}:${String(s).padStart(2, '0')}`;
}
