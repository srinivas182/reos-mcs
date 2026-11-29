/**
 * "Report a problem" from the phone (B19.4, ADR 0100): the person's words,
 * an optional screenshot, and where they were. REOS adds their role and
 * organization on the server.
 */
import * as Application from 'expo-application';
import * as Device from 'expo-device';
import { Platform } from 'react-native';

import { api } from '@/lib/api';
import type { PickedFile } from '@/lib/messages';

export type ProblemKind = 'broken' | 'hard' | 'idea';

/** The screens visited most recently, newest last (kept in memory only). */
const history: string[] = [];

/** Called by the root layout on every screen change. */
export function rememberScreen(path: string): void {
  if (history.at(-1) !== path) {
    history.push(path);
  }
  if (history.length > 10) {
    history.shift();
  }
}

/** The screen the person was on before opening Me, where reports start. */
export function screenBefore(current: string): string | undefined {
  return [...history].reverse().find((path) => path !== current);
}

export type ProblemContext = { path?: string; locale: string; textSize: string };

export async function reportProblem(kind: ProblemKind, body: string, screenshot: PickedFile | null, context: ProblemContext): Promise<void> {
  const fields: Record<string, string | undefined> = {
    path: context.path,
    app_version: Application.nativeApplicationVersion ?? undefined,
    build: Application.nativeBuildVersion ?? undefined,
    platform: Platform.OS,
    os: `${Device.osName ?? Platform.OS} ${Device.osVersion ?? ''}`.trim(),
    device: Device.modelName ?? undefined,
    locale: context.locale,
    text_size: context.textSize,
    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
  };

  const form = new FormData();
  form.append('kind', kind);
  form.append('body', body);
  for (const [key, value] of Object.entries(fields)) {
    if (value) form.append(`context[${key}]`, value);
  }
  // React Native's FormData takes { uri, name, type } for a file.
  if (screenshot) form.append('screenshot', screenshot as unknown as Blob);

  const { error } = await api().POST('/problem-reports', { body: { kind, body }, bodySerializer: () => form });

  if (error) {
    const e = (error as { errors?: Record<string, string[]>; message?: string } | undefined) ?? {};
    throw new Error(Object.values(e.errors ?? {})[0]?.[0] ?? e.message ?? 'error');
  }
}
