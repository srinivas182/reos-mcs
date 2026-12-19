import { render as baseRender, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { i18n } from '@/lib/i18n';
import { noMembers, texasCe, texasMembers } from './fixtures';
import { MemberCePanel } from './member-ce';
import { MembersPanel } from './members';

const api = vi.hoisted(() => ({ postJson: vi.fn(), postForm: vi.fn() }));
vi.mock('@/lib/content', () => api);
const toast = vi.hoisted(() =>
    Object.assign(vi.fn(), { success: vi.fn(), error: vi.fn() }),
);
vi.mock('sonner', () => ({ toast }));
vi.mock('@inertiajs/react', () => ({ router: { get: vi.fn() } }));

const render = (ui: ReactElement) =>
    baseRender(<I18nextProvider i18n={i18n}>{ui}</I18nextProvider>);

describe('Association members (A18.1a)', () => {
    beforeEach(() => vi.clearAllMocks());

    it('syncs now, imports a CSV and searches', async () => {
        const onFilter = vi.fn();
        const onChanged = vi.fn();
        api.postJson.mockResolvedValue({
            data: {
                source: 'simulator',
                status: 'done',
                added: 19,
                updated: 0,
                dropped: 0,
                linked: 1,
            },
        });
        api.postForm.mockResolvedValueOnce({
            data: { added: 1, updated: 0, dropped: 18, linked: 0, total: 1 },
        });
        api.postForm.mockResolvedValueOnce({
            data: {
                source: 'csv',
                status: 'done',
                added: 1,
                updated: 0,
                dropped: 18,
                linked: 0,
            },
        });
        render(
            <MembersPanel
                board={texasMembers}
                filters={{ q: null, status: null }}
                routes={{ sync: '/s', import: '/i', preview: '/p' }}
                onChanged={onChanged}
                onFilter={onFilter}
            />,
        );

        expect(
            screen.getByText(
                'NRDS 146720915 · REALTOR® · Lone Star Realty · Houston Association of REALTORS®',
            ),
        ).toBeInTheDocument();
        await userEvent.click(screen.getByRole('button', { name: 'Sync now' }));
        expect(toast.success).toHaveBeenCalledWith(
            'Synced: 19 added, 0 updated, 0 dropped, 1 linked.',
        );

        await userEvent.upload(
            screen.getByLabelText('CSV file'),
            new File(['nrds_id,first_name,last_name\n'], 'members.csv', {
                type: 'text/csv',
            }),
        );
        await userEvent.click(
            screen.getByRole('button', { name: 'Import a CSV' }),
        );
        // The file is checked first; nothing is imported until it's confirmed (B20.2b).
        expect(api.postForm).toHaveBeenCalledWith('/p', expect.any(FormData));
        expect(api.postForm).toHaveBeenCalledTimes(1);
        expect(
            screen.getByText(
                "This file would add 1, update 0, drop 18 and link 0. You'd have 1 active member.",
            ),
        ).toBeInTheDocument();
        expect(
            screen.getByText(
                /18 members aren't in this file and would be dropped/,
            ),
        ).toBeInTheDocument();
        await userEvent.click(
            screen.getByRole('button', { name: 'Import this file' }),
        );
        expect(api.postForm).toHaveBeenLastCalledWith(
            '/i',
            expect.any(FormData),
        );
        expect(
            screen.queryByRole('button', { name: 'Import this file' }),
        ).not.toBeInTheDocument();

        // Enter searches too, not only the button (S23.13, B307).
        await userEvent.type(
            screen.getByLabelText('Search by name, email or NRDS number'),
            'ava{Enter}',
        );
        expect(onFilter).toHaveBeenCalledWith({ q: 'ava', status: null });
        await userEvent.click(screen.getByRole('button', { name: 'Search' }));
        expect(onFilter).toHaveBeenCalledTimes(2);
        expect(onChanged).toHaveBeenCalledTimes(2);
    });

    it('says when there are no members yet', () => {
        render(
            <MembersPanel
                board={noMembers}
                filters={{ q: null, status: null }}
                routes={{ sync: '/s', import: '/i', preview: '/p' }}
                onChanged={() => undefined}
                onFilter={() => undefined}
            />,
        );
        expect(screen.getByText('No members yet')).toBeInTheDocument();
    });

    it('nudges everyone behind or one member, and filters by state', async () => {
        const onFilter = vi.fn();
        api.postJson.mockResolvedValue({ data: { sent: 2, skipped: 1 } });
        render(
            <MemberCePanel
                ce={texasCe}
                filter={null}
                nudgeUrl="/n"
                onFilter={onFilter}
                onChanged={() => undefined}
            />,
        );

        expect(screen.getByText('Nudged Nov 20, 2026')).toBeInTheDocument();
        await userEvent.click(
            screen.getByRole('button', { name: 'Nudge everyone behind' }),
        );
        // It asks once more before emailing everyone (S23.13, B313).
        expect(api.postJson).not.toHaveBeenCalled();
        expect(screen.getByText(/^Email \d+ members? who/)).toBeInTheDocument();
        await userEvent.click(
            screen.getByRole('button', { name: 'Yes, send' }),
        );
        expect(api.postJson).toHaveBeenCalledWith('/n', {});
        await userEvent.click(
            screen.getByRole('button', { name: 'Nudge Elena Torres' }),
        );
        expect(api.postJson).toHaveBeenLastCalledWith('/n', {
            member_ids: [5],
        });
        expect(toast.success).toHaveBeenCalledWith(
            'Nudged 2. 1 skipped (nudged this week, or not behind).',
        );

        await userEvent.click(screen.getByRole('button', { name: /Behind/ }));
        expect(onFilter).toHaveBeenCalledWith('behind');
    });
});
