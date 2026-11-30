import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect, within } from 'storybook/test';
import {
    EventsPanel,
    MyAssociationPanel,
    ProgramsPanel,
    ReportsView,
} from './activities';
import { EventDetails } from './event-page';
import {
    avaAssociations,
    publicConference,
    texasPrograms,
    texasReports,
    texasSponsorships,
    winterEvents,
} from './fixtures';

const eventRoutes = {
    store: '#',
    destroy: () => '#',
    roster: () => '#',
    attendance: () => '#',
};

const meta = {
    title: 'Associations/Events, programs and reports',
    component: EventsPanel,
    args: {
        events: winterEvents,
        routes: eventRoutes,
        onChanged: () => undefined,
    },
} satisfies Meta<typeof EventsPanel>;

export default meta;

type Story = StoryObj<typeof meta>;

/** The Winter Conference with Legal Update I for CE, and an online forecast. */
export const Events: Story = {
    play: async ({ canvasElement }) => {
        await expect(
            within(canvasElement).getByText(
                'Counts for 4 CE hours (course TREC 40123).',
            ),
        ).toBeInTheDocument();
    },
};

export const NoEvents: Story = { args: { events: [] } };

export const Programs: Story = {
    render: () => (
        <ProgramsPanel
            programs={texasPrograms}
            sponsorships={texasSponsorships}
            routes={{
                store: '#',
                status: () => '#',
                enrolments: () => '#',
                completion: () => '#',
            }}
            onChanged={() => undefined}
        />
    ),
};

export const NoProgramsOrSponsorship: Story = {
    render: () => (
        <ProgramsPanel
            programs={[]}
            sponsorships={{ credits: 0, seats: 0, funded: false, codes: [] }}
            routes={{
                store: '#',
                status: () => '#',
                enrolments: () => '#',
                completion: () => '#',
            }}
            onChanged={() => undefined}
        />
    ),
};

export const Reports: Story = {
    render: () => <ReportsView reports={texasReports} />,
};

/** Ava's association: register for events and join a program. */
export const MyAssociation: Story = {
    render: () => (
        <MyAssociationPanel
            associations={avaAssociations}
            routes={{ register: () => '#', enrol: () => '#' }}
            onChanged={() => undefined}
        />
    ),
};

export const NotAMember: Story = {
    render: () => (
        <MyAssociationPanel
            associations={[]}
            routes={{ register: () => '#', enrol: () => '#' }}
            onChanged={() => undefined}
        />
    ),
};

/** A paid event's page, for an agent who isn't a member (C21.7): the public price. */
export const PaidEventPage: StoryObj<typeof EventDetails> = {
    render: (args) => <EventDetails {...args} />,
    args: {
        association: 'Texas REALTORS®',
        member: false,
        event: publicConference,
        url: '#',
        onChanged: () => undefined,
    },
    play: async ({ canvasElement }) => {
        const canvas = within(canvasElement);
        await expect(
            canvas.getByText('Members $45 · Everyone else $95'),
        ).toBeInTheDocument();
        await expect(
            canvas.getByRole('button', { name: 'Register for $95' }),
        ).toBeInTheDocument();
    },
};

/** A member with a held seat: finish paying, or give it up. */
export const HeldSeat: StoryObj<typeof EventDetails> = {
    render: (args) => <EventDetails {...args} />,
    args: {
        association: 'Texas REALTORS®',
        member: true,
        event: { ...winterEvents[0], mine: 'held', checkout_url: '#' },
        url: '#',
        onChanged: () => undefined,
    },
    play: async ({ canvasElement }) => {
        await expect(
            within(canvasElement).getByRole('button', {
                name: 'Finish paying $45',
            }),
        ).toBeInTheDocument();
    },
};
