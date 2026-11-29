import { render as baseRender, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';
import { describe, expect, it, vi } from 'vitest';
import { i18n } from '@/lib/i18n';
import { decided, providerReviews, waiting } from './fixtures';
import { ProviderReviewsList } from './provider-reviews';
import { ModerationQueue } from './queue';

const render = (ui: ReactElement) =>
    baseRender(<I18nextProvider i18n={i18n}>{ui}</I18nextProvider>);

describe('Moderation (B18.1a)', () => {
    it('keeps one report and removes another with a note', async () => {
        const onDecide = vi.fn();
        render(
            <ModerationQueue
                waiting={waiting}
                decided={decided}
                onDecide={onDecide}
            />,
        );

        expect(
            screen.getByText(
                'Reported because: Shares a phone number and isn’t about the inspection.',
            ),
        ).toBeInTheDocument();
        await userEvent.click(
            screen.getAllByRole('button', { name: 'Keep' })[1],
        );
        expect(onDecide).toHaveBeenLastCalledWith(
            expect.objectContaining({ kind: 'agent_feedback' }),
            { decision: 'keep', note: '' },
            expect.any(Function),
        );

        await userEvent.click(
            screen.getAllByRole('button', { name: 'Remove' })[0],
        );
        await userEvent.type(
            screen.getByLabelText('Note for the person who reported'),
            'Shares contact details, which reviews may not.',
        );
        await userEvent.click(
            screen.getByRole('button', { name: 'Save decision' }),
        );
        expect(onDecide).toHaveBeenLastCalledWith(
            expect.objectContaining({ kind: 'provider_review' }),
            {
                decision: 'remove',
                note: 'Shares contact details, which reviews may not.',
            },
            expect.any(Function),
        );
        expect(screen.getByText('Kept')).toBeInTheDocument();
    });

    it('lets a provider report a review and take a report back', async () => {
        const onReport = vi.fn();
        const onUndo = vi.fn();
        render(
            <ProviderReviewsList
                reviews={providerReviews}
                onReport={onReport}
                onUndo={onUndo}
            />,
        );

        expect(screen.getByText('4.5 average · 2 reviews')).toBeInTheDocument();
        await userEvent.click(screen.getByRole('button', { name: 'Report' }));
        await userEvent.type(
            screen.getByLabelText(
                'Why are you reporting this review by Ava M.?',
            ),
            'Wrong provider',
        );
        await userEvent.click(
            screen.getByRole('button', { name: 'Send report' }),
        );
        expect(onReport).toHaveBeenCalledWith(
            expect.objectContaining({ agent: 'Ava M.' }),
            'Wrong provider',
            expect.any(Function),
        );

        await userEvent.click(
            screen.getByRole('button', { name: 'Take report back' }),
        );
        expect(onUndo).toHaveBeenCalledWith(
            expect.objectContaining({ agent: 'Marcus L.' }),
        );
    });
});
