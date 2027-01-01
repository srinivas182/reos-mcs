import { render as baseRender, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { i18n } from '@/lib/i18n';
import IntegrationShow from '@/pages/admin/integrations/show';
import type { IntegrationDetail, IntegrationMode } from '@/types';

const patch = vi.fn();

vi.mock('@inertiajs/react', async (original) => ({
    ...(await original<typeof import('@inertiajs/react')>()),
    Head: () => null,
    usePage: () => ({
        url: '/admin/integrations/heygen/credentials',
        props: { errors: {} },
    }),
    router: {
        patch: (...args: unknown[]) => patch(...args),
        post: vi.fn(),
        delete: vi.fn(),
    },
}));

const field = (key: string, secret = false, required = false) => ({
    key,
    secret,
    required,
    kind: 'text' as const,
    default: null,
});

const heygen = (
    mode: IntegrationMode,
    keys: { sandbox: boolean; live: boolean },
): IntegrationDetail => ({
    id: 'heygen',
    name: 'HeyGen (AI avatar lessons)',
    purpose: 'Render AI avatar lesson videos.',
    kind: 'platform_service',
    category: 'ai',
    approval: 'approved',
    personal_data: true,
    needs_keys: true,
    mode,
    paused_at: null,
    keys,
    catalogue: null,
    sandbox_notes: 'Buy a small amount of API credits.',
    build_sprint: 7,
    auth: 'api_key',
    accounts: 'platform',
    has_test_system: true,
    redirect_url: null,
    fields: [field('api_key', true, true), field('course_lead_avatar_id')],
    credentials: {
        sandbox: keys.sandbox
            ? { api_key: { saved: true, value: null, last4: 'eR4z' } }
            : {},
        live: {},
    },
    checks: { sandbox: null, live: null },
    modes: [
        { value: 'off', available: true, reason: null },
        { value: 'simulator', available: true, reason: null },
        {
            value: 'sandbox',
            available: keys.sandbox,
            reason: keys.sandbox ? null : 'integrations.mode.needsSandboxKeys',
        },
        {
            value: 'live',
            available: false,
            reason: keys.live
                ? 'integrations.mode.needsLiveTest'
                : 'integrations.mode.needsLiveKeys',
        },
    ],
});

const render = (ui: ReactElement) =>
    baseRender(<I18nextProvider i18n={i18n}>{ui}</I18nextProvider>);

const page = (integration: IntegrationDetail) => (
    <IntegrationShow
        integration={integration}
        activity={[]}
        tab="credentials"
        catalogue={null}
        health={{
            connected: 0,
            reconnect: 0,
            failing: 0,
            runs: 0,
            success: null,
        }}
    />
);

describe('integration keys (screen 65, S23.22)', () => {
    beforeEach(() => patch.mockClear());

    it('shows one keys form: the one for the system it runs on', () => {
        render(page(heygen('sandbox', { sandbox: true, live: false })));

        expect(
            screen.getByRole('heading', { name: 'Test keys' }),
        ).toBeInTheDocument();
        expect(
            screen.queryByRole('heading', { name: 'Live keys' }),
        ).not.toBeInTheDocument();
        expect(screen.getByText('Saved, ends in eR4z')).toBeInTheDocument();
    });

    it('opens the live keys from the Live tile, and saving says it goes live', async () => {
        const user = userEvent.setup();
        render(page(heygen('sandbox', { sandbox: true, live: false })));

        await user.click(screen.getByRole('radio', { name: /Live/ }));

        expect(
            screen.getByRole('heading', { name: 'Live keys' }),
        ).toBeInTheDocument();
        expect(
            screen.getByText(
                'Add your live keys and save. RealPod then runs live.',
            ),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('button', { name: 'Save and go live' }),
        ).toBeInTheDocument();
        // Nothing switched yet: the keys come first.
        expect(patch).not.toHaveBeenCalled();
    });

    it('on demo data, needs no keys but lets them be edited without switching', async () => {
        const user = userEvent.setup();
        render(page(heygen('simulator', { sandbox: true, live: false })));

        expect(screen.getByText(/Demo data needs no keys/)).toBeInTheDocument();
        const test = screen.getByRole('button', { name: /Test keys/ });
        expect(within(test).getByText('Keys saved')).toBeInTheDocument();

        await user.click(test);
        expect(
            screen.getByRole('heading', { name: 'Test keys' }),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('button', { name: 'Close' }),
        ).toBeInTheDocument();
        expect(patch).not.toHaveBeenCalled();
    });

    it('switches straight away to a mode whose keys are saved', async () => {
        const user = userEvent.setup();
        render(page(heygen('simulator', { sandbox: true, live: false })));

        await user.click(screen.getByRole('radio', { name: /Test account/ }));

        expect(patch).toHaveBeenCalledWith(
            expect.stringContaining('/admin/integrations/heygen/mode'),
            { mode: 'sandbox' },
            expect.anything(),
        );
    });
});
