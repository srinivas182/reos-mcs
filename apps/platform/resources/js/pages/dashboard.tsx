import { RoleSummary } from '@/components/dashboard/role-summary';
import { index as associationEvents } from '@/routes/association/events';
import { index as associationMemberCe } from '@/routes/association/member-ce';
import { index as associationMembers } from '@/routes/association/members';
import { index as providerAgents } from '@/routes/provider-agents';
import { index as providerFiles } from '@/routes/provider-files';
import { index as providerResults } from '@/routes/provider-results';
import { BrokerBriefCard } from '@/components/brokerage/reports';
import type { BrokerBrief } from '@/components/brokerage/types';
import { index as approvalsIndex } from '@/routes/approvals';
import { index as ceComplianceIndex } from '@/routes/ce-compliance';
import { index as oversightIndex } from '@/routes/oversight';
import { index as reportsIndex } from '@/routes/reports';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { firstName } from '@/lib/person-name';
import { useTranslation } from 'react-i18next';
import { AgentToday } from '@/components/agents/agent-today';
import { ModeCard } from '@/components/agents/mode-card';
import type {
    AgentTodayData,
    ModeState,
    TodayItem,
} from '@/components/agents/types';
import { CeHoursTile } from '@/components/ce-requirement';
import { RoleShortcuts } from '@/components/role-shortcuts';
import type { Signal } from '@/components/mentoring/types';
import { PageHeader } from '@/components/page-header';
import {
    index as mentorWorkspace,
    show as showMentee,
} from '@/routes/mentoring';
import { ApprovalsCard } from '@/components/approvals/approvals-card';
import type { ApprovalSummary } from '@/components/approvals/types';
import { SetupChecklist } from '@/components/brokerage/setup-checklist';
import type { BrokerageSetupData } from '@/components/brokerage/types';
import { TeachingCard } from '@/components/builder/teaching-card';
import type { Teaching } from '@/components/builder/teaching-card';
import { SessionCard } from '@/components/sessions/session-card';
import { TodayCard } from '@/components/today-card';
import { CandidateToday } from '@/components/practice/candidate-today';
import type { StudyToday } from '@/components/practice/types';
import { roleNavigation } from '@/lib/navigation';
import { activeMembership, roleName } from '@/lib/roles';
import { deleteJson, postJson, putJson } from '@/lib/content';
import {
    brief as agentBrief,
    plan as agentPlan,
    setup as agentSetup,
} from '@/routes/agent';
import { tick as tickPlan } from '@/routes/agent/plan';
import { done as todoDone, undone as todoUndone } from '@/routes/today/todos';
import { goal as goalRoute, snooze as snoozeRoute } from '@/routes/agent/mode';
import { edit as editGoal } from '@/routes/goal';
import { index as sessionsIndex } from '@/routes/sessions';
import type { CeRequirement } from '@/types';
import type { CalendarDay } from '@/types/calendar';

/** Done at the source: a to-do (and so its CRM task or deal deadline) or a plan task. */
function markDone(item: TodayItem, done: boolean): Promise<unknown> {
    if (item.plan) {
        return putJson(tickPlan(item.plan.code).url, {
            week: item.plan.week,
            done,
        });
    }
    if (item.todo_id === null) return Promise.resolve();
    return done
        ? postJson(todoDone(item.todo_id).url)
        : deleteJson(todoUndone(item.todo_id).url);
}

/**
 * Each role's dashboard (web journey screens 4, 12, 24, 30, 42, 49, 54, 58)
 * is built in that role's sprint. Agents (screen 12) have their CE hours
 * (A5.2) and today's calendar (B4.1); candidates (screen 4) their readiness,
 * streak, exam date, Continue and today's plan (A8.3); agents also see Today
 * as one ranked list with their mode's stats (A11.1b). Roles without their own cards yet get
 * "Your work": their areas as tiles, so the dashboard always leads somewhere (S23.1).
 */
