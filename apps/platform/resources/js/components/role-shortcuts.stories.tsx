import type { Meta, StoryObj } from '@storybook/react-vite';
import { RoleShortcuts } from '@/components/role-shortcuts';
import { roleNavigation } from '@/lib/navigation';

/** "Your work" on the dashboard (S23.1): the role's areas as large tiles. */
const meta = {
    title: 'Dashboard/Role shortcuts',
    component: RoleShortcuts,
    args: { items: roleNavigation('association_admin', { messages: true }) },
} satisfies Meta<typeof RoleShortcuts>;

export default meta;
type Story = StoryObj<typeof meta>;

/** Karen Webb at Texas REALTORS®: members, member CE, events, programs and more. */
export const Association: Story = {};

/** Ana Ruiz at Katy Home Loans: agents in her areas, profile, community and results. */
export const Provider: Story = {
    args: { items: roleNavigation('provider', { messages: true }) },
};

/** Dana Brooks, a brokerage mentor. */
export const Mentor: Story = {
    args: {
        items: roleNavigation('mentor', { messages: true, sessions: true }),
    },
};
