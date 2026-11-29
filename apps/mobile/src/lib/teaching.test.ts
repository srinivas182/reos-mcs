import { loadInsights, missRate, nudge, reply } from './teaching';

const mockApi = { GET: jest.fn(), POST: jest.fn(), PUT: jest.fn() };
jest.mock('@/lib/api', () => ({ api: () => mockApi }));

describe('teaching on the phone (A18.3)', () => {
  it('loads insights, nudges with the lesson, and replies to a review', async () => {
    mockApi.GET.mockResolvedValueOnce({ data: { data: { students: 24, answers: 612, topics: [{ topic: 'math', missed: 61, answered: 140, students: 15, lesson: { id: 301, title: 'Proration at closing' } }], questions: [], lessons: [] } } });
    await expect(loadInsights()).resolves.toMatchObject({ students: 24 });

    mockApi.POST.mockResolvedValueOnce({ data: { sent: 15 } });
    await expect(nudge('math', 301, '  Ten minutes before Friday. ')).resolves.toBe(15);
    expect(mockApi.POST).toHaveBeenLastCalledWith('/teaching/nudges', { body: { topic: 'math', lesson_id: 301, note: 'Ten minutes before Friday.' } });

    mockApi.POST.mockResolvedValueOnce({ error: { errors: { topic: ['You already nudged students about this topic this week.'] } } });
    await expect(nudge('math', null, '')).rejects.toThrow('You already nudged students about this topic this week.');

    mockApi.PUT.mockResolvedValueOnce({ data: { data: { uuid: 'b1', reply: 'Thanks, Ava!' } } });
    await expect(reply('b1', 'Thanks, Ava!')).resolves.toMatchObject({ reply: 'Thanks, Ava!' });

    expect(missRate({ missed: 61, answered: 140 })).toBeCloseTo(0.4357, 3);
    expect(missRate({ missed: 0, answered: 0 })).toBe(0);
  });
});