export default function Dashboard({
    today = null,
    ce = null,
    approvals = null,
    teaching = null,
    study = null,
    mode = null,
    agentToday = null,
    brokerSetup = null,
    brokerBrief = null,
    mentorNeeds = null,
    providerToday = null,
    associationToday = null,
}: {
    today?: CalendarDay | null;
    ce?: CeRequirement | null;
    approvals?: ApprovalSummary | null;
    teaching?: Teaching | null;
    study?: StudyToday | null;
    mode?: ModeState | null;
    agentToday?: AgentTodayData | null;
    /** The brokerage's setup checklist (brokers, A15.1a). */
    brokerSetup?: BrokerageSetupData | null;
    /** The broker's morning brief (A16.3). */
    brokerBrief?: BrokerBrief | null;
    /** Mentees who need the mentor (mentors). */
    mentorNeeds?: { id: number; name: string; signal: Signal }[] | null;
    /** Requests waiting, connections and shared files (providers). */
    providerToday?: {
        waiting: number;
        connections: number;
        files: number;
    } | null;
    /** Members, CE behind and coming events (association admins). */
    associationToday?: {
        active: number;
        behind: number;
        events: number;
    } | null;
}) {
    const { t } = useTranslation();
    const { auth, sessions, messages } = usePage().props;
    const current = activeMembership(auth.roles);
    const first = firstName(auth.user.name);
    const title = first
        ? t('dashboard.greeting', { name: first })
        : t('dashboard.greetingNoName');

    return (
        <>
            <Head title={t('nav.dashboard')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={title}
                    description={
                        current
                            ? t('dashboard.description', {
                                  role: roleName(t, current.role),
                              })
                            : undefined
                    }
                />
                {brokerSetup && brokerSetup.done < brokerSetup.total ? (
                    <SetupChecklist setup={brokerSetup} />
                ) : null}
                {brokerBrief ? (
                    <BrokerBriefCard
                        brief={brokerBrief}
                        links={{
                            oversight: oversightIndex().url,
                            approvals: approvalsIndex().url,
                            ce: ceComplianceIndex().url,
                            reports: reportsIndex().url,
                        }}
                    />
                ) : null}
                {mode ? (
                    <ModeCard
                        mode={mode}
                        goalHref={editGoal().url}
                        setupHref={agentSetup().url}
                        onSwitch={(goal) =>
                            void putJson(goalRoute().url, {
                                goal,
                                reason: 'suggested',
                            }).then(() => router.reload({ only: ['mode'] }))
                        }
                        onSnooze={() =>
                            void postJson(snoozeRoute().url).then(() =>
                                router.reload({ only: ['mode'] }),
                            )
                        }
                    />
                ) : null}
                {agentToday ? (
                    <AgentToday
                        today={agentToday}
                        planUrl={agentPlan().url}
                        briefUrl={agentBrief().url}
                        onDone={(item, done) => markDone(item, done)}
                    />
                ) : null}
                {ce ? (
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <CeHoursTile ce={ce} />
                    </div>
                ) : null}
                {approvals ? <ApprovalsCard summary={approvals} /> : null}
                {providerToday ? (
                    <RoleSummary
                        id="provider-today"
                        title={t('dashboard.provider.title')}
                        items={[
                            {
                                key: 'waiting',
                                label: t('dashboard.provider.waiting', {
                                    count: providerToday.waiting,
                                }),
                                value: providerToday.waiting,
                                href: providerAgents().url,
                            },
                            {
                                key: 'connections',
                                label: t('dashboard.provider.connections', {
                                    count: providerToday.connections,
                                }),
                                value: providerToday.connections,
                                href: providerResults().url,
                            },
                            {
                                key: 'files',
                                label: t('dashboard.provider.files', {
                                    count: providerToday.files,
                                }),
                                value: providerToday.files,
                                href: providerFiles().url,
                            },
                        ]}
                    />
                ) : null}
                {associationToday ? (
                    <RoleSummary
                        id="association-today"
                        title={t('dashboard.association.title')}
                        items={[
                            {
                                key: 'active',
                                label: t('dashboard.association.active', {
                                    count: associationToday.active,
                                }),
                                value: associationToday.active,
                                href: associationMembers().url,
                            },
                            {
                                key: 'behind',
                                label: t('dashboard.association.behind', {
                                    count: associationToday.behind,
                                }),
                                value: associationToday.behind,
                                href: associationMemberCe().url,
                            },
                            {
                                key: 'events',
                                label: t('dashboard.association.events', {
                                    count: associationToday.events,
                                }),
                                value: associationToday.events,
                                href: associationEvents().url,
                            },
                        ]}
                    />
                ) : null}
                {mentorNeeds ? (
                    <section
                        aria-labelledby="mentor-needs"
                        className="space-y-3 rounded-reos-lg border border-border bg-card p-5"
                    >
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <h2
                                id="mentor-needs"
                                className="text-lg font-semibold"
                            >
                                {t('mentoring.workspace.needsTitle')}
                            </h2>
                            <Link
                                href={mentorWorkspace().url}
                                className="inline-flex min-h-12 items-center text-base font-medium text-primary underline-offset-4 hover:underline"
                            >
                                {t('mentoring.workspace.open')}
                            </Link>
                        </div>
                        {mentorNeeds.length === 0 ? (
                            <p className="text-base text-muted-foreground">
                                {t('mentoring.workspace.noNeeds')}
                            </p>
                        ) : (
                            <ul className="divide-y divide-border">
                                {mentorNeeds.map((m) => (
                                    <li key={m.id} className="py-2">
                                        <Link
                                            href={showMentee(m.id).url}
                                            className="font-medium text-primary underline-offset-4 hover:underline"
                                        >
                                            {m.name}
                                        </Link>
                                        <span className="text-base text-muted-foreground">
                                            {' · '}
                                            {t(
                                                `mentoring.workspace.signals.${m.signal}`,
                                            )}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                ) : null}
                {teaching ? <TeachingCard teaching={teaching} /> : null}
                {study ? <CandidateToday study={study} /> : null}
                {today ? <TodayCard today={today} /> : null}
                {sessions ? (
                    <section className="space-y-3">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <h2 className="text-lg font-semibold">
                                {t('sessions.next')}
                            </h2>
                            <Link
                                href={sessionsIndex().url}
                                className="inline-flex min-h-12 items-center text-base font-medium text-primary underline-offset-4 hover:underline"
                            >
                                {t('sessions.title')}
                            </Link>
                        </div>
                        {sessions.next ? (
                            <SessionCard
                                session={sessions.next}
                                me={auth.user.id}
                            />
                        ) : (
                            <p className="text-base text-muted-foreground">
                                {t('sessions.empty')}
                            </p>
                        )}
                    </section>
                ) : null}
                {study || agentToday ? null : (
                    <RoleShortcuts
                        items={roleNavigation(current?.role ?? null, {
                            messages: messages !== null,
                            sessions: sessions !== null,
                        })}
                    />
                )}
            </div>
        </>
    );
}
