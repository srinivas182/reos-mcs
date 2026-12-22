import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';
import { PageHeader } from '@/components/page-header';
import {
    CampaignForm,
    CampaignList,
    ModeTargetsForm,
} from '@/components/rewards/broker-rewards';
import { PointsStatementCard } from '@/components/rewards/points-statement';
import type {
    Campaign,
    GoalKey,
    Mode,
    ModeTargets,
    PointsStatements,
    TeamOption,
} from '@/components/rewards/types';
import { goals as saveGoals } from '@/routes/organisation/rewards';
import { end, store } from '@/routes/organisation/rewards/campaigns';

/**
 * Goals and rewards for the brokerage (A13.3a): daily goals per mode (they
 * replace REOS's for its agents) and bonus campaigns it funds. B21.5:
 * campaigns for one team (a team leader runs their own team's), and the
 * monthly points statement.
 */
export default function BrokerRewardsPage({
    brokerage,
    team,
    goals,
    modes,
    campaigns,
    teams,
    can_run: canRun,
    multipliers,
    statements,
}: {
    brokerage: string;
    team: string | null;
    goals: GoalKey[];
    modes: ModeTargets | null;
    campaigns: Campaign[];
    teams: TeamOption[];
    can_run: boolean;
    multipliers: number[];
    statements: PointsStatements | null;
}) {
    const { t } = useTranslation();
    const [busy, setBusy] = useState(false);
    const [campaignErrors, setCampaignErrors] = useState<
        Record<string, string>
    >({});
    const done = { preserveScroll: true, onFinish: () => setBusy(false) };

    return (
        <>
            <Head title={t('rewards.broker.title')} />
            <div className="space-y-8 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('rewards.broker.title')}
                    description={t('rewards.broker.purpose')}
                />
                <p className="text-base text-muted-foreground">
                    {team
                        ? t('rewards.broker.teamOf', { team, brokerage })
                        : brokerage}
                </p>
                {modes ? (
                    <section
                        aria-labelledby="targets-title"
                        className="space-y-3"
                    >
                        <div className="space-y-1">
                            <h2
                                id="targets-title"
                                className="text-lg font-semibold"
                            >
                                {t('rewards.broker.targets')}
                            </h2>
                            <p className="text-base text-muted-foreground">
                                {t('rewards.broker.targetsHint')}
                            </p>
                        </div>
                        <div className="grid gap-4 lg:grid-cols-2">
                            {(Object.keys(modes) as Mode[]).map((mode) => (
                                <ModeTargetsForm
                                    key={mode}
                                    mode={mode}
                                    value={modes[mode]}
                                    goals={goals}
                                    busy={busy}
                                    onSave={(m, targets) => {
                                        setBusy(true);
                                        router.put(
                                            saveGoals(m).url,
                                            { targets },
                                            done,
                                        );
                                    }}
                                />
                            ))}
                        </div>
                    </section>
                ) : null}
                <section
                    aria-labelledby="campaigns-title"
                    className="space-y-3"
                >
                    <div className="space-y-1">
                        <h2
                            id="campaigns-title"
                            className="text-lg font-semibold"
                        >
                            {t('rewards.campaignsAdmin.title')}
                        </h2>
                        <p className="text-base text-muted-foreground">
                            {t('rewards.campaignsAdmin.purpose')}
                        </p>
                    </div>
                    {canRun ? (
                        <CampaignForm
                            goals={goals}
                            multipliers={multipliers}
                            teams={teams}
                            team={team}
                            busy={busy}
                            errors={campaignErrors}
                            onCreate={(values, reset) => {
                                setBusy(true);
                                setCampaignErrors({});
                                router.post(store().url, values, {
                                    ...done,
                                    onSuccess: () => reset(),
                                    // The server's own reason, next to its field and as a toast (S23.13, S23.15, B226).
                                    onError: (errors) => {
                                        setCampaignErrors(errors);
                                        toast.error(
                                            errors.goal ??
                                                errors.team ??
                                                errors.ends_on ??
                                                Object.values(errors)[0] ??
                                                t('rewards.errors.dates'),
                                        );
                                    },
                                });
                            }}
                        />
                    ) : (
                        <p className="rounded-reos-md border border-border bg-card p-4 text-base text-muted-foreground">
                            {t('rewards.campaignsAdmin.askBroker')}
                        </p>
                    )}
                    <CampaignList
                        campaigns={campaigns}
                        busy={busy}
                        canEnd={canRun}
                        onEnd={(c) => {
                            setBusy(true);
                            router.post(
                                end(c.id).url,
                                {},
                                {
                                    ...done,
                                    // The same word as the card: "called off" before it starts (S23.8, B226).
                                    onSuccess: () =>
                                        toast.success(
                                            c.starts_on >
                                                new Date()
                                                    .toISOString()
                                                    .slice(0, 10)
                                                ? t(
                                                      'rewards.campaignsAdmin.calledOffToast',
                                                  )
                                                : t(
                                                      'rewards.campaignsAdmin.endedToast',
                                                  ),
                                        ),
                                },
                            );
                        }}
                    />
                </section>
                {statements ? (
                    <PointsStatementCard statements={statements} />
                ) : null}
            </div>
        </>
    );
}
