import type { Meta, StoryObj } from '@storybook/react-vite';
import { HealthBoard } from './board';
import { health } from './fixtures';

const meta = {
    title: 'Back office/Platform health',
    component: HealthBoard,
    args: { health, manageHref: (id: string) => `/admin/integrations/${id}` },
} satisfies Meta<typeof HealthBoard>;

export default meta;

type Story = StoryObj<typeof meta>;

/** SkySlope paused by REOS; Follow Up Boss failing its checks. */
export const WithAlerts: Story = {};

/** All quiet. */
export const AllClear: Story = {
    args: {
        health: {
            ...health,
            alerts: [],
            live: { ...health.live, paused: [] },
            integrations: health.integrations.map((i) => ({
                ...i,
                paused: null,
            })),
        },
    },
};

/** A fresh environment before the first check. */
export const FirstRun: Story = {
    args: {
        health: {
            ...health,
            services: {
                ok: null,
                checked_at: null,
                parts: {},
                uptime_day: null,
                uptime_month: null,
            },
            errors: { requests: 0, errors: 0, rate: null },
            alerts: [],
        },
    },
};
