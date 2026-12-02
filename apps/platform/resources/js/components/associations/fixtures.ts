import type {
    AssociationEventRow,
    AssociationReports,
    MemberCe,
    MembersBoard,
    MyAssociation,
    ProgramRow,
    Sponsorships,
} from './types';

/** Texas REALTORS® after a simulated sync. */
export const texasMembers: MembersBoard = {
    counts: { active: 18, suspended: 1, dropped: 0, linked: 2, unlinked: 16 },
    last_sync: {
        source: 'simulator',
        status: 'done',
        added: 19,
        updated: 0,
        dropped: 0,
        linked: 1,
        error: null,
        at: '2026-11-23T07:40:00Z',
    },
    members: [
        {
            id: 1,
            nrds_id: '108412233',
            name: 'Marcus Bell',
            email: 'marcus.bell@members.texasrealtors.example',
            member_type: 'realtor',
            status: 'active',
            local_association: 'Austin Board of REALTORS®',
            office_name: null,
            linked: false,
            synced_at: '2026-11-23T07:40:00Z',
        },
        {
            id: 2,
            nrds_id: '146720915',
            name: 'James Miller',
            email: 'james.miller@demo.reos.test',
            member_type: 'realtor',
            status: 'active',
            local_association: 'Houston Association of REALTORS®',
            office_name: 'Lone Star Realty',
            linked: true,
            synced_at: '2026-11-23T07:40:00Z',
        },
        {
            id: 3,
            nrds_id: '173300418',
            name: 'Noah Fisher',
            email: 'noah.fisher@members.texasrealtors.example',
            member_type: 'realtor',
            status: 'suspended',
            local_association: 'MetroTex Association of REALTORS®',
            office_name: null,
            linked: false,
            synced_at: '2026-11-23T07:40:00Z',
        },
    ],
    total: 19,
    mode: 'simulator',
};

export const noMembers: MembersBoard = {
    counts: { active: 0, suspended: 0, dropped: 0, linked: 0, unlinked: 0 },
    last_sync: null,
    members: [],
    total: 0,
    mode: 'simulator',
};

export const texasCe: MemberCe = {
    counts: {
        done: 4,
        on_track: 9,
        behind: 2,
        overdue: 1,
        no_licence: 1,
        not_linked: 2,
    },
    members: [
        {
            id: 5,
            nrds_id: '190044121',
            name: 'Elena Torres',
            office_name: 'Bayou City Homes',
            ce: 'overdue',
            hours_done: 6,
            hours_required: 18,
            due_on: '2026-11-15',
            days_left: -8,
            nudged_at: null,
        },
        {
            id: 2,
            nrds_id: '146720915',
            name: 'James Miller',
            office_name: 'Lone Star Realty',
            ce: 'behind',
            hours_done: 4,
            hours_required: 18,
            due_on: '2027-02-28',
            days_left: 97,
            nudged_at: '2026-11-20T15:00:00Z',
        },
        {
            id: 7,
            nrds_id: '155510987',
            name: 'Grace Kim',
            office_name: 'Hill Country Realty',
            ce: 'on_track',
            hours_done: 12,
            hours_required: 18,
            due_on: '2027-08-31',
            days_left: 281,
            nudged_at: null,
        },
    ],
};

export const winterEvents: AssociationEventRow[] = [
    {
        id: 'e1',
        title: 'Legal Update I at Winter Conference',
        about: 'TREC Legal Update I, taught in person.',
        format: 'in_person',
        starts_at: '2026-12-03T15:00:00Z',
        minutes: 240,
        place: 'Austin Convention Center',
        join_url: null,
        capacity: 300,
        ce: {
            course_number: 'TREC 40123',
            hours: 4,
            course_code: 'legal_update_1',
        },
        status: 'scheduled',
        going: 212,
        attended: 0,
        mine: null,
        // Members $45, everyone else $95 (C21.7).
        price: { member: 4500, public: 9500 },
        my_price: 4500,
        checkout_url: null,
        share_url:
            'https://texas-realtors.realpod.app/association-events/01a2223d-9b3e-7ee5-91ce-c06e7eb2f501',
    },
    {
        id: 'e2',
        title: 'Market forecast 2027',
        about: null,
        format: 'online',
        starts_at: '2026-12-10T18:00:00Z',
        minutes: 60,
        place: null,
        join_url: 'https://meet.example.com/forecast',
        capacity: null,
        ce: null,
        status: 'scheduled',
        going: 480,
        attended: 0,
        mine: 'going',
        price: { member: null, public: null },
        my_price: 0,
        checkout_url: null,
        share_url: null,
    },
];

/** The conference as someone who isn't a member sees it (C21.7): the public price. */
export const publicConference: AssociationEventRow = {
    ...winterEvents[0],
    my_price: 9500,
};

export const texasPrograms: ProgramRow[] = [
    {
        id: 'p1',
        title: 'New Agent Success Program',
        about: 'Twelve weeks for agents in their first year.',
        audience: 'new_agents',
        starts_on: '2027-01-11',
        ends_on: '2027-04-05',
        capacity: 60,
        status: 'open',
        enrolled: 41,
        completed: 0,
        mine: null,
    },
    {
        id: 'p2',
        title: 'Leadership Academy',
        about: null,
        audience: 'brokers',
        starts_on: '2026-09-01',
        ends_on: '2026-11-30',
        capacity: 25,
        status: 'closed',
        enrolled: 25,
        completed: 22,
        mine: 'completed',
    },
];

export const texasSponsorships: Sponsorships = {
    credits: 18400,
    seats: 120,
    funded: true,
    codes: [
        {
            code: 'TXR-CAND-2027',
            state_code: 'TX',
            seats: 200,
            used: 80,
            active: true,
            expires_at: '2027-12-31T00:00:00Z',
        },
    ],
};

export const texasReports: AssociationReports = {
    members: { active: 18, linked: 9, sign_in_rate: 50 },
    ce: {
        done: 4,
        on_track: 9,
        behind: 2,
        overdue: 1,
        no_licence: 1,
        not_linked: 2,
    },
    events: { held: 3, going: 640, attended: 512, ce_hours: 1180 },
    programs: { open: 1, enrolled: 66, completed: 22 },
    sponsorships: { credits: 18400, seats: 120, codes_used: 80 },
};

export const avaAssociations: MyAssociation[] = [
    {
        id: 1,
        name: 'Texas REALTORS®',
        nrds_id: '108412233',
        events: winterEvents,
        programs: texasPrograms.slice(0, 1),
    },
];
