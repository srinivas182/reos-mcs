import { render as baseRender, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';
import { describe, expect, it, vi } from 'vitest';
import { i18n } from '@/lib/i18n';
import IntegrationsIndex from '@/pages/admin/integrations/index';
import type { IntegrationSummary } from '@/types';

vi.mock('@inertiajs/react', async (original) => ({
    ...(await original<typeof import('@inertiajs/react')>()),
    Head: () => null,
}));

const base = {
    approval: 'approved',
    personal_data: false,
    needs_keys: true,
    mode: 'sandbox',
    paused_at: null,
    keys: { sandbox: true, live: false },
} as const;

const integrations: IntegrationSummary[] = [
    {
        ...base,
        id: 'salesforce',
        name: 'Salesforce',
        purpose: 'Sync contacts agents already keep in Salesforce.',
        kind: 'integration',
        category: 'crm',
        catalogue: {
            status: 'enabled',
            states: null,
            roles: null,
            plans: null,
            connected: 0,
            demand: 0,
        },
    },
    {
        ...base,
        id: 'heygen',
        name: 'HeyGen (AI avatar lessons)',
        purpose: 'Render AI avatar lesson videos from approved scripts.',
        kind: 'platform_service',
        category: 'ai',
        catalogue: null,
    },
];

const render = (ui: ReactElement) =>
    baseRender(<I18nextProvider i18n={i18n}>{ui}</I18nextProvider>);

describe('integrations catalogue (screen 64)', () => {
    it('finds platform services from the All tab when searching (S23.21)', async () => {
        const user = userEvent.setup();
        render(<IntegrationsIndex integrations={integrations} />);

        // Without a search, All lists the tools people connect, not platform services.
        expect(screen.getByText('Salesforce')).toBeInTheDocument();
        expect(
            screen.queryByText('HeyGen (AI avatar lessons)'),
        ).not.toBeInTheDocument();

        await user.type(screen.getByRole('searchbox'), 'heygen');

        expect(
            await screen.findByText('HeyGen (AI avatar lessons)'),
        ).toBeInTheDocument();
        expect(screen.queryByText('Salesforce')).not.toBeInTheDocument();
    });
});
