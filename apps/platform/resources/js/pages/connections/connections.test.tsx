import { render as baseRender, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';
import { toast } from 'sonner';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { calendarConnection, tool } from '@/components/tool-fixtures';
import { i18n } from '@/lib/i18n';
import Connections from '@/pages/connections/index';

const router = vi.hoisted(() => ({
    post: vi.fn(),
    patch: vi.fn(),
    delete: vi.fn(),
    reload: vi.fn(),
}));

vi.mock('@inertiajs/react', async (original) => ({
    ...(await original<typeof import('@inertiajs/react')>()),
    Head: () => null,
    router,
    usePage: () => ({
        url: '/connections',
        props: { region: { code: 'TX', name: 'Texas' } },
    }),
}));
vi.mock('sonner', () => ({
    toast: Object.assign(vi.fn(), { success: vi.fn() }),
}));

const render = (ui: ReactElement) =>
    baseRender(<I18nextProvider i18n={i18n}>{ui}</I18nextProvider>);

const tools = [
    tool({ connected: 1 }),
    tool({
        id: 'follow-up-boss',
        name: 'Follow Up Boss',
        category: 'crm',
        group: 'crm',
        status: 'coming_soon',
        action: 'notify',
        purpose: 'Contacts, notes and tasks, both ways.',
    }),
    tool({
        id: 'dotloop',
        name: 'dotloop',
        category: 'transactions',
        group: 'deals',
        purpose: 'Loops, documents and deadlines.',
    }),
];

beforeEach(() => vi.clearAllMocks());
afterEach(async () => {
    await i18n.changeLanguage('en');
});

describe('Connections page (web journey screen 19)', () => {
    it('has the title, purpose, Request a tool, and every tool', () => {
        render(
            <Connections tools={tools} connections={[calendarConnection()]} />,
        );

        expect(
            screen.getByRole('heading', { level: 1, name: 'Connections' }),
        ).toBeInTheDocument();
        expect(
            screen.getByText(
                'Tools available to agents in Texas · managed by RealPod',
            ),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('button', { name: 'Request a tool' }),
        ).toBeInTheDocument();
        expect(screen.getAllByRole('article')).toHaveLength(3);
        expect(
            screen.getByText(/Your brokerage can hide tools it doesn't allow/),
        ).toBeInTheDocument();
    });

    it('filters by tool type', async () => {
        render(<Connections tools={tools} connections={[]} />);

        const tabs = within(
            screen.getByRole('tablist', { name: 'Tool types' }),
        );
        expect(tabs.getAllByRole('tab').map((t) => t.textContent)).toEqual([
            'All',
            'CRM',
            'Transactions',
            'Calendar',
        ]);

        await userEvent.click(tabs.getByRole('tab', { name: 'CRM' }));
        expect(screen.getAllByRole('article')).toHaveLength(1);
        expect(
            screen.getByRole('heading', { name: 'Follow Up Boss' }),
        ).toBeInTheDocument();
    });

    it('counts Notify me with Undo', async () => {
        router.post.mockImplementationOnce(
            (
                _url: string,
                _data: unknown,
                options: { onSuccess: () => void },
            ) => options.onSuccess(),
        );
        render(<Connections tools={tools} connections={[]} />);

        await userEvent.click(
            screen.getByRole('button', { name: 'Notify me · Follow Up Boss' }),
        );

        expect(router.post).toHaveBeenCalledWith(
            '/connections/tools/follow-up-boss/interest',
            {},
            expect.anything(),
        );
        expect(toast).toHaveBeenCalledWith(
            "Noted. We'll tell you when Follow Up Boss arrives.",
            expect.objectContaining({
                action: expect.objectContaining({ label: 'Undo' }),
            }),
        );
    });

    it('opens Manage with Sync now, how far back and Disconnect', async () => {
        render(
            <Connections tools={tools} connections={[calendarConnection()]} />,
        );

        await userEvent.click(
            screen.getByRole('button', {
                name: 'Manage Google Calendar',
            }),
        );
        const dialog = within(screen.getByRole('dialog'));
        expect(
            dialog.getByText(
                'Signed in as james.miller@lonestarrealty.example.',
            ),
        ).toBeInTheDocument();
        expect(dialog.getByText('248 items synced')).toBeInTheDocument();

        await userEvent.click(dialog.getByRole('button', { name: 'Sync now' }));
        expect(router.post).toHaveBeenCalledWith(
            '/connections/7/sync',
            {},
            expect.anything(),
        );

        await userEvent.click(
            dialog.getByRole('radio', { name: 'Last 12 months' }),
        );
        await userEvent.click(dialog.getByRole('button', { name: 'Save' }));
        expect(router.patch).toHaveBeenCalledWith(
            '/connections/7',
            { history: '12m' },
            expect.anything(),
        );

        // Calendars (screen 16 on the web): Personal read in full, and REOS events go there.
        expect(dialog.getByText('Main calendar')).toBeInTheDocument();
        const personal = within(
            dialog.getByRole('radiogroup', {
                name: 'How RealPod reads Personal',
            }),
        );
        expect(
            personal.getByRole('radio', { name: 'Busy only' }),
        ).toBeChecked();
        await userEvent.click(
            personal.getByRole('radio', { name: 'Read + write' }),
        );
        expect(
            within(
                dialog.getByRole('radiogroup', {
                    name: 'How RealPod reads Holidays in United States',
                }),
            ).getByRole('radio', { name: 'Read' }),
        ).toBeInTheDocument();
        await userEvent.click(
            dialog.getByRole('combobox', { name: 'Add RealPod events to' }),
        );
        await userEvent.click(screen.getByRole('option', { name: 'Personal' }));
        await userEvent.click(dialog.getByRole('button', { name: 'Save' }));
        expect(router.patch).toHaveBeenLastCalledWith(
            '/connections/7',
            {
                // The earlier choice is still on screen (the router is mocked, so the dialog stays open).
                history: '12m',
                calendars: { personal: 'full' },
                write_calendar: 'personal',
            },
            expect.anything(),
        );

        await userEvent.click(
            dialog.getByRole('button', { name: 'Disconnect' }),
        );
        expect(
            screen.getByText(
                /RealPod stops syncing and removes the Google Calendar data/,
            ),
        ).toBeInTheDocument();
        await userEvent.click(
            screen.getByRole('button', { name: 'Disconnect' }),
        );
        expect(router.delete).toHaveBeenCalledWith(
            '/connections/7',
            expect.anything(),
        );
    });

    it("chooses which dotloop profiles' loops sync (B9.2)", async () => {
        render(
            <Connections
                tools={tools}
                connections={[
                    calendarConnection({
                        id: 9,
                        integration: 'dotloop',
                        integration_name: 'dotloop',
                        streams: [
                            { key: 'deals', direction: 'read', records: 2 },
                        ],
                        calendars: null,
                        profiles: [
                            { id: '4711', name: 'Individual', chosen: true },
                            {
                                id: '4712',
                                name: 'Lone Star Team',
                                chosen: true,
                            },
                        ],
                    }),
                ]}
            />,
        );

        await userEvent.click(
            screen.getByRole('button', { name: 'Manage dotloop' }),
        );
        const dialog = within(screen.getByRole('dialog'));
        const team = dialog.getByRole('switch', { name: 'Lone Star Team' });
        expect(team).toBeChecked();
        await userEvent.click(team);
        await userEvent.click(dialog.getByRole('button', { name: 'Save' }));
        expect(router.patch).toHaveBeenCalledWith(
            '/connections/9',
            { profiles: ['4711'] },
            expect.anything(),
        );

        // At least one profile stays on.
        await userEvent.click(
            dialog.getByRole('switch', { name: 'Individual' }),
        );
        expect(
            dialog.getByText('Choose at least one profile.'),
        ).toBeInTheDocument();
        expect(dialog.getByRole('button', { name: 'Save' })).toBeDisabled();
    });

    it('explains an empty catalogue and offers Request a tool', () => {
        render(<Connections tools={[]} connections={[]} />);

        expect(screen.getByText('No tools to show yet')).toBeInTheDocument();
        expect(
            screen.getAllByRole('button', { name: 'Request a tool' }),
        ).toHaveLength(2);
    });
});

describe('tool types and order', () => {
    it('puts meeting tools with the calendars, rare types under More, and connected tools first', async () => {
        const { webTab, byNextStep } = await import('@/lib/connection-tabs');

        expect(webTab('meetings')).toBe('calendar_email');
        expect(webTab('lookups')).toBe('more');
        expect(webTab('crm')).toBe('crm');
        expect(
            [
                tool({ id: 'a', action: 'notify' }),
                tool({ id: 'b', action: 'none' }),
                tool({ id: 'c', connected: 1, action: 'connect' }),
                tool({ id: 'd', action: 'connect' }),
            ]
                .toSorted(byNextStep)
                .map((t) => t.id),
        ).toEqual(['c', 'd', 'a', 'b']);
    });

    it('connects a key-based tool with an API key, not a sign-in page (S23.1)', async () => {
        const fetchMock = vi.spyOn(globalThis, 'fetch').mockResolvedValue(
            new Response(
                JSON.stringify({
                    connection_id: 9,
                    authorization_url: null,
                }),
                { status: 200 },
            ),
        );
        const user = userEvent.setup();
        render(
            <Connections
                tools={[
                    tool({
                        id: 'follow-up-boss',
                        name: 'Follow Up Boss',
                        category: 'crm',
                        group: 'crm',
                        connects_with: 'api_key',
                        purpose: 'Contacts, notes and tasks, both ways.',
                    }),
                ]}
                connections={[]}
            />,
        );

        const card = screen.getByRole('article', { name: 'Follow Up Boss' });
        expect(
            within(card).queryByRole('link', {
                name: 'Connect Follow Up Boss',
            }),
        ).not.toBeInTheDocument();
        await user.click(
            within(card).getByRole('button', {
                name: 'Connect Follow Up Boss',
            }),
        );
        await user.type(
            within(card).getByLabelText('Your Follow Up Boss API key'),
            'fka_demo_123',
        );
        await user.click(within(card).getByRole('button', { name: 'Connect' }));

        expect(fetchMock).toHaveBeenCalledWith(
            '/api/v1/connections',
            expect.objectContaining({
                method: 'POST',
                body: JSON.stringify({
                    integration: 'follow-up-boss',
                    api_key: 'fka_demo_123',
                }),
            }),
        );
        expect(toast.success).toHaveBeenCalledWith(
            'Follow Up Boss is connected.',
        );
        fetchMock.mockRestore();
    });
});
