import type { Meta, StoryObj } from '@storybook/react-vite';
import { decided, providerReviews, waiting } from './fixtures';
import { ProviderReviewsList } from './provider-reviews';
import { ModerationQueue } from './queue';

const meta = {
    title: 'Back office/Moderation',
    component: ModerationQueue,
    args: { waiting, decided, onDecide: () => {} },
} satisfies Meta<typeof ModerationQueue>;

export default meta;

type Story = StoryObj<typeof meta>;

/** A reported provider review and agent feedback waiting for REOS. */
export const Queue: Story = {};

/** Nothing to review. */
export const Empty: Story = { args: { waiting: [], decided: [] } };

/** A provider's reviews, one reported. */
export const ProviderReviewsStory: Story = {
    name: 'Provider reviews',
    render: () => (
        <ProviderReviewsList
            reviews={providerReviews}
            onReport={() => {}}
            onUndo={() => {}}
        />
    ),
};

/** A provider with no reviews yet. */
export const NoProviderReviews: Story = {
    render: () => (
        <ProviderReviewsList
            reviews={{ average: null, count: 0, reviews: [] }}
            onReport={() => {}}
            onUndo={() => {}}
        />
    ),
};
