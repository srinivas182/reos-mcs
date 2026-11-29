import type { Meta, StoryObj } from '@storybook/react-vite';
import { insights, reviews, students } from './fixtures';
import { InsightsView } from './insights';
import { ReviewsList } from './reviews';
import { StudentsList } from './students';

const meta = {
    title: 'Teaching/Insights, students and reviews',
    component: InsightsView,
    args: { insights, onNudge: () => {} },
} satisfies Meta<typeof InsightsView>;

export default meta;

type Story = StoryObj<typeof meta>;

/** Dr. Rachel Hughes's most-missed topics across her courses. */
export const Insights: Story = {};

/** Before students have answered enough practice questions. */
export const NoInsightsYet: Story = {
    args: {
        insights: { ...insights, answers: 0, topics: [], questions: [] },
    },
};

/** Her students, at risk first. */
export const Students: Story = {
    render: () => <StudentsList students={students} />,
};

/** No students yet. */
export const NoStudents: Story = {
    render: () => <StudentsList students={[]} />,
};

/** Session reviews with a reply. */
export const Reviews: Story = {
    render: () => <ReviewsList reviews={reviews} onReply={() => {}} />,
};

/** No reviews yet. */
export const NoReviews: Story = {
    render: () => (
        <ReviewsList
            reviews={{ average: null, count: 0, stars: {}, reviews: [] }}
            onReply={() => {}}
        />
    ),
};
