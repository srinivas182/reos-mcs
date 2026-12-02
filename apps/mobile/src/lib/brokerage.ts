/**
 * Setting up a brokerage on the phone (A15.1, broker journey screens 2–4):
 * verify the broker license with TREC, bring in every sponsored agent, and
 * choose who pays for seats. The plan itself is bought on realpod.app.
 */
import type { paths } from '@reos/api-client';

import { api } from '@/lib/api';

type Got<P extends keyof paths> = paths[P] extends { get: { responses: { 200: { content: { 'application/json': infer B } } } } } ? B : never;
type Posted<P extends keyof paths> = paths[P] extends { post: { responses: { 200: { content: { 'application/json': infer B } } } } } ? B : never;

export type BrokerLookup = Posted<'/brokerage/verify/lookup'>['data'];
export type BrokerConfirmed = Posted<'/brokerage/verify/confirm'>['data'];
export type BrokerRoleChoice = BrokerConfirmed['role'];
export type Setup = Got<'/organisation/setup'>['data'];
export type Roster = Got<'/organisation/roster'>['data'];
export type SeatsPlan = Got<'/organisation/seats'>['data'];
export type Payer = SeatsPlan['payer'];

export const ROLES: BrokerRoleChoice[] = ['designated_broker', 'office_admin', 'team_leader'];
export const PAYERS: Payer[] = ['organisation', 'member', 'split'];

const fail = (error: unknown): never => {
  const e = (error as { errors?: Record<string, string[]>; message?: string } | undefined) ?? {};
  throw new Error(Object.values(e.errors ?? {})[0]?.[0] ?? e.message ?? 'error');
};

/** The first brokerage that can still be set up, to pick by default. */
export function firstOpen(found: BrokerLookup): string | null {
  return found.brokerages.find((b) => !b.on_reos)?.number ?? null;
}

/** People who can be invited now: on REOS, or with an email or phone added. */
export function ready(roster: Roster): number {
  return roster.counts.on_reos + roster.counts.contact;
}

export async function lookupLicence(licence: string): Promise<BrokerLookup> {
  const { data, error } = await api().POST('/brokerage/verify/lookup', { body: { licence: licence.trim() } });

  return data ? data.data : fail(error);
}

export async function confirmBrokerage(licence: string, brokerage: string, role: BrokerRoleChoice): Promise<BrokerConfirmed> {
  const { data, error } = await api().POST('/brokerage/verify/confirm', { body: { licence: licence.trim(), brokerage, role } });

  return data ? data.data : fail(error);
}

export async function loadSetup(): Promise<Setup | null> {
  const { data } = await api().GET('/organisation/setup');

  return data ? data.data : null;
}

export async function loadRoster(): Promise<Roster | null> {
  const { data } = await api().GET('/organisation/roster');

  return data ? data.data : null;
}

export async function inviteAll(): Promise<Posted<'/organisation/roster/invite'>['data']> {
  const { data, error } = await api().POST('/organisation/roster/invite');

  return data ? data.data : fail(error);
}

export async function loadSeats(): Promise<SeatsPlan | null> {
  const { data } = await api().GET('/organisation/seats');

  return data ? data.data : null;
}

export async function chooseSeats(payer: Payer, pooled: boolean): Promise<SeatsPlan> {
  const { data, error } = await api().PUT('/organisation/seats', { body: { payer, credits_pooled: pooled } });

  return data ? data.data : fail(error);
}

export type Policies = Got<'/organisation/policies'>['data'];
export type BrokerageRule = Policies['rules'][number];
export type TrecConflict = NonNullable<BrokerageRule['conflict']>;

/** Brokerage › Policies (A15.2): the manual, the advertising policy and the brokerage's rules. */
export async function loadPolicies(): Promise<Policies | null> {
  const { data } = await api().GET('/organisation/policies');

  return data ? data.data : null;
}

/** The TREC rule the words contradict, if any, as the broker types. */
export async function checkRule(text: string): Promise<TrecConflict | null> {
  if (text.trim().length < 5) return null;
  const { data } = await api().POST('/organisation/policies/check', { body: { text } });

  return data ? data.data.conflict : null;
}

export async function addRule(topic: string, text: string): Promise<BrokerageRule> {
  const { data, error } = await api().POST('/organisation/policies/rules', { body: { topic: topic.trim(), text: text.trim() } });

  return data ? data.data : fail(error);
}

export type Approvals = Got<'/organisation/approvals'>['data'];
export type ApprovalItem = Approvals['items'][number];
export type ApprovalKind = ApprovalItem['kind'];
export type ApprovalAction = 'approve' | 'return' | 'answer';

/** One approvals queue (A15.3): posts, public pages, escalated questions and coordinator requests (A21.1), oldest first. */
export async function loadApprovals(): Promise<Approvals | null> {
  const { data } = await api().GET('/organisation/approvals');

  return data ? data.data : null;
}

/** Approve or send back a post, page or coordinator request, or answer a question; returns the queue. */
export async function clearItem(item: Pick<ApprovalItem, 'kind' | 'id'>, action: ApprovalAction, text: string | null, addToKnowledge = false): Promise<Approvals> {
  const { data, error } = await api().POST('/organisation/approvals/{kind}/{item}', {
    params: { path: { kind: item.kind, item: item.id } },
    body: { action, text: text === null ? null : text.trim(), add_to_knowledge: action === 'answer' && addToKnowledge },
  });

  return data ? data.data : fail(error);
}

