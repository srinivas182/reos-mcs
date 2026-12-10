import type { Meta, StoryObj } from '@storybook/react-vite';
import { SiteBlockView } from '@/components/site/site-blocks';
import {
    appBlock,
    contactBlock,
    ctaBlock,
    faqBlock,
    featuresBlock,
    heroBlock,
    packagesBlock,
    pathBlock,
    plans,
    showcaseBlock,
    statsBlock,
    textBlock,
} from '@/components/site/site-fixtures';

/** The sections a realpod.app page is built from (S22), as the website builder saves them. */
const meta = {
    title: 'Website/Sections',
    component: SiteBlockView,
    parameters: { layout: 'fullscreen' },
    args: { block: heroBlock, first: true },
} satisfies Meta<typeof SiteBlockView>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Hero: Story = {};
export const HeroWithoutPicture: Story = {
    args: {
        block: {
            ...heroBlock,
            settings: { ...heroBlock.settings, visual: 'none' },
        },
    },
};
export const CareerPath: Story = { args: { block: pathBlock, first: false } };
export const Features: Story = { args: { block: featuresBlock, first: false } };
export const Showcase: Story = { args: { block: showcaseBlock, first: false } };
export const ShowcasePictureFirst: Story = {
    args: {
        block: {
            ...showcaseBlock,
            settings: {
                ...showcaseBlock.settings,
                side: 'left',
                visual: 'readiness',
            },
        },
        first: false,
    },
};
export const Numbers: Story = { args: { block: statsBlock, first: false } };
export const Packages: Story = {
    args: { block: packagesBlock, plans, first: false },
};
/** No live plans for this buyer yet. */
export const PackagesComingSoon: Story = {
    args: { block: packagesBlock, plans: [], first: false },
};
export const Questions: Story = { args: { block: faqBlock, first: false } };
export const CallToAction: Story = { args: { block: ctaBlock, first: false } };
export const PhoneApp: Story = { args: { block: appBlock, first: false } };
export const Text: Story = { args: { block: textBlock, first: false } };
export const ContactForm: Story = {
    args: { block: contactBlock, first: false },
};
