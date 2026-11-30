import type { Meta, StoryObj } from '@storybook/react-vite';
import { RejectedFixes } from '@/components/ce/rejected-fixes';
import { InstructorShares } from './instructor-shares';
import { SchoolSettingsForm } from './settings-form';

const meta = {
    title: 'School/Settings and rejected CE',
    component: SchoolSettingsForm,
    args: {
        url: '#',
        settings: {
            trec_provider_number: '0518',
            contact_name: 'Paul Diaz',
            contact_email: 'ce@texasrealtyschool.example',
            contact_phone: '(713) 555-0144',
            ce_authority: true,
            ce_authority_by: 'Paul Diaz',
            ce_authority_at: '2026-11-24T15:00:00Z',
            instructor_share: 70,
        },
    },
} satisfies Meta<typeof SchoolSettingsForm>;

export default meta;

type Story = StoryObj<typeof meta>;

/** Texas Realty School's settings. */
export const Settings: Story = {};

/** A new school. */
export const NewSchool: Story = {
    args: {
        settings: {
            trec_provider_number: null,
            contact_name: null,
            contact_email: null,
            contact_phone: null,
            ce_authority: false,
            ce_authority_by: null,
            ce_authority_at: null,
            instructor_share: 100,
        },
    },
};

/** TREC rejected Dana's completion: fix the number or ask her. */
export const Rejected: Story = {
    render: () => (
        <RejectedFixes
            rows={[
                {
                    completion: 7,
                    student: 'Dana Brooks',
                    licence: '79876',
                    course: 'Legal Update I',
                    course_number: '40123',
                    hours: 4,
                    completed_on: '2026-11-12',
                    problem: null,
                    rejected: "The license number isn't a TREC license number.",
                    fixed: false,
                    asked_at: null,
                },
                {
                    completion: 8,
                    student: 'Marcus Bell',
                    licence: '0612000',
                    course: 'Legal Update I',
                    course_number: '40123',
                    hours: 4,
                    completed_on: '2026-11-13',
                    problem: null,
                    rejected: "The license isn't active on TREC's record.",
                    fixed: true,
                    asked_at: '2026-11-24T15:00:00Z',
                },
            ]}
            onFix={() => undefined}
            onAsk={() => undefined}
        />
    ),
};

export const NothingRejected: Story = {
    render: () => (
        <RejectedFixes
            rows={[]}
            onFix={() => undefined}
            onAsk={() => undefined}
        />
    ),
};

/** Each instructor's share (C21.7): Dr. Hughes has her own; Omar takes the school's. */
export const InstructorSharesStory: StoryObj<typeof InstructorShares> = {
    name: 'Instructor shares',
    render: (args) => <InstructorShares {...args} />,
    args: {
        instructors: [
            { user_id: 7, name: 'Dr. Rachel Hughes', share: 85, effective: 85 },
            { user_id: 8, name: 'Omar Reyes', share: null, effective: 70 },
        ],
        fallback: 70,
        url: () => '#',
    },
};

/** No instructors yet. */
export const NoInstructors: StoryObj<typeof InstructorShares> = {
    render: (args) => <InstructorShares {...args} />,
    args: { instructors: [], fallback: 70, url: () => '#' },
};
