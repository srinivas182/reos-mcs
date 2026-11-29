import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect, within } from 'storybook/test';
import { noMembers, texasCe, texasMembers } from './fixtures';
import { MemberCePanel } from './member-ce';
import { MembersPanel } from './members';

const meta = {
    title: 'Associations/Members and member CE',
    component: MembersPanel,
    args: {
        board: texasMembers,
        filters: { q: null, status: null },
        routes: { sync: '#', import: '#', preview: '#' },
        onChanged: () => undefined,
        onFilter: () => undefined,
    },
} satisfies Meta<typeof MembersPanel>;

export default meta;

type Story = StoryObj<typeof meta>;

/** Texas REALTORS® after a simulated sync. */
export const Members: Story = {
    play: async ({ canvasElement }) => {
        await expect(
            within(canvasElement).getByText(
                'Simulated membership data: nothing comes from the membership system yet.',
            ),
        ).toBeInTheDocument();
    },
};

/** Before the first sync. */
export const NoMembers: Story = { args: { board: noMembers } };

/** A search with no match. */
export const NoMatch: Story = {
    args: {
        board: { ...texasMembers, members: [], total: 0 },
        filters: { q: 'zzz', status: null },
    },
};

/** Member CE: overdue and behind first. */
export const MemberCe: Story = {
    render: () => (
        <MemberCePanel
            ce={texasCe}
            filter={null}
            nudgeUrl="#"
            onFilter={() => undefined}
            onChanged={() => undefined}
        />
    ),
};

/** Member CE filtered to one state with nobody in it. */
export const MemberCeEmpty: Story = {
    render: () => (
        <MemberCePanel
            ce={{ ...texasCe, members: [] }}
            filter="done"
            nudgeUrl="#"
            onFilter={() => undefined}
            onChanged={() => undefined}
        />
    ),
};
