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

/** Registers, or cancels. A paid seat (C21.7) comes back held, with where to pay. */
export async function setRegistration(event: string, going: boolean): Promise<{ status: string; checkout_url: string | null }> {
  if (going) {
    const { data, error } = await api().POST('/me/associations/events/{event}/registration', { params: { path: { event } } });

    return data ? { status: data.status, checkout_url: data.checkout_url } : fail(error);
  }

  const { error } = await api().DELETE('/me/associations/events/{event}/registration', { params: { path: { event } } });

  return error ? fail(error) : { status: 'cancelled', checkout_url: null };
}

type PriceKey = 'associations.events.prices.member' | 'associations.events.prices.memberFree' | 'associations.events.prices.public' | 'associations.events.prices.membersOnly';

/** "Members $45 · Everyone else $95", or null for a free event (C21.7). */
export function priceKeys(event: Pick<AssociationEvent, 'price'>): { key: PriceKey; price?: number }[] | null {
  const { member, public: open } = event.price;

  if ((member ?? 0) === 0 && (open ?? 0) === 0) {
    return null;
  }

  return [
    member === null || member === 0 ? { key: 'associations.events.prices.memberFree' } : { key: 'associations.events.prices.member', price: member },
    open === null ? { key: 'associations.events.prices.membersOnly' } : { key: 'associations.events.prices.public', price: open },
  ];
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
