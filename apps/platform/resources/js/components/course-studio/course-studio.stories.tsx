import type { Meta, StoryObj } from '@storybook/react-vite';
import { CourseOutline } from '@/components/player/course-outline';
import { CostDialog } from './cost-dialog';
import {
    studioLesson,
    studioOutline,
    studioQuiz,
    studioVideo,
} from './fixtures';
import { LessonWorkspace } from './lesson-workspace';
import { OutcomesPanel } from './outcomes-panel';
import { StudioOutline } from './outline';
import { SelectionBar } from './selection-bar';
import { UnitCheck } from './unit-check';
import { VideoThumb } from './video-thumb';

const meta = {
    title: 'Instructor/Course studio',
    component: StudioOutline,
    args: {
        units: studioOutline,
        open: 22,
        selected: new Set<number>([13]),
        onSelect: () => undefined,
        onOpen: () => undefined,
    },
} satisfies Meta<typeof StudioOutline>;

export default meta;

type Story = StoryObj<typeof meta>;

/** The course outline: units with progress, lessons with their video and status. */
export const Outline: Story = {
    render: (args) => (
        <div className="flex h-[40rem] max-w-md flex-col">
            <StudioOutline {...args} onOpenUnit={() => undefined} />
        </div>
    ),
};

/** Every video state a lesson can be in. */
export const VideoStates: Story = {
    render: () => (
        <div className="flex flex-wrap gap-4">
            {(
                [
                    'ready',
                    'making',
                    'review',
                    'placeholder',
                    'failed',
                    'none',
                ] as const
            ).map((state) => (
                <VideoThumb
                    key={state}
                    video={{ state, seconds: 142, estimate: 236 }}
                />
            ))}
        </div>
    ),
};

/** T4.2 open: its steps, tabs and the Publish footer. */
export const Lesson: Story = {
    render: () => (
        <LessonWorkspace
            data={studioLesson}
            settings={studioVideo}
            quiz={studioQuiz}
            presenter="Nelle Tatum"
            learnerUrl={null}
        />
    ),
};

/** The same lesson on its Video tab, still a placeholder. */
export const LessonVideo: Story = {
    render: () => (
        <LessonWorkspace
            data={studioLesson}
            settings={studioVideo}
            quiz={studioQuiz}
            presenter="Nelle Tatum"
            learnerUrl={null}
            initialTab="video"
        />
    ),
};

/** On its Quiz and cards tab. */
export const LessonQuiz: Story = {
    render: () => (
        <LessonWorkspace
            data={studioLesson}
            settings={studioVideo}
            quiz={studioQuiz}
            presenter="Nelle Tatum"
            learnerUrl={null}
            initialTab="quiz"
        />
    ),
};

/** The cost before anything is paid for. */
export const Cost: Story = {
    render: () => (
        <CostDialog
            open
            title="Make the videos for 3 lessons?"
            lessons={3}
            seconds={708}
            settings={studioVideo}
            busy={false}
            onCancel={() => undefined}
            onConfirm={() => undefined}
        />
    ),
};

/** Lessons ticked: how many videos, how long, and Make videos. */
export const Selection: Story = {
    render: () => (
        <SelectionBar
            courseId={5}
            lessons={studioOutline[1].lessons}
            settings={studioVideo}
            onClear={() => undefined}
        />
    ),
};

/** Outcomes and the exam blueprint. */
export const Outcomes: Story = {
    render: () => (
        <OutcomesPanel
            courseId={5}
            outcomes={[
                'Solve every kind of real estate math on the exam with one method: part, whole and rate.',
                'Explain agency in Texas: the IABS, written buyer agreements under SB 1968, and intermediary practice.',
            ]}
            blueprint={[
                {
                    key: 'N8',
                    title: 'Real Estate Math',
                    portion: 'national',
                    questions: 7,
                    lessons: 6,
                },
                {
                    key: 'N4',
                    title: 'Real Estate Contracts and Agency',
                    portion: 'national',
                    questions: 11,
                    lessons: 4,
                },
                {
                    key: 'T4',
                    title: 'Agency and Brokerage in Texas',
                    portion: 'state',
                    questions: 8,
                    lessons: 5,
                },
            ]}
        />
    ),
};

/** A unit's recap check after its lessons. */
export const UnitRecap: Story = {
    render: () => (
        <UnitCheck
            unit={{
                ...studioOutline[1],
                checkpoint: { questions: 30, approved: 24, flashcards: 30 },
            }}
            onOpenQuiz={() => undefined}
        />
    ),
};

/** The learner's outline beside the player. */
export const LearnerOutline: Story = {
    render: () => (
        <div className="max-w-sm">
            <CourseOutline
                outline={{
                    course: { id: 5, title: 'Texas Sales Agent Exam Prep' },
                    percent: 29,
                    units: [
                        {
                            id: 1,
                            title: 'N8 Real Estate Math',
                            lessons: [
                                {
                                    id: 11,
                                    title: 'N8.1 The one method: Part ÷ Whole = Rate',
                                    minutes: 2,
                                    done: true,
                                    locked: false,
                                    current: false,
                                },
                                {
                                    id: 12,
                                    title: 'N8.2 Area and measurement',
                                    minutes: 2,
                                    done: true,
                                    locked: false,
                                    current: false,
                                },
                                {
                                    id: 13,
                                    title: 'N8.3 Commissions and splits',
                                    minutes: 2,
                                    done: false,
                                    locked: false,
                                    current: true,
                                },
                                {
                                    id: 14,
                                    title: 'N8.4 Loans: LTV, points and interest',
                                    minutes: 2,
                                    done: false,
                                    locked: true,
                                    current: false,
                                },
                            ],
                        },
                    ],
                }}
            />
        </div>
    ),
};
