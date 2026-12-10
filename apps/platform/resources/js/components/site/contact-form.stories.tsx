import type { Meta, StoryObj } from '@storybook/react-vite';
import { ContactForm } from '@/components/site/contact-form';
import { SiteVisitContext } from '@/components/site/site-words';

/** The contact and demo request form on realpod.app/contact (S22). */
const meta = {
    title: 'Website/Contact form',
    component: ContactForm,
    parameters: { layout: 'padded' },
    decorators: [
        (Story) => (
            <div className="max-w-2xl">
                <Story />
            </div>
        ),
    ],
    args: {
        success:
            'Thank you. Your message is with our team, and we will reply by email.',
    },
} satisfies Meta<typeof ContactForm>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Empty: Story = {};

/** After sending: the thank-you note replaces the form. */
export const Sent: Story = {
    decorators: [
        (Story) => (
            <SiteVisitContext value={{ state: 'Texas', contactSent: true }}>
                <Story />
            </SiteVisitContext>
        ),
    ],
};
