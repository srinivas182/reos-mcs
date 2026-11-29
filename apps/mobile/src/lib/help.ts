/**
 * The help centre on the phone (B20.2a, ADR 0102): Me › Help. Articles by
 * role, in the person's language, as blocks the app draws itself.
 */
import type { paths } from '@reos/api-client';
import { useFocusEffect } from 'expo-router';
import { useCallback, useState } from 'react';

import { api } from '@/lib/api';

type Ok<P extends keyof paths> = paths[P] extends { get: { responses: { 200: { content: { 'application/json': infer B } } } } } ? B : never;

export type HelpIndex = Ok<'/help'>['data'];
export type HelpArticle = Ok<'/help/{slug}'>['data'];
export type HelpSummary = HelpIndex['mine'][number];

export async function loadHelp(query = ''): Promise<HelpIndex | null> {
  const { data } = await api().GET('/help', { params: { query: query === '' ? {} : { q: query } } });

  return data?.data ?? null;
}

export async function loadArticle(slug: string): Promise<HelpArticle | null> {
  const { data } = await api().GET('/help/{slug}', { params: { path: { slug } } });

  return data?.data ?? null;
}

/**
 * The help list for a search (empty for none), loaded when the screen is in
 * view; `failed` when the server couldn't be reached.
 */
export function useHelp(query: string) {
  const [help, setHelp] = useState<HelpIndex | null>(null);
  const [failed, setFailed] = useState(false);

  useFocusEffect(
    useCallback(() => {
      void loadHelp(query)
        .then((loaded) => {
          setFailed(loaded === null);
          if (loaded) setHelp(loaded);
        })
        .catch(() => setFailed(true));
    }, [query]),
  );

  return { help, failed };
}
