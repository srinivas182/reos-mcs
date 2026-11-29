/**
 * Paused tools, live (B18.2, ADR 0094). The phone reads REOS's list every
 * 30 seconds while the app is open, and REOS also sends a silent push when
 * a tool is paused or resumed, so a pause shows in under a minute. Screens
 * that list tools show a paused one as paused straight away.
 */
import { useEffect, useState } from 'react';
import { AppState } from 'react-native';

import { api } from '@/lib/api';

let paused: string[] = [];
const listeners = new Set<(ids: string[]) => void>();

export function livePaused(): string[] {
  return paused;
}

/** Sets the list (from the API or a silent push) and tells the screens. */
export function applyLive(ids: string[]): void {
  const next = [...new Set(ids)].sort();

  if (next.join(',') === paused.join(',')) return;

  paused = next;
  listeners.forEach((listener) => listener(paused));
}

/** A silent update from REOS: `{ kind: 'integrations', paused: [...] }`. */
export function isLiveUpdate(data: unknown): data is { kind: 'integrations'; paused: string[] } {
  if (typeof data !== 'object' || data === null) return false;

  const { kind, paused: ids } = data as { kind?: unknown; paused?: unknown };

  return kind === 'integrations' && Array.isArray(ids) && ids.every((id) => typeof id === 'string');
}

export async function fetchLive(): Promise<number> {
  const { data } = await api().GET('/integrations/live');

  if (data) applyLive(data.data.paused);

  return data?.data.ttl ?? 30;
}

/** The paused tools; polls while the app is in the foreground. */
export function useLivePaused(enabled: boolean): string[] {
  const [ids, setIds] = useState(paused);

  useEffect(() => {
    listeners.add(setIds);

    return () => {
      listeners.delete(setIds);
    };
  }, []);

  useEffect(() => {
    if (!enabled) return;

    let timer: ReturnType<typeof setInterval> | null = null;
    const start = () => {
      void fetchLive().catch(() => undefined);
      timer ??= setInterval(() => void fetchLive().catch(() => undefined), 30_000);
    };
    const stop = () => {
      if (timer) clearInterval(timer);
      timer = null;
    };

    start();
    const subscription = AppState.addEventListener('change', (state) => (state === 'active' ? start() : stop()));

    return () => {
      stop();
      subscription.remove();
    };
  }, [enabled]);

  return ids;
}
