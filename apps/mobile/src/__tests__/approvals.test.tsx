import { fireEvent, render, screen } from '@testing-library/react-native';
import { router } from 'expo-router';
import { I18nextProvider } from 'react-i18next';

import ReviewScreen from '@/app/brokerage/review';
import { i18n } from '@/lib/i18n';

const mockApi = { GET: jest.fn(), POST: jest.fn() };

jest.mock('expo-router', () => ({
  router: { back: jest.fn(), push: jest.fn() },
  useLocalSearchParams: () => ({ kind: 'coordinator', id: 's1' }),
}));
jest.mock('expo-web-browser', () => ({ openBrowserAsync: jest.fn() }));
jest.mock('@/lib/api', () => ({ api: () => mockApi }));

const queue = {
  brokerage: 'Lone Star Realty',
  scope: 'brokerage',
  team: null,
  fallback_hours: 4,
  timezone: 'America/Chicago',
  coordinator_approval: true,
  can: { posts: true, questions: true, coordinators: true, settings: true },
  counts: { posts: 0, pages: 0, questions: 0, coordinators: 1, overdue: 0 },
  items: [
    {
      kind: 'coordinator',
      id: 's1',
      agent: 'James Miller',
      summary: 'Brooks Closings · 1302 Live Oak St',
      waiting_since: null,
      hours: 0.5,
      overdue: false,
      detail: { coordinator: 'Tina Brooks', business: 'Brooks Closings', property: '1302 Live Oak St', switches: { dates: true, documents: true, parties: false, messages: false } },
    },
  ],
};

describe('Coordinator requests on the broker’s phone (A21.1)', () => {
  it('shows what the coordinator would see, and approves it', async () => {
    mockApi.GET.mockResolvedValue({ data: { data: queue } });
    mockApi.POST.mockResolvedValue({ data: { data: { ...queue, items: [] } } });
    await render(
      <I18nextProvider i18n={i18n}>
        <ReviewScreen />
      </I18nextProvider>,
    );

    expect(await screen.findByText('James Miller wants to share 1302 Live Oak St with Tina Brooks of Brooks Closings.')).toBeOnTheScreen();
    expect(screen.getByText('• Key dates')).toBeOnTheScreen();
    expect(screen.getByText('• Documents')).toBeOnTheScreen();
    expect(screen.queryByText('• Parties and contacts')).toBeNull();

    await fireEvent.press(screen.getByRole('button', { name: 'Approve' }));
    expect(mockApi.POST).toHaveBeenCalledWith('/organisation/approvals/{kind}/{item}', {
      params: { path: { kind: 'coordinator', item: 's1' } },
      body: { action: 'approve', text: null, add_to_knowledge: false },
    });
    expect(router.back).toHaveBeenCalled();
  });
});
