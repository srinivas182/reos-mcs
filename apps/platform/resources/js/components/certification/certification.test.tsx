import { render as baseRender, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';
import { describe, expect, it, vi } from 'vitest';
import { i18n } from '@/lib/i18n';
import { CertificationBoard } from './board';
import { board } from './fixtures';

const render = (ui: ReactElement) =>
    baseRender(<I18nextProvider i18n={i18n}>{ui}</I18nextProvider>);

describe('Integration certification (B18.3)', () => {
    it('shows each level with its steps, runs a level and saves the partner review', async () => {
        const onRun = vi.fn();
        const onReview = vi.fn();
        render(
            <CertificationBoard
                board={board}
                onRun={onRun}
                onReview={onReview}
            />,
        );

        expect(
            screen.getByText(
                '1 of 15 certified for the pilot · 15 pass on the simulator',
            ),
        ).toBeInTheDocument();
        expect(screen.getByText('Certified for the pilot')).toBeInTheDocument();
        expect(screen.getAllByText('Webhooks: Passed')).toHaveLength(2);
        expect(
            screen.getByText('Connect a Sandbox account in Connections first.'),
        ).toBeInTheDocument();

        await userEvent.click(
            screen.getByRole('button', {
                name: 'Run on Sandbox for Follow Up Boss',
            }),
        );
        expect(onRun).toHaveBeenCalledWith(
            expect.objectContaining({ id: 'follow-up-boss' }),
            'sandbox',
            31,
        );

        const dotloop = screen.getByRole('form', {
            name: 'Partner review · Dotloop',
        });
        await userEvent.selectOptions(
            within(dotloop).getByLabelText('Status'),
            'approved',
        );
        await userEvent.click(
            within(dotloop).getByRole('button', { name: 'Save review' }),
        );
        expect(onReview).toHaveBeenCalledWith(
            expect.objectContaining({ id: 'dotloop' }),
            expect.objectContaining({ status: 'approved' }),
        );
    });
});
