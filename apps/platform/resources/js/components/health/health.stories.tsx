import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect, fn, userEvent, within } from 'storybook/test';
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

/** Two failed jobs, each with Retry (S23.13, B314). */
export const FailedJobs: Story = {
    args: { onRetry: fn() },
    play: async ({ canvasElement, args }) => {
        const canvas = within(canvasElement);
        await userEvent.click(
            canvas.getByRole('button', { name: 'Retry SyncConnection' }),
        );
        await expect(args.onRetry).toHaveBeenCalledWith(
            '6f1c2a4e-1b2c-4d5e-8f90-1a2b3c4d5e6f',
        );
    },
};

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
