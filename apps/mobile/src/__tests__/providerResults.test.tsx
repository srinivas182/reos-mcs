import { render, screen } from '@testing-library/react-native';
import { I18nextProvider } from 'react-i18next';

import ProviderResultsScreen from '@/app/provider/results';
import { i18n } from '@/lib/i18n';
import { replyParts } from '@/lib/providerResults';

const mockApi = { GET: jest.fn() };

jest.mock('expo-router', () => {
  const { useEffect } = jest.requireActual<typeof import('react')>('react');

  return { router: { back: jest.fn() }, useFocusEffect: (effect: () => void) => useEffect(effect, [effect]) };
});
jest.mock('@/lib/api', () => ({ api: () => mockApi }));

const results = {
  since: '2026-06-01',
  totals: { sent: 24, accepted: 14, declined: 3, no_answer: 5, waiting: 2, connected: 6, connections: 19, files: 11 },
  rate: 64,
  reply_minutes: 38,
  rating: { average: 4.8, count: 9 },
  months: [
    { month: '2026-10', sent: 6, accepted: 4, connected: 1 },
    { month: '2026-11', sent: 4, accepted: 2, connected: 1 },
  ],
};

const wrap = () => (
  <I18nextProvider i18n={i18n}>
    <ProviderResultsScreen />
  </I18nextProvider>
);

describe('Provider results on the phone (B21.4)', () => {
  it('shows how agents answered, connections, reply time and rating, newest month first', async () => {
    mockApi.GET.mockResolvedValue({ data: { data: results } });
    await render(wrap());

    expect(await screen.findByText('Yes rate: 64%')).toBeOnTheScreen();
    expect(screen.getByText('Agents you work with now: 19')).toBeOnTheScreen();
    expect(screen.getByText('Your reply time: 38 minutes')).toBeOnTheScreen();
    expect(screen.getByText('Your rating: 4.8 from 9 reviews')).toBeOnTheScreen();
    expect(screen.getAllByText(/Requests sent \d/)[0]).toHaveTextContent(/November 2026/);
    expect(screen.getByText(/never records them/)).toBeOnTheScreen();
  });

  it('shows an empty state before anything happens, and hours for slow replies', async () => {
    mockApi.GET.mockResolvedValue({
      data: { data: { ...results, totals: { sent: 0, accepted: 0, declined: 0, no_answer: 0, waiting: 0, connected: 0, connections: 0, files: 0 }, rating: { average: null, count: 0 } } },
    });
    await render(wrap());

    expect(await screen.findByText('No results yet')).toBeOnTheScreen();
    expect(replyParts(300)).toEqual({ key: 'providers.results.replyHours', count: 5 });
  });
});
