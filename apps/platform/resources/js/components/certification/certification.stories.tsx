import type { Meta, StoryObj } from '@storybook/react-vite';
import { CertificationBoard } from './board';
import { board } from './fixtures';

const meta = {
    title: 'Back office/Integration certification',
    component: CertificationBoard,
    args: { board, onRun: () => {}, onReview: () => {} },
} satisfies Meta<typeof CertificationBoard>;

export default meta;

type Story = StoryObj<typeof meta>;

/** Follow Up Boss certified for the pilot; Dotloop waiting for its partner. */
export const Board: Story = {};

/** Before the register has connectors. */
export const Empty: Story = {
    args: {
        board: {
            rows: [],
            totals: { integrations: 0, simulator: 0, pilot: 0 },
        },
    },
};
