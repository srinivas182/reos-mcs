/**
 * Teaching on the phone (A18.3): the instructor's insights (most-missed
 * topics, with a nudge to the students who missed them), students at risk,
 * and session reviews with replies for instructors and mentors.
 */
import type { paths } from '@reos/api-client';

import { api } from '@/lib/api';

type Got<P extends keyof paths> = paths[P] extends { get: { responses: { 200: { content: { 'application/json': infer B } } } } } ? B : never;

export type Insights = Got<'/teaching/insights'>['data'];
export type TopicRow = Insights['topics'][number];
export type Student = Got<'/teaching/students'>['data'][number];
export type Reviews = Got<'/teaching/reviews'>['data'];
export type Review = Reviews['reviews'][number];

const fail = (error: unknown): never => {
  const e = (error as { errors?: Record<string, string[]>; message?: string } | undefined) ?? {};
  throw new Error(Object.values(e.errors ?? {})[0]?.[0] ?? e.message ?? 'error');
};

export async function loadInsights(): Promise<Insights | null> {
  const { data } = await api().GET('/teaching/insights');

  return data ? data.data : null;
}

export async function loadStudents(): Promise<Student[]> {
  const { data } = await api().GET('/teaching/students');

  return data ? data.data : [];
}

export async function loadReviews(): Promise<Reviews | null> {
  const { data } = await api().GET('/teaching/reviews');

  return data ? data.data : null;
}

/** Nudges the students who missed a topic; resolves with how many were told. */
export async function nudge(topic: TopicRow['topic'], lessonId: number | null, note: string): Promise<number> {
  const { data, error } = await api().POST('/teaching/nudges', { body: { topic, lesson_id: lessonId, note: note.trim() === '' ? null : note.trim() } });

  if (error || !data) {
    return fail(error);
  }

  return data.sent;
}

export async function reply(booking: string, text: string): Promise<Review> {
  const { data, error } = await api().PUT('/teaching/reviews/{booking}/reply', { params: { path: { booking } }, body: { reply: text } });

  if (error || !data) {
    return fail(error);
  }

  return data.data;
}

/** Wrong answers as a share of all answers, for ordering and the bar. */
export function missRate(topic: Pick<TopicRow, 'missed' | 'answered'>): number {
  return topic.answered === 0 ? 0 : topic.missed / topic.answered;
}
