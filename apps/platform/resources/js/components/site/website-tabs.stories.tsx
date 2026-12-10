import type { Meta, StoryObj } from '@storybook/react-vite';
import { WebsiteTabs } from '@/components/site/website-tabs';

/** The website area's tabs in the super admin back office (S22). */
const meta = {
    title: 'Website/Admin tabs',
    component: WebsiteTabs,
    parameters: { layout: 'padded' },
    args: { current: 'pages', newRequests: 3 },
} satisfies Meta<typeof WebsiteTabs>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Pages: Story = {};
export const Requests: Story = {
    args: { current: 'requests', newRequests: 0 },
};
