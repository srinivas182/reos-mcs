import { render as baseRender, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { i18n } from '@/lib/i18n';
import { EventsPanel, MyAssociationPanel, ProgramsPanel } from './activities';
import {
    avaAssociations,
    texasPrograms,
    texasSponsorships,
    winterEvents,
} from './fixtures';

const api = vi.hoisted(() => ({
    getJson: vi.fn(),
    postJson: vi.fn(),
    putJson: vi.fn(),
    deleteJson: vi.fn(),
}));
vi.mock('@/lib/content', () => api);
const toast = vi.hoisted(() =>
    Object.assign(vi.fn(), { success: vi.fn(), error: vi.fn() }),
);
vi.mock('sonner', () => ({ toast }));

const render = (ui: ReactElement) =>
    baseRender(<I18nextProvider i18n={i18n}>{ui}</I18nextProvider>);

describe('Association events and programs (A18.1b)', () => {
    beforeEach(() => vi.clearAllMocks());

    it('saves attendance, which issues CE', async () => {
        api.getJson.mockResolvedValue({
            data: [{ id: 11, name: 'Ava Nguyen', attended: false }],
        });
        api.putJson.mockResolvedValue({ data: { attended: 1, ce_issued: 1 } });
        render(
            <EventsPanel
                events={winterEvents}
                routes={{
                    store: '/e',
                    destroy: (id) => `/e/${id}`,
                    roster: (id) => `/e/${id}/r`,
                    attendance: (id) => `/e/${id}/a`,
                }}
                onChanged={() => undefined}
            />,
        );

        expect(screen.getByText('Not for CE.')).toBeInTheDocument();
        await userEvent.click(
            screen.getAllByRole('button', { name: "Who's registered" })[0]!,
        );
        await userEvent.click(await screen.findByLabelText('Ava Nguyen came'));
        await userEvent.click(
            screen.getByRole('button', { name: 'Save attendance' }),
        );
        expect(api.putJson).toHaveBeenCalledWith('/e/e1/a', { user_ids: [11] });
        expect(toast.success).toHaveBeenCalledWith(
            'Attendance saved: 1 came, 1 CE completions issued.',
        );
    });

    it('creates a program and closes another', async () => {
        api.postJson.mockResolvedValue({ data: { id: 'p3' } });
        api.putJson.mockResolvedValue({ status: 'closed' });
        render(
            <ProgramsPanel
                programs={texasPrograms}
                sponsorships={texasSponsorships}
                routes={{
                    store: '/p',
                    status: (id) => `/p/${id}/s`,
                    enrolments: (id) => `/p/${id}/e`,
                    completion: (id) => `/p/${id}/c`,
                }}
                onChanged={() => undefined}
            />,
        );

        expect(
            screen.getByText('TXR-CAND-2027 · 80 of 200 used'),
        ).toBeInTheDocument();
        await userEvent.type(
            screen.getByLabelText('Title'),
            'Broker Breakfast Series',
        );
        await userEvent.click(
            screen.getByRole('button', { name: 'Create a program' }),
        );
        expect(api.postJson).toHaveBeenCalledWith(
            '/p',
            expect.objectContaining({
                title: 'Broker Breakfast Series',
                audience: 'all',
            }),
        );
        await userEvent.click(
            screen.getByRole('button', {
                name: 'Close New Agent Success Program',
            }),
        );
        expect(api.putJson).toHaveBeenCalledWith('/p/p1/s', {
            status: 'closed',
        });
    });

    it('lets a member register and join', async () => {
        const assign = vi.fn();
        vi.stubGlobal('location', { href: window.location.href, assign });
        api.postJson
            .mockResolvedValueOnce({
                status: 'held',
                checkout_url: '/checkout/9',
            })
            .mockResolvedValue({});
        render(
            <MyAssociationPanel
                associations={avaAssociations}
                routes={{
                    register: (id) => `/r/${id}`,
                    enrol: (id) => `/en/${id}`,
                }}
                onChanged={() => undefined}
            />,
        );

        expect(
            screen.getByRole('link', { name: 'Join online' }),
        ).toHaveAttribute('href', 'https://meet.example.com/forecast');
        // A paid event (C21.7): the member price, then checkout.
        expect(
            screen.getByText('Members $45 · Everyone else $95'),
        ).toBeInTheDocument();
        await userEvent.click(
            screen.getByRole('button', { name: 'Register for $45' }),
        );
        expect(api.postJson).toHaveBeenCalledWith('/r/e1');
        expect(assign).toHaveBeenCalledWith('/checkout/9');
        vi.unstubAllGlobals();
        await userEvent.click(
            screen.getByRole('button', { name: 'Join program' }),
        );
        expect(api.postJson).toHaveBeenLastCalledWith('/en/p1');
    });

    it('offers to finish paying for a held seat, and says when an event is for members (C21.7)', async () => {
        const assign = vi.fn();
        vi.stubGlobal('location', { href: window.location.href, assign });
        const held = {
            ...winterEvents[0],
            mine: 'held',
            checkout_url: '/checkout/9',
        };
        render(
            <MyAssociationPanel
                associations={[
                    {
                        ...avaAssociations[0],
                        events: [
                            held,
                            {
                                ...winterEvents[1],
                                mine: null,
                                price: { member: null, public: null },
                                my_price: null,
                            },
                        ],
                    },
                ]}
                routes={{
                    register: (id) => `/r/${id}`,
                    enrol: (id) => `/en/${id}`,
                }}
                onChanged={() => undefined}
            />,
        );
        await userEvent.click(
            screen.getByRole('button', { name: 'Finish paying $45' }),
        );
        expect(assign).toHaveBeenCalledWith('/checkout/9');
        expect(
            screen.getByText('This event is for members of the association.'),
        ).toBeInTheDocument();
        vi.unstubAllGlobals();
    });

    it('lets the association set a member price and a public price', async () => {
        api.postJson.mockResolvedValue({});
        render(
            <EventsPanel
                events={winterEvents}
                routes={{
                    store: '/e',
                    destroy: (id) => `/e/${id}`,
                    roster: (id) => `/e/${id}/r`,
                    attendance: (id) => `/e/${id}/a`,
                }}
                onChanged={() => undefined}
            />,
        );
        await userEvent.type(
            screen.getByLabelText('Title'),
            'Winter Conference',
        );
        await userEvent.type(
            screen.getByLabelText(/^Starts/),
            '2026-12-03T09:00',
        );
        await userEvent.type(screen.getByLabelText('Member price ($)'), '45');
        await userEvent.type(screen.getByLabelText('Public price ($)'), '95');
        await userEvent.click(
            screen.getByRole('button', { name: 'Schedule an event' }),
        );
        expect(api.postJson).toHaveBeenCalledWith(
            '/e',
            expect.objectContaining({
                member_price_cents: 4500,
                public_price_cents: 9500,
            }),
        );
        expect(
            screen.getByRole('button', { name: 'Copy the event link' }),
        ).toBeInTheDocument();
    });
});
