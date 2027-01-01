import { render as baseRender, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { CourseOutline } from '@/components/player/course-outline';
import { i18n } from '@/lib/i18n';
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

const calls = vi.hoisted(() => ({ post: vi.fn(), put: vi.fn() }));

vi.mock('@inertiajs/react', async (original) => ({
    ...(await original<typeof import('@inertiajs/react')>()),
    usePage: () => ({ url: '/course-builder/5', props: { errors: {} } }),
    router: {
        post: (...args: unknown[]) => calls.post(...args),
        put: (...args: unknown[]) => calls.put(...args),
        get: vi.fn(),
        reload: vi.fn(),
    },
}));

const render = (ui: ReactElement) =>
    baseRender(<I18nextProvider i18n={i18n}>{ui}</I18nextProvider>);

beforeEach(() => {
    calls.post.mockClear();
    calls.put.mockClear();
});

describe('course studio (screen 43, S23.23)', () => {
    it('filters the outline and selects a whole unit', async () => {
        const user = userEvent.setup();
        const onSelect = vi.fn();
        render(
            <StudioOutline
                units={studioOutline}
                open={null}
                selected={new Set()}
                onSelect={onSelect}
                onOpen={() => undefined}
            />,
        );

        expect(
            screen.getByText('N8.3 Commissions and splits'),
        ).toBeInTheDocument();
        await user.click(screen.getByRole('radio', { name: /To review/ }));
        expect(
            screen.queryByText('N8.3 Commissions and splits'),
        ).not.toBeInTheDocument();
        expect(
            screen.getByText(
                'T4.2 Written agreements before showing (SB 1968)',
            ),
        ).toBeInTheDocument();

        await user.click(screen.getByRole('radio', { name: /All/ }));
        await user.click(
            screen.getByRole('checkbox', {
                name: 'Select every lesson in N8 Real Estate Math',
            }),
        );
        expect(onSelect).toHaveBeenCalledWith([11, 12, 13, 14], true);
    });

    it('shows the cost before making videos, and makes only those that need one', async () => {
        const user = userEvent.setup();
        render(
            <SelectionBar
                courseId={5}
                lessons={studioOutline[0].lessons}
                settings={studioVideo}
                onClear={() => undefined}
            />,
        );

        // Only N8.3 still shows a placeholder: 1 lesson × 2 languages.
        expect(screen.getByText(/2 videos to make/)).toBeInTheDocument();
        await user.click(screen.getByRole('button', { name: 'Make videos' }));
        const dialog = screen.getByRole('dialog');
        expect(within(dialog).getByText('$13.77')).toBeInTheDocument();
        await user.click(
            within(dialog).getByRole('button', { name: 'Make 2 videos' }),
        );
        expect(calls.post).toHaveBeenCalledWith(
            '/course-builder/5/videos',
            { lessons: [13] },
            expect.anything(),
        );
    });

    it('approves every clean line, and regenerates the draft with remarks', async () => {
        const user = userEvent.setup();
        render(
            <LessonWorkspace
                data={studioLesson}
                settings={studioVideo}
                quiz={studioQuiz}
                presenter="Nelle Tatum"
                learnerUrl={null}
            />,
        );

        // Opens on the script while lines wait.
        expect(screen.getByRole('tab', { name: /Script/ })).toHaveAttribute(
            'aria-selected',
            'true',
        );
        await user.click(
            screen.getByRole('button', { name: 'Approve 1 clean line' }),
        );
        expect(calls.post).toHaveBeenCalledWith(
            '/course-builder/lessons/22/review/approve-all',
            {},
            expect.anything(),
        );

        await user.click(screen.getByText('Remarks and a new AI draft'));
        await user.type(
            screen.getByLabelText('What should change?'),
            'Open with a Texas story.',
        );
        await user.click(
            screen.getByRole('button', { name: 'Regenerate AI draft' }),
        );
        expect(calls.post).toHaveBeenCalledWith(
            '/course-builder/lessons/22/regenerate',
            { remarks: 'Open with a Texas story.' },
            expect.anything(),
        );
        expect(
            screen.getByRole('button', { name: 'Publish lesson' }),
        ).toBeDisabled();
    });

    it('offers the real video for a placeholder, with the presenter named', async () => {
        const user = userEvent.setup();
        render(
            <LessonWorkspace
                data={studioLesson}
                settings={studioVideo}
                quiz={studioQuiz}
                presenter="Nelle Tatum"
                learnerUrl={null}
                initialTab="video"
            />,
        );

        expect(
            screen.getByText(
                'This lesson shows a placeholder, not Nelle Tatum',
            ),
        ).toBeInTheDocument();
        await user.click(
            screen.getByRole('button', { name: 'Make this video' }),
        );
        expect(screen.getByRole('dialog')).toHaveTextContent('3 min 56 s');
    });

    it('shows the quiz as learners see it, with the right answer marked', () => {
        render(
            <LessonWorkspace
                data={studioLesson}
                settings={studioVideo}
                quiz={studioQuiz}
                presenter="Nelle Tatum"
                learnerUrl={null}
                initialTab="quiz"
            />,
        );

        expect(
            screen.getByText(
                /when must a license holder have a written agreement/,
            ),
        ).toBeInTheDocument();
        expect(
            screen.getByText('(correct answer)').parentElement,
        ).toHaveTextContent('Before showing any residential property');
    });

    it('saves outcomes', async () => {
        const user = userEvent.setup();
        render(
            <OutcomesPanel
                courseId={5}
                outcomes={['Solve exam math.']}
                blueprint={[]}
            />,
        );

        await user.click(screen.getByRole('button', { name: 'Add outcome' }));
        await user.type(
            screen.getByLabelText('Outcome 2'),
            'Explain agency in Texas.',
        );
        await user.click(screen.getByRole('button', { name: 'Save outcomes' }));
        expect(calls.put).toHaveBeenCalledWith(
            '/course-builder/5/outcomes',
            { outcomes: ['Solve exam math.', 'Explain agency in Texas.'] },
            expect.anything(),
        );
    });

    it('shows learners where they are in the course', () => {
        render(
            <CourseOutline
                outline={{
                    course: { id: 5, title: 'Texas Sales Agent Exam Prep' },
                    percent: 50,
                    units: [
                        {
                            id: 1,
                            title: 'N8 Real Estate Math',
                            lessons: [
                                {
                                    id: 11,
                                    title: 'N8.1 The one method',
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
                            ],
                        },
                    ],
                }}
            />,
        );

        expect(screen.getByText('1 of 2 done')).toBeInTheDocument();
        expect(
            screen.getByRole('link', { name: /N8.3 Commissions and splits/ }),
        ).toHaveAttribute('aria-current', 'page');
    });
});
