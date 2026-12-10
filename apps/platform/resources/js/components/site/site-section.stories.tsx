import type { Meta, StoryObj } from '@storybook/react-vite';
import { SectionHeading, SiteSection } from '@/components/site/site-section';

/** A band of a website page (S22): plain page, blueprint paper or the ink band. */
const meta = {
    title: 'Website/Section band',
    component: SiteSection,
    parameters: { layout: 'fullscreen' },
    args: {
        tone: 'blueprint',
        labelledBy: 'band-title',
        children: (
            <SectionHeading
                id="band-title"
                title="Study like the exam is next week"
                intro="Every lesson comes in English and Spanish, with an AI tutor that answers from your course material."
            />
        ),
    },
} satisfies Meta<typeof SiteSection>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Blueprint: Story = {};
export const Plain: Story = { args: { tone: 'plain' } };
export const Ink: Story = {
    args: {
        tone: 'ink',
        children: (
            <SectionHeading
                id="band-title"
                title="Built for Texas, from the first lesson"
                intro="180 hours of qualifying education, tracked hour by hour."
                onInk
            />
        ),
    },
};
