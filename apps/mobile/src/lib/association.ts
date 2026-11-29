/**
 * My association on the phone (A18.1b): events to register for, with the
 * CE they count for, and programs to join. Active linked members only.
 */
import type { paths } from '@reos/api-client';

import { api } from '@/lib/api';

type Got<P extends keyof paths> = paths[P] extends { get: { responses: { 200: { content: { 'application/json': infer B } } } } } ? B : never;

export type MyAssociation = Got<'/me/associations'>['data'][number];
export type AssociationEvent = MyAssociation['events'][number];
export type AssociationProgram = MyAssociation['programs'][number];

const fail = (error: unknown): never => {
  const e = (error as { errors?: Record<string, string[]>; message?: string } | undefined) ?? {};
  throw new Error(Object.values(e.errors ?? {})[0]?.[0] ?? e.message ?? 'error');
};

export async function loadMyAssociations(): Promise<MyAssociation[]> {
  const { data } = await api().GET('/me/associations');

  return data ? data.data : [];
}

export async function setRegistration(event: string, going: boolean): Promise<void> {
  const { error } = going ? await api().POST('/me/associations/events/{event}/registration', { params: { path: { event } } }) : await api().DELETE('/me/associations/events/{event}/registration', { params: { path: { event } } });

  if (error) {
    fail(error);
  }
}

export async function setEnrolment(program: string, enrol: boolean): Promise<void> {
  const { error } = enrol ? await api().POST('/me/associations/programs/{program}/enrolment', { params: { path: { program } } }) : await api().DELETE('/me/associations/programs/{program}/enrolment', { params: { path: { program } } });

  if (error) {
    fail(error);
  }
}

/** Whether the event still has seats. */
export function hasSeats(event: Pick<AssociationEvent, 'capacity' | 'going'>): boolean {
  return event.capacity === null || event.going < event.capacity;
}
