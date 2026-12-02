import { render as baseRender, screen } from '@testing-library/react';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';
import { describe, expect, it } from 'vitest';
import { i18n } from '@/lib/i18n';
import { HealthBoard } from './board';
import { health } from './fixtures';

const render = (ui: ReactElement) =>
    baseRender(<I18nextProvider i18n={i18n}>{ui}</I18nextProvider>);

describe('Platform health (B18.2)', () => {
    it('shows open alerts, services, queues, errors and what the apps see', () => {
        render(
            <HealthBoard
                health={health}
                manageHref={(id) => `/admin/integrations/${id}`}
            />,
        );

        expect(screen.getByText('SkySlope is paused')).toBeInTheDocument();
        expect(
            screen.getByText('Queue connections has 612 jobs waiting'),
        ).toBeInTheDocument();
        expect(screen.getByText('All services healthy')).toBeInTheDocument();
        expect(screen.getByText('Uptime 30 days: 99.98%')).toBeInTheDocument();
        expect(screen.getByText('Failed jobs: 2')).toBeInTheDocument();
        expect(screen.getByText('0.2% of requests')).toBeInTheDocument();
        expect(
            screen.getByText('Paused for everyone: SkySlope'),
        ).toBeInTheDocument();
        expect(screen.getByText('Paused by RealPod')).toBeInTheDocument();
        expect(screen.getByText(/2 failures in a row/)).toBeInTheDocument();
        expect(
            screen.getByRole('link', { name: 'Manage Follow Up Boss' }),
        ).toHaveAttribute('href', '/admin/integrations/follow-up-boss');
    });
});
