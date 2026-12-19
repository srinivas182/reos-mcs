import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect, within } from 'storybook/test';
import { RoleSummary } from './role-summary';

const meta = {
    title: 'Dashboard/Role summary',
    component: RoleSummary,
} satisfies Meta<typeof RoleSummary>;

export default meta;

type Story = StoryObj<typeof meta>;

/** Ana Ruiz, loan officer (guide 07): her network today. */
export const Provider: Story = {
    args: {
        id: 'provider-today',
        title: 'Your network today',
        items: [
            {
                key: 'waiting',
                label: 'requests waiting for an answer',
                value: 2,
                href: '/provider/agents',
            },
            {
                key: 'connections',
                label: 'agents connected with you',
                value: 3,
                href: '/provider/results',
            },
            {
                key: 'files',
                label: 'file shared with you',
                value: 1,
                href: '/provider/files',
            },
        ],
    },
    play: async ({ canvasElement }) => {
        const canvas = within(canvasElement);
        await expect(
            canvas.getByRole('link', { name: /requests waiting/ }),
        ).toHaveAttribute('href', '/provider/agents');
    },
};

/** Karen Webb, Texas REALTORS® (guide 08): members, CE and events. */
export const Association: Story = {
    args: {
        id: 'association-today',
        title: 'Your association today',
        items: [
            {
                key: 'active',
                label: 'active members',
                value: 18,
                href: '/association/members',
            },
            {
                key: 'behind',
                label: 'members behind on CE',
                value: 4,
                href: '/association/member-ce',
            },
            {
                key: 'events',
                label: 'events coming up',
                value: 2,
                href: '/association/events',
            },
        ],
    },
};
