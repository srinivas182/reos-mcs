import { render as baseRender, screen, within } from '@testing-library/react';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';
import { describe, expect, it } from 'vitest';
import { i18n } from '@/lib/i18n';
import { ProviderResultsView } from './results';
import { brooksResults } from './results-fixtures';

const render = (ui: ReactElement) =>
    baseRender(<I18nextProvider i18n={i18n}>{ui}</I18nextProvider>);

describe('Provider results (B21.4)', () => {
    it('shows how agents answered, connections, reply time and rating, newest month first', () => {
        render(<ProviderResultsView results={brooksResults} />);

        const tile = (label: string) =>
            screen.getByText(label).nextElementSibling?.textContent;
        expect(tile('Requests you sent')).toBe('24');
        expect(tile('Agents who said yes')).toBe('14');
        expect(tile('Yes rate')).toBe('64%');
        expect(tile('Agents you work with now')).toBe('19');
        expect(screen.getByText('38 minutes')).toBeInTheDocument();
        expect(screen.getByText('4.8 from 9 reviews')).toBeInTheDocument();

        const rows = within(screen.getByRole('table')).getAllByRole('row');
        expect(rows[1]).toHaveTextContent(/November 2026\s*421/);
        expect(screen.getByText(/never records them/)).toBeInTheDocument();
    });

    it('shows hours for slow replies, and an empty state before anything happens', () => {
        const { unmount } = render(
            <ProviderResultsView
                results={{ ...brooksResults, reply_minutes: 300 }}
            />,
        );
        expect(screen.getByText('5 hours')).toBeInTheDocument();
        unmount();

        render(
            <ProviderResultsView
                results={{
                    ...brooksResults,
                    totals: {
                        sent: 0,
                        accepted: 0,
                        declined: 0,
                        no_answer: 0,
                        waiting: 0,
                        connected: 0,
                        connections: 0,
                        files: 0,
                    },
                    rating: { average: null, count: 0 },
                }}
            />,
        );
        expect(screen.getByText('No results yet')).toBeInTheDocument();
    });
});
