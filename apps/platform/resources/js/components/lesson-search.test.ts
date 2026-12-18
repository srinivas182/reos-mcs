import { describe, expect, it } from 'vitest';
import { matchLessons } from './lesson-search';

const lessons = [
    {
        id: 1,
        title: '6.2 Agency disclosure',
        course: 'Principles of Real Estate II',
    },
    {
        id: 2,
        title: '6.3 Intermediary and appointed agents',
        course: 'Principles of Real Estate II',
    },
    {
        id: 3,
        title: 'Option period basics',
        course: 'Contracts for new agents',
    },
];

describe('lesson suggestions (S23.8)', () => {
    it('lists lessons with every word typed, names starting with it first', () => {
        expect(matchLessons(lessons, 'agen').map((l) => l.id)).toEqual([
            1, 2, 3,
        ]);
        expect(matchLessons(lessons, 'option').map((l) => l.id)).toEqual([3]);
        expect(matchLessons(lessons, 'agency discl').map((l) => l.id)).toEqual([
            1,
        ]);
        expect(matchLessons(lessons, '  ')).toEqual([]);
    });
});