/** Items to show for a filter. */
export function itemsFor(queue: Approvals, kind: ApprovalKind | 'all'): ApprovalItem[] {
  return queue.items.filter((i) => kind === 'all' || i.kind === kind);
}

/** A string from an item's detail, or null. */
export function detailText(item: ApprovalItem, key: string): string | null {
  const v = item.detail[key];

  return typeof v === 'string' && v !== '' ? v : null;
}

export type OversightBoard = Got<'/organisation/oversight'>['data'];
export type OversightAgent = OversightBoard['agents'][number];
export type OversightProfile = Got<'/organisation/oversight/agents/{member}'>['data'];
export type OversightSignal = OversightAgent['signals'][number];

/** Agents needing help and deals at risk (A16.1). */
export async function loadOversight(): Promise<OversightBoard | null> {
  const { data } = await api().GET('/organisation/oversight');

  return data ? data.data : null;
}

export async function loadOversightAgent(id: number): Promise<OversightProfile | null> {
  const { data } = await api().GET('/organisation/oversight/agents/{member}', { params: { path: { member: id } } });

  return data ? data.data : null;
}

/** What my broker sees (A16.1): my own summary, exactly as my broker sees it. */
export async function loadBrokerView(): Promise<OversightProfile | null> {
  const { data } = await api().GET('/me/broker-view');

  return data ? data.data : null;
}

/** Agents with a real signal (a new agent alone isn't one). */
export function needingHelp(board: OversightBoard): OversightAgent[] {
  return board.agents.filter((a) => a.signals.some((s) => s !== 'new'));
}

export type CeTable = Got<'/organisation/ce'>['data'];
export type CeRow = CeTable['rows'][number];
export type SponsorshipBoard = Got<'/organisation/sponsorships'>['data'];

/** CE compliance (A16.2): every agent's renewal, hours left and SAE. */
export async function loadCe(): Promise<CeTable | null> {
  const { data } = await api().GET('/organisation/ce');

  return data ? data.data : null;
}

/** Remind all due agents in one action. */
export async function remindAllDue(): Promise<{ sent: number; skipped: number; table: CeTable }> {
  const { data, error } = await api().POST('/organisation/ce/remind');

  return data ? data.data : fail(error);
}

export async function assignCourse(courseId: number, dueOn: string | null): Promise<{ assigned: number; table: CeTable }> {
  const { data, error } = await api().POST('/organisation/ce/assign', { body: { course_id: courseId, due: true, due_on: dueOn } });

  return data ? data.data : fail(error);
}

export async function loadSponsorships(): Promise<SponsorshipBoard | null> {
  const { data } = await api().GET('/organisation/sponsorships');

  return data ? data.data : null;
}

export async function releaseAgent(agentId: number, effectiveOn: string, handoverTo: number | null): Promise<SponsorshipBoard> {
  const { data, error } = await api().POST('/organisation/sponsorships/release', { body: { agent_id: agentId, effective_on: effectiveOn, handover_to: handoverTo } });

  return data ? data.data : fail(error);
}

/** Agents a reminder would reach. */
export function dueRows(table: CeTable): CeRow[] {
  return table.rows.filter((r) => r.status === 'due' || r.status === 'behind' || r.status === 'overdue');
}

export type BrokerBrief = Got<'/organisation/brief'>['data'];
export type ClosingsReport = Got<'/organisation/reports/closings'>['data'];
export type ReportPeriod = ClosingsReport['period'];

export const PERIODS: ReportPeriod[] = ['this_month', 'last_month', 'this_quarter', 'this_year', 'last_year'];

/** The broker's morning brief (A16.3): who needs help, deals at risk, approvals, CE due, closings. */
export async function loadBrief(): Promise<BrokerBrief | null> {
  const { data } = await api().GET('/organisation/brief');

  return data ? data.data : null;
}

/** Closings matched to the transaction tool (A16.3). */
export async function loadClosings(period: ReportPeriod): Promise<ClosingsReport | null> {
  const { data } = await api().GET('/organisation/reports/closings', { params: { query: { period } } });

  return data ? data.data : null;
}

/** Nothing in the brief needs the broker this morning. */
export function briefClear(brief: BrokerBrief): boolean {
  return brief.need_help.count + brief.at_risk.count + brief.approvals.waiting + (brief.ce_due ?? 0) === 0;
}

export type OpenAgent = Got<'/organisation/recruiting/agents'>['data'][number];
export type SponsoredBoard = Got<'/organisation/recruiting/sponsorships'>['data'];

/** Licensed agents open to a move (A17.2); their broker is never told. */
export async function loadOpenAgents(): Promise<OpenAgent[]> {
  const { data } = await api().GET('/organisation/recruiting/agents');

  return data ? data.data : [];
}

/** Invite to talk: a private chat in Messages. Returns the conversation's id. */
export async function inviteAgent(id: number, message = ''): Promise<string> {
  const { data, error } = await api().POST('/organisation/recruiting/agents/{agent}/invite', { params: { path: { agent: id } }, body: { message } });

  return data ? data.conversation : fail(error);
}

export async function loadSponsored(): Promise<SponsoredBoard | null> {
  const { data } = await api().GET('/organisation/recruiting/sponsorships');

  return data ? data.data : null;
}
