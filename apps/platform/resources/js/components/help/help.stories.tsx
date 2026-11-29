import type { Meta, StoryObj } from '@storybook/react-vite';
import { article, mine, others } from './fixtures';
import { HelpArticleView, HelpIndex } from './help-centre';

const meta = {
    title: 'Help/Help centre',
    component: HelpIndex,
    args: {
        query: '',
        results: null,
        mine,
        others,
        href: (slug: string) => `/help/${slug}`,
        onSearch: () => {},
    },
} satisfies Meta<typeof HelpIndex>;

export default meta;

type Story = StoryObj<typeof meta>;

/** An agent's help: their articles first, then the rest. */
export const ForYou: Story = {};

/** A search with results. */
export const Search: Story = {
    args: { query: 'calendar', results: [mine[0]] },
};

/** A search that finds nothing. */
export const NoResults: Story = { args: { query: 'zebra', results: [] } };

/** One article, with related articles and "Report a problem". */
export const Article: Story = {
    render: () => (
        <HelpArticleView article={article} href={(slug) => `/help/${slug}`} />
    ),
};
