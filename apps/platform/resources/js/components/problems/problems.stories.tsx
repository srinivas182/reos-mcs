import type { Meta, StoryObj } from '@storybook/react-vite';
import { assignees, reports, summary } from './fixtures';
import { FixList } from './fix-list';
import { ReportProblemSheet } from './report-problem-sheet';

const meta = {
    title: 'Beta/Fix list',
    component: FixList,
    args: {
        summary,
        reports,
        filter: { day: null, status: 'open' },
        assignees,
        screenshotUrl: () => '#',
        onFilter: () => {},
        onTriage: () => {},
    },
} satisfies Meta<typeof FixList>;

export default meta;

type Story = StoryObj<typeof meta>;

/** Open reports, a blocker first, with the done-when on top. */
export const Open: Story = {};

/** The done-when met: no blockers, the top ease-of-use issues fixed. */
export const Done: Story = {
    args: {
        summary: {
            ...summary,
            open_blockers: 0,
            open: 0,
            ease: { fixed: 10, total: 10 },
            top: [],
        },
        reports: [],
    },
};

/** "Report a problem", as it opens from the person menu. */
export const ReportSheet: Story = {
    render: () => (
        <ReportProblemSheet open onOpenChange={() => {}} onSend={() => {}} />
    ),
};
