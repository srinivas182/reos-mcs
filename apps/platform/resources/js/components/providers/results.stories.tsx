import type { Meta, StoryObj } from '@storybook/react-vite';
import { ProviderResultsView } from './results';
import { brooksResults } from './results-fixtures';

const meta = {
    title: 'Providers/Results',
    component: ProviderResultsView,
    args: { results: brooksResults },
} satisfies Meta<typeof ProviderResultsView>;

export default meta;
type Story = StoryObj<typeof meta>;

/** Tina Brooks, a transaction coordinator, after six months in Houston. */
export const Results: Story = {};

/** A provider who has just joined. */
export const NoResultsYet: Story = {
    args: {
        results: {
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
            rate: null,
            reply_minutes: null,
            rating: { average: null, count: 0 },
            months: brooksResults.months.map((m) => ({
                ...m,
                sent: 0,
                accepted: 0,
                connected: 0,
            })),
        },
    },
};
