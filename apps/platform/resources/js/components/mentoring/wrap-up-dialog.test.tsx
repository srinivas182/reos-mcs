import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { I18nextProvider } from 'react-i18next';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { i18n } from '@/lib/i18n';
import { WrapUpDialog } from './wrap-up-dialog';

describe('WrapUpDialog (S23.5, B094)', () => {
    afterEach(() => vi.restoreAllMocks());

    it('loads the draft and sends the summary with the action items', async () => {
        const calls: { url: string; body: unknown }[] = [];
        vi.spyOn(globalThis, 'fetch').mockImplementation(
            async (input, init) => {
                const url =
                    typeof input === 'string'
                        ? input
                        : input instanceof URL
                          ? input.href
                          : input.url;
                if (init?.method === 'POST') {
                    calls.push({
                        url,
                        body: JSON.parse(
                            typeof init.body === 'string' ? init.body : '{}',
                        ),
                    });
                    return new Response(JSON.stringify({ data: { sent: 1 } }), {
                        status: 200,
                        headers: { 'Content-Type': 'application/json' },
                    });
                }
                return new Response(
                    JSON.stringify({
                        data: {
                            summary: 'We worked on the CE plan.',
                            tasks: [
                                {
                                    title: 'Book Legal Update II',
                                    due_date: '2026-12-22',
                                },
                            ],
                            engine: 'script',
                        },
                    }),
                    {
                        status: 200,
                        headers: { 'Content-Type': 'application/json' },
                    },
                );
            },
        );
        const onSent = vi.fn();

        render(
            <I18nextProvider i18n={i18n}>
                <WrapUpDialog
                    booking="0b3c1f5e-0000-4000-8000-000000000001"
                    mentee="Omar Haddad"
                    topic="Getting back on track with CE and leads"
                    onClose={() => undefined}
                    onSent={onSent}
                />
            </I18nextProvider>,
        );

        expect(
            await screen.findByDisplayValue('We worked on the CE plan.'),
        ).toBeInTheDocument();
        expect(
            screen.getByDisplayValue('Book Legal Update II'),
        ).toBeInTheDocument();
        await userEvent.click(
            screen.getByRole('button', { name: 'Send to to-dos' }),
        );

        await waitFor(() => expect(onSent).toHaveBeenCalled());
        expect(calls[0]?.url).toContain(
            '/bookings/0b3c1f5e-0000-4000-8000-000000000001/tasks',
        );
        expect(calls[0]?.body).toMatchObject({
            summary: 'We worked on the CE plan.',
            tasks: [{ title: 'Book Legal Update II', due_date: '2026-12-22' }],
        });
    });
});
