import type { TFunction } from 'i18next';

/**
 * A session topic in words: mentors pick from a list of keys
 * ("first_deals" → "First deals"); instructors may type their own, shown
 * as written.
 */
export function topicLabel(t: TFunction, topic: string): string {
    return t(`mentoring.topics.${topic}`, { defaultValue: topic });
}
