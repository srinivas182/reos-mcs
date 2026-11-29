import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect, within } from 'storybook/test';
import {
    EventsPanel,
    MyAssociationPanel,
    ProgramsPanel,
    ReportsView,
} from './activities';
import {
    avaAssociations,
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
