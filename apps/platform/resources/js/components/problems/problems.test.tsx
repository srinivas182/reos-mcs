import { render as baseRender, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';
import { describe, expect, it, vi } from 'vitest';
import { i18n } from '@/lib/i18n';
import {
    forgetErrors,
    listenForErrors,
    recentErrors,
} from '@/lib/recent-errors';
import { assignees, reports, summary } from './fixtures';
import { FixList } from './fix-list';
import { ReportProblemSheet } from './report-problem-sheet';

// The ease-of-use checkbox (Radix) measures itself; jsdom has no ResizeObserver.
vi.stubGlobal(
    'ResizeObserver',
    class {
        observe() {}
        unobserve() {}
        disconnect() {}
    },
);

const render = (ui: ReactElement) =>
    baseRender(<I18nextProvider i18n={i18n}>{ui}</I18nextProvider>);

describe('Report a problem (B19.4)', () => {
    it('sends the kind, what happened and a screenshot, and says what else goes with it', async () => {
        const onSend = vi.fn();
        render(
            <ReportProblemSheet open onOpenChange={() => {}} onSend={onSend} />,
        );

        expect(
            screen.getByText(/This page, your role and organization/),
        ).toBeInTheDocument();
        const send = screen.getByRole('button', { name: 'Send report' });
        expect(send).toBeDisabled();

        await userEvent.click(
            screen.getByRole('radio', { name: /Hard to use/ }),
        );
        await userEvent.type(
            screen.getByLabelText('What happened?'),
            '  I couldn’t find where to change my exam date.  ',
        );
        const shot = new File(['png'], 'today.png', { type: 'image/png' });
        await userEvent.upload(
            screen.getByLabelText('Screenshot (optional)'),
            shot,
        );
        await userEvent.click(send);

        expect(onSend).toHaveBeenCalledWith({
            kind: 'hard',
            body: 'I couldn’t find where to change my exam date.',
            screenshot: shot,
        });
    });

    it('keeps the last five error messages the page saw', () => {
        forgetErrors();
        listenForErrors();
        for (let i = 1; i <= 7; i++) {
            window.dispatchEvent(
                new ErrorEvent('error', { message: `Error ${i}` }),
            );
        }

        expect(recentErrors()).toEqual([
            'Error 3',
            'Error 4',
            'Error 5',
            'Error 6',
            'Error 7',
        ]);
    });
});

describe('Beta fix list (B19.4)', () => {
    const props = {
        summary,
        reports,
        filter: { day: null, status: 'open' },
        assignees,
        screenshotUrl: () => '/admin/beta/x/screenshot',
        onFilter: vi.fn(),
    };

    it('shows the done-when and each report with where it happened', () => {
        render(<FixList {...props} onTriage={vi.fn()} />);

        expect(screen.getByText('Open blockers').nextSibling).toHaveTextContent(
            '1',
        );
        expect(screen.getByText('6 of 10')).toBeInTheDocument();
        expect(
            screen.getByText(/no blocker is open and the top 10/),
        ).toBeInTheDocument();

        const first = screen.getByRole('article', { name: 'Report 4d8a01' });
        expect(within(first).getByText('Blocker')).toBeInTheDocument();
        expect(within(first).getByText('/deals/42')).toBeInTheDocument();
        expect(within(first).getByText('Lone Star Realty')).toBeInTheDocument();
        expect(
            within(first).getByText('2 more reports like this'),
        ).toBeInTheDocument();
        expect(
            within(first).getByRole('link', { name: 'Open screenshot' }),
        ).toHaveAttribute('href', '/admin/beta/x/screenshot');
    });

    it('triages a report as an ease-of-use issue being fixed', async () => {
        const onTriage = vi.fn();
        render(<FixList {...props} onTriage={onTriage} />);

        await userEvent.click(
            screen.getByRole('button', { name: 'Triage report 4d8a01' }),
        );
        const form = screen.getByRole('form', { name: 'Triage report 4d8a01' });
        await userEvent.click(within(form).getByLabelText('Ease-of-use issue'));
        await userEvent.type(
            within(form).getByLabelText('Note'),
            'Envelope id missing after the DocuSign retry.',
        );
        await userEvent.click(
            within(form).getByRole('button', { name: 'Save' }),
        );

        expect(onTriage).toHaveBeenCalledWith(
            reports[0],
            expect.objectContaining({
                status: 'triaged',
                severity: 'blocker',
                ease_of_use: true,
                assignee_id: 9,
                triage_note: 'Envelope id missing after the DocuSign retry.',
            }),
            expect.any(Function),
        );
    });

    it('says when the beta is done', () => {
        render(
            <FixList
                {...props}
                summary={{
                    ...summary,
                    open_blockers: 0,
                    ease: { fixed: 10, total: 10 },
                }}
                onTriage={vi.fn()}
            />,
        );

        expect(screen.getByText(/Done: no open blockers/)).toBeInTheDocument();
    });
});
