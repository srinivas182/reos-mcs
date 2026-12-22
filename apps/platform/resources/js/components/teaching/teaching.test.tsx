import { render as baseRender, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';
import { describe, expect, it, vi } from 'vitest';
import { i18n } from '@/lib/i18n';
import { insights, reviews, students } from './fixtures';
import { InsightsView } from './insights';
import { ReviewsList } from './reviews';
import { StudentsList } from './students';

const render = (ui: ReactElement) =>
    baseRender(<I18nextProvider i18n={i18n}>{ui}</I18nextProvider>);

describe('Insights (A18.3)', () => {
    it('shows the most-missed topics and nudges with the lesson to review', async () => {
        const onNudge = vi.fn();
        render(<InsightsView insights={insights} onNudge={onNudge} />);

        expect(screen.getByText('Real estate math')).toBeInTheDocument();
        expect(
            screen.getByText('61 of 140 answers wrong · 15 students'),
        ).toBeInTheDocument();
        // The lesson is a link (S23.15, B352).
        expect(
            screen.getByRole('link', { name: 'Proration at closing' }),
        ).toHaveAttribute('href', expect.stringMatching(/^\/learn\/lessons\//));

        await userEvent.click(
            screen.getByRole('button', {
                name: 'Nudge students on Real estate math',
            }),
        );
        await userEvent.type(
            screen.getByLabelText('Note (optional)'),
            'Ten minutes on prorations before Friday.',
        );
        await userEvent.click(
            screen.getByRole('button', { name: 'Send nudge' }),
        );

        expect(onNudge).toHaveBeenCalledWith(
            {
                topic: 'math',
                lesson_id: 301,
                note: 'Ten minutes on prorations before Friday.',
            },
            expect.any(Function),
        );
    });

    it('says when there is not enough practice yet', () => {
        render(
            <InsightsView
                insights={{ ...insights, topics: [], questions: [] }}
                onNudge={() => {}}
            />,
        );

        expect(screen.getByText('Not enough answers yet')).toBeInTheDocument();
    });
});

describe('Students (A18.3)', () => {
    it('filters to students at risk and says why', async () => {
        render(<StudentsList students={students} />);

        await userEvent.click(
            screen.getByRole('button', { name: 'At risk only (1)' }),
        );

        expect(screen.getByText('Dana Brooks')).toBeInTheDocument();
        expect(screen.queryByText('James Carter')).not.toBeInTheDocument();
        expect(screen.getByText('No activity for 7 days')).toBeInTheDocument();
        expect(screen.getByText('Practice under 70%')).toBeInTheDocument();
        // Each student can be messaged from here (S23.12, B242).
        expect(
            screen.getAllByRole('link', { name: /^Message / })[0],
        ).toHaveAttribute('href', expect.stringContaining('/messages?to='));
    });
});

describe('Reviews (A18.3)', () => {
    it('shows the average and saves a reply', async () => {
        const onReply = vi.fn();
        render(<ReviewsList reviews={reviews} onReply={onReply} />);

        expect(screen.getByText('4.7 average · 3 reviews')).toBeInTheDocument();
        expect(
            screen.getByText(
                'Thanks, Marcus. I added ten agency questions to your plan.',
            ),
        ).toBeInTheDocument();

        await userEvent.click(screen.getByRole('button', { name: 'Reply' }));
        // An empty reply says so (S23.12, B241).
        await userEvent.click(
            screen.getByRole('button', { name: 'Save reply' }),
        );
        expect(screen.getByText('Write a reply first.')).toBeInTheDocument();
        expect(onReply).not.toHaveBeenCalled();
        await userEvent.type(
            screen.getByLabelText('Your reply to Ava Martinez'),
            'So glad it clicked, Ava!',
        );
        await userEvent.click(
            screen.getByRole('button', { name: 'Save reply' }),
        );

        expect(onReply).toHaveBeenCalledWith(
            expect.objectContaining({ student: 'Ava Martinez' }),
            'So glad it clicked, Ava!',
            expect.any(Function),
        );
    });
});
