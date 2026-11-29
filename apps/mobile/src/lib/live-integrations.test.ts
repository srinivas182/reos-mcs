import { applyLive, fetchLive, isLiveUpdate, livePaused } from './live-integrations';
import { withLive } from './connections';

const mockApi = { GET: jest.fn() };
jest.mock('@/lib/api', () => ({ api: () => mockApi }));
jest.mock('@/lib/auth', () => ({ useAuth: () => ({ status: 'signedIn' }) }));

describe('paused tools, live (B18.2)', () => {
  it('takes a silent push, reads the list, and marks a paused tool at once', async () => {
    expect(isLiveUpdate({ kind: 'integrations', paused: ['skyslope'] })).toBe(true);
    expect(isLiveUpdate({ kind: 'message', path: '/messages/1' })).toBe(false);

    applyLive(['skyslope']);
    expect(livePaused()).toEqual(['skyslope']);

    mockApi.GET.mockResolvedValueOnce({ data: { data: { paused: ['dotloop', 'skyslope'], changed_at: '2026-11-29T15:00:00Z', ttl: 30 } } });
    await expect(fetchLive()).resolves.toBe(30);
    expect(mockApi.GET).toHaveBeenCalledWith('/integrations/live');
    expect(livePaused()).toEqual(['dotloop', 'skyslope']);

    const items = [
      { id: 'skyslope', status: 'enabled', action: 'connect' },
      { id: 'google-calendar', status: 'enabled', action: 'connect' },
    ] as unknown as Parameters<typeof withLive>[0];
    expect(withLive(items, livePaused()).map((i) => [i.id, i.status, i.action])).toEqual([
      ['skyslope', 'paused', 'none'],
      ['google-calendar', 'enabled', 'connect'],
    ]);
  });
});
