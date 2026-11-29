import { loadMyReviews, reportReview } from './provider-reviews';

const mockApi = { GET: jest.fn(), POST: jest.fn(), DELETE: jest.fn() };
jest.mock('@/lib/api', () => ({ api: () => mockApi }));

describe('a provider’s reviews on the phone (B18.1a)', () => {
  it('loads, reports with a reason and takes a report back', async () => {
    const mine = { average: 4.5, count: 2, reviews: [] };
    mockApi.GET.mockResolvedValueOnce({ data: { data: mine } });
    await expect(loadMyReviews()).resolves.toEqual(mine);

    mockApi.POST.mockResolvedValueOnce({ data: { data: mine } });
    await reportReview('r1', 'Not about an inspection.');
    expect(mockApi.POST).toHaveBeenLastCalledWith('/provider/reviews/{review}/report', { params: { path: { review: 'r1' } }, body: { reason: 'Not about an inspection.' } });

    mockApi.DELETE.mockResolvedValueOnce({ error: { errors: { review: ['This report was already decided.'] } } });
    await expect(reportReview('r1', null)).rejects.toThrow('This report was already decided.');
  });
});
