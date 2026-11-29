/** A provider's reviews on the phone (B18.1a): what agents said, and Report for REOS to decide. */
import type { paths } from '@reos/api-client';

import { api } from '@/lib/api';

type Got<P extends keyof paths> = paths[P] extends { get: { responses: { 200: { content: { 'application/json': infer B } } } } } ? B : never;

export type MyReviews = Got<'/provider/reviews'>['data'];
export type MyReview = MyReviews['reviews'][number];

const fail = (error: unknown): never => {
  const e = (error as { errors?: Record<string, string[]>; message?: string } | undefined) ?? {};
  throw new Error(Object.values(e.errors ?? {})[0]?.[0] ?? e.message ?? 'error');
};

export async function loadMyReviews(): Promise<MyReviews | null> {
  const { data } = await api().GET('/provider/reviews');

  return data ? data.data : null;
}

/** Reports a review with a reason, or takes the report back when `reason` is null. */
export async function reportReview(review: string, reason: string | null): Promise<MyReviews> {
  const { data, error } = reason === null ? await api().DELETE('/provider/reviews/{review}/report', { params: { path: { review } } }) : await api().POST('/provider/reviews/{review}/report', { params: { path: { review } }, body: { reason } });

  if (error || !data) {
    return fail(error);
  }

  return data.data;
}
