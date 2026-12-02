import { fireEvent, render, screen } from '@testing-library/react-native';
import { I18nextProvider } from 'react-i18next';

import CommunityScreen from '@/app/communities/[uuid]';
import { i18n } from '@/lib/i18n';

const mockApi = { GET: jest.fn(), PUT: jest.fn(), POST: jest.fn(), DELETE: jest.fn() };

jest.mock('expo-router', () => {
  const { useEffect } = jest.requireActual<typeof import('react')>('react');

  return { router: { back: jest.fn() }, useLocalSearchParams: () => ({ uuid: 'c-1' }), useFocusEffect: (effect: () => void) => useEffect(effect, [effect]) };
});
jest.mock('@/lib/api', () => ({ api: () => mockApi }));

const community = {
  id: 'c-1',
  name: 'Chen Home Lending: Buyer Ready',
  about: null,
  owner: 'Maya Chen',
  is_owner: false,
  member: true,
  members: 19,
  invite_url: null,
  qr_url: null,
  posts: [],
  resources: [],
  sessions: [],
  leaderboard: {
    month: [
      { rank: 1, name: 'Maria Garcia', points: 34, me: false },
      { rank: 2, name: 'James Miller', points: 22, me: true },
    ],
    all_time: [{ rank: 1, name: 'James Miller', points: 86, me: true }],
    me: { month: 22, all_time: 86, rank: 2, on_leaderboard: true },
    rules: { post: 2, posts_a_day: 3, attended: 10 },
  },
};

const wrap = () => (
  <I18nextProvider i18n={i18n}>
    <CommunityScreen />
  </I18nextProvider>
);

describe('A community leaderboard on the phone (B21.5)', () => {
  it('shows this month and all time, where I stand, and that points are not money', async () => {
    mockApi.GET.mockResolvedValue({ data: { data: community } });
    await render(wrap());

    expect(await screen.findByText('1. Maria Garcia')).toBeOnTheScreen();
    expect(screen.getByText('2. James Miller (you)')).toBeOnTheScreen();
    expect(screen.getByText("You're number 2 this month, with 22 points this month and 86 in all.")).toBeOnTheScreen();
    expect(screen.getByText(/aren't money or RealPod points/)).toBeOnTheScreen();

    fireEvent.press(screen.getByRole('radio', { name: 'All time' }));
    expect(await screen.findByText('1. James Miller (you)')).toBeOnTheScreen();
    expect(screen.getByText('86 points')).toBeOnTheScreen();
  });

  it('leaves the leaderboard', async () => {
    mockApi.GET.mockResolvedValue({ data: { data: community } });
    mockApi.PUT.mockResolvedValue({ data: { on: false } });
    await render(wrap());

    fireEvent(await screen.findByRole('switch', { name: 'Show me on the leaderboard' }), 'valueChange', false);
    expect(mockApi.PUT).toHaveBeenCalledWith('/communities/{community}/leaderboard', { params: { path: { community: 'c-1' } }, body: { on: false } });
    expect(await screen.findByText('Leaderboard setting saved.')).toBeOnTheScreen();
  });
});
