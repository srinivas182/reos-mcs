import type { Meta, StoryObj } from '@storybook/react-vite';
import { PostBody } from '@/components/site/post-body';

/** A blog post's text on realpod.app/blog (S22): paragraphs, headings and lists. */
const meta = {
    title: 'Website/Post body',
    component: PostBody,
    parameters: { layout: 'padded' },
    decorators: [
        (Story) => (
            <div className="max-w-2xl">
                <Story />
            </div>
        ),
    ],
    args: {
        text: "Getting licensed in Texas follows a clear path set by TREC.\n\n## Complete 180 hours of qualifying education\n\nTexas requires six 30-hour courses:\n\n- Principles of Real Estate I\n- Principles of Real Estate II\n- Law of Agency\n\nRules change, so check TREC's website before you start.",
    },
} satisfies Meta<typeof PostBody>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Guide: Story = {};
