/** Platform health (B18.2): what the back office shows. */
export type HealthIntegration = {
    id: string;
    name: string;
    category: string;
    mode: 'off' | 'simulator' | 'sandbox' | 'live';
    paused: 'kill_switch' | 'health' | null;
    last_check: {
        outcome: 'passed' | 'failed' | 'unverified';
        environment: string;
        at: string;
        message: string;
    } | null;
    failures: number;
    connections: number;
    demand: number;
};

export type HealthAlert = {
    id: number;
    kind: 'service' | 'queue' | 'errors' | 'integration';
    subject: string;
    detail: string | null;
    opened_at: string;
    resolved_at: string | null;
};

export type HealthBoard = {
    services: {
        ok: boolean | null;
        checked_at: string | null;
        parts: Record<string, { ok: boolean; ms: number }>;
        uptime_day: number | null;
        uptime_month: number | null;
    };
    queues: {
        waiting: { queue: string; size: number | null }[];
        failed: number;
        /** The latest failed jobs, to read and retry (S23.13, B314). */
        failed_jobs?: {
            id: string;
            job: string;
            queue: string;
            failed_at: string;
            error: string;
        }[];
    };
    errors: { requests: number; errors: number; rate: number | null };
    integrations: HealthIntegration[];
    alerts: HealthAlert[];
    live: { paused: string[]; changed_at: string; ttl: number };
};
