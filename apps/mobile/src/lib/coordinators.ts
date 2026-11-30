/**
 * Sharing a deal with a transaction coordinator from the phone (B17.1,
 * A21.2): a connected coordinator on REOS, or one outside REOS by email.
 * Access ends at closing; where the brokerage approves shares first
 * (A21.1), a new share waits for the broker.
 */
import type { paths } from '@reos/api-client';

import { api } from '@/lib/api';

type Got<P extends keyof paths> = paths[P] extends { get: { responses: { 200: { content: { 'application/json': infer B } } } } } ? B : never;

export type DealCoordinators = Got<'/deals/{deal}/coordinators'>['data'];
export type CoordinatorShare = DealCoordinators['shares'][number];
export type SharePart = keyof CoordinatorShare['switches'];
export type Switches = CoordinatorShare['switches'];

export const PARTS: SharePart[] = ['dates', 'documents', 'parties', 'messages'];
export const DEFAULT_SWITCHES: Switches = { dates: true, documents: true, parties: false, messages: false };

const fail = (error: unknown): never => {
  const e = (error as { errors?: Record<string, string[]>; message?: string } | undefined) ?? {};
  throw new Error(Object.values(e.errors ?? {})[0]?.[0] ?? e.message ?? 'error');
};

export async function loadCoordinators(deal: string): Promise<DealCoordinators | null> {
  const { data } = await api().GET('/deals/{deal}/coordinators', { params: { path: { deal } } });

  return data ? data.data : null;
}

/** Shares with a connected coordinator on REOS; `pending` when the broker approves first. */
export async function shareWith(deal: string, coordinator: number, switches: Switches): Promise<'pending' | 'active'> {
  const { data, error } = await api().POST('/deals/{deal}/coordinators', { params: { path: { deal } }, body: { coordinator_id: coordinator, switches } });

  return data ? data.data.status : fail(error);
}

/** Shares with a coordinator outside REOS, by email; messages stay off. */
export async function shareByEmail(deal: string, name: string, email: string, locale: 'en' | 'es', switches: Switches): Promise<'pending' | 'active'> {
  const { data, error } = await api().POST('/deals/{deal}/coordinators/email', {
    params: { path: { deal } },
    body: { name, email, locale, switches: { dates: switches.dates, documents: switches.documents, parties: switches.parties } },
  });

  return data ? data.data.status : fail(error);
}

export async function setSwitches(share: string, switches: Switches): Promise<void> {
  const { error } = await api().PUT('/deal-shares/{share}', { params: { path: { share } }, body: { switches } });

  if (error) fail(error);
}

export async function removeShare(share: string): Promise<void> {
  const { error } = await api().DELETE('/deal-shares/{share}', { params: { path: { share } } });

  if (error) fail(error);
}

/** Open shares (live or waiting) first; ended and sent-back ones after. */
export function splitShares(shares: CoordinatorShare[]): { open: CoordinatorShare[]; ended: CoordinatorShare[] } {
  return {
    open: shares.filter((s) => s.status === 'active' || s.status === 'pending'),
    ended: shares.filter((s) => s.status !== 'active' && s.status !== 'pending'),
  };
}
