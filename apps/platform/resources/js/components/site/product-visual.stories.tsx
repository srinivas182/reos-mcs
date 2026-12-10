import type { Meta, StoryObj } from '@storybook/react-vite';
import { ProductVisual } from '@/components/site/product-visual';

/** Pictures of RealPod for the website (S22), drawn from the design tokens. */
const meta = {
    title: 'Website/Product pictures',
    component: ProductVisual,
    parameters: { layout: 'padded' },
    decorators: [
        (Story) => (
            <div className="max-w-xl">
                <Story />
            </div>
        ),
    ],
    args: { visual: 'plat' },
} satisfies Meta<typeof ProductVisual>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Plat: Story = {};
export const Lesson: Story = { args: { visual: 'lesson' } };
export const Readiness: Story = { args: { visual: 'readiness' } };
export const Compliance: Story = { args: { visual: 'compliance' } };
export const Today: Story = { args: { visual: 'today' } };
export const Approvals: Story = { args: { visual: 'approvals' } };
export const Recruiting: Story = { args: { visual: 'recruiting' } };
export const Classes: Story = { args: { visual: 'classes' } };
export const Events: Story = { args: { visual: 'events' } };
export const Directory: Story = { args: { visual: 'directory' } };
