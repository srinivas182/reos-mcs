import { render as baseRender, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { i18n } from '@/lib/i18n';
import { LeadRoutingPanel, SplitSheetsPanel, TeamLeads } from './team';
import {
    okoyeRouting,
    okoyeSplits,
    priyaOffered,
    priyaSheet,
} from './team-fixtures';

const api = vi.hoisted(() => ({ postJson: vi.fn(), putJson: vi.fn() }));
vi.mock('@/lib/content', () => api);
const toast = vi.hoisted(() =>
    Object.assign(vi.fn(), { success: vi.fn(), error: vi.fn() }),
);
vi.mock('sonner', () => ({ toast }));

const render = (ui: ReactElement) =>
    baseRender(<I18nextProvider i18n={i18n}>{ui}</I18nextProvider>);

describe('Teams (A17.3)', () => {
    beforeEach(() => vi.clearAllMocks());

    it('saves routing rules and toggles the rotation', async () => {
        api.putJson.mockResolvedValue({ data: okoyeRouting });
        render(
            <LeadRoutingPanel
                board={okoyeRouting}
                routes={{
                    rules: '/team/routing',
                    member: (id) => `/team/routing/members/${id}`,
                    lead: '/team/leads',
                }}
            />,
        );

        expect(screen.getByText(/Claimed by Maria Garcia/)).toBeInTheDocument();
        expect(screen.getByText(/Off-hours reply sent/)).toBeInTheDocument();
        await userEvent.selectOptions(
            screen.getByLabelText('If nobody claims'),
            'leader',
        );
        await userEvent.click(
            screen.getByRole('button', { name: 'Save rules' }),
        );
        expect(api.putJson).toHaveBeenCalledWith(
            '/team/routing',
            expect.objectContaining({ fallback: 'leader', claim_minutes: 5 }),
        );
        await userEvent.click(
            screen.getByRole('switch', { name: 'Tom Reyes in rotation' }),
        );
        expect(api.putJson).toHaveBeenLastCalledWith(
            '/team/routing/members/3',
            { active: true, languages: ['en'] },
        );
    });

    it('moves only that switch at once, says so, and moves it back if saving fails (S23.16)', async () => {
        api.putJson.mockRejectedValueOnce(new Error('Too many changes'));
        render(
            <LeadRoutingPanel
                board={okoyeRouting}
                routes={{
                    rules: '/team/routing',
                    member: (id) => `/team/routing/members/${id}`,
                    lead: '/team/leads',
                }}
            />,
        );

        const maria = screen.getByRole('switch', {
            name: 'Maria Garcia in rotation',
        });
        await userEvent.click(maria);
        expect(toast.error).toHaveBeenCalledWith('Too many changes');
        expect(maria).toHaveAttribute('aria-checked', 'true');

        api.putJson.mockResolvedValueOnce({
            data: {
                ...okoyeRouting,
                members: okoyeRouting.members.map((m) =>
                    m.id === 1 ? { ...m, active: false } : m,
                ),
            },
        });
        await userEvent.click(maria);
        expect(toast.success).toHaveBeenCalledWith(
            'Maria Garcia removed from the rotation',
        );
        expect(maria).toHaveAttribute('aria-checked', 'false');
        expect(
            screen.getByRole('switch', { name: 'Priya Shah in rotation' }),
        ).toHaveAttribute('aria-checked', 'true');
    });

    it("shows the agreement and each sheet's shares", () => {
        render(
            <SplitSheetsPanel
                board={okoyeSplits}
                routes={{
                    agreement: '/team/agreement',
                    send: '/team/splits',
                    cancel: (id) => `/team/splits/${id}/cancel`,
                    resend: (id) => `/team/splits/${id}/resend`,
                }}
            />,
        );

        expect(screen.getByText('The agent gets 50%')).toBeInTheDocument();
        expect(
            screen.getAllByText(
                /Brokerage \$2,400 \(20%\) · Team \$3,600 \(30%\) · Agent \$6,000 \(50%\)/,
            ),
        ).toHaveLength(2);
        expect(screen.getByText(/In QuickBooks/)).toBeInTheDocument();
        expect(
            screen.getByText(/Uses the saved agreement: Brokerage 20%/),
        ).toBeInTheDocument();
    });

    it('sends a sheet with a message and the new row, and cancels one (S23.16)', async () => {
        const fresh = {
            ...priyaSheet,
            id: '01936b7a-0000-7000-8000-000000009999',
            property: '9 Elm St',
        };

        api.postJson.mockResolvedValueOnce({ data: { sheet: fresh } });
        render(
            <SplitSheetsPanel
                board={okoyeSplits}
                routes={{
                    agreement: '/team/agreement',
                    send: '/team/splits',
                    cancel: (id) => `/team/splits/${id}/cancel`,
                    resend: (id) => `/team/splits/${id}/resend`,
                }}
            />,
        );

        await userEvent.type(screen.getByLabelText('Property'), '9 Elm St');
        await userEvent.type(
            screen.getByLabelText('Closing date'),
            '2026-12-25',
        );
        await userEvent.type(screen.getByLabelText(/Gross commission/), '120');
        await userEvent.click(
            screen.getByRole('button', { name: /Send for signature/ }),
        );
        expect(toast.success).toHaveBeenCalledWith(
            'Sent to Priya Shah for signature',
        );
        expect(screen.getByText('9 Elm St')).toBeInTheDocument();

        api.postJson.mockResolvedValueOnce({
            data: { ...fresh, status: 'cancelled' },
        });
        await userEvent.click(
            screen.getByRole('button', {
                name: 'Cancel request for Priya Shah: 9 Elm St',
            }),
        );
        expect(api.postJson).toHaveBeenLastCalledWith(
            `/team/splits/${fresh.id}/cancel`,
        );
        expect(screen.getByText('Canceled')).toBeInTheDocument();
    });

    it('claims a lead and signs a sheet', async () => {
        api.postJson.mockResolvedValue({ data: {} });
        render(
            <TeamLeads
                offered={priyaOffered}
                splits={[priyaSheet]}
                routes={{
                    claim: (id) => `/team/leads/${id}/claim`,
                    sign: (id) => `/team/splits/${id}/sign`,
                    question: (id) => `/team/splits/${id}/question`,
                }}
            />,
        );

        await userEvent.click(
            screen.getByRole('button', { name: 'Claim Ray Ng' }),
        );
        expect(api.postJson).toHaveBeenCalledWith(
            `/team/leads/${priyaOffered[0]!.id}/claim`,
        );
        expect(toast.success).toHaveBeenCalled();
        await userEvent.click(
            screen.getByRole('button', {
                name: 'Sign the split for 1420 Pecan St, Katy',
            }),
        );
        expect(api.postJson).toHaveBeenLastCalledWith(
            `/team/splits/${priyaSheet.id}/sign`,
        );
        expect(await screen.findByText(/Signed$/)).toBeInTheDocument();
    });
});
