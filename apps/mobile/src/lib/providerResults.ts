/** A provider's results on the phone (B21.4): requests, connections and replies over six months. */
import type { paths } from '@reos/api-client';

import { api } from '@/lib/api';

type Got<P extends keyof paths> = paths[P] extends { get: { responses: { 200: { content: { 'application/json': infer B } } } } } ? B : never;

export type ProviderResults = Got<'/provider/results'>['data'];

export async function loadResults(): Promise<ProviderResults | null> {
  const { data } = await api().GET('/provider/results');

  return data ? data.data : null;
}

/** Minutes under two hours, else hours. */
export function replyParts(minutes: number): { key: 'providers.results.replyValue' | 'providers.results.replyHours'; count: number } {
  return minutes < 120 ? { key: 'providers.results.replyValue', count: minutes } : { key: 'providers.results.replyHours', count: Math.round(minutes / 60) };
}
