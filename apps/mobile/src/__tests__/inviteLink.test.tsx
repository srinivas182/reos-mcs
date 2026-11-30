import { fireEvent, render, screen, waitFor } from '@testing-library/react-native';
import { I18nextProvider } from 'react-i18next';

import { router } from 'expo-router';

import InviteLinkScreen from '@/app/invite/[token]';
import { i18n } from '@/lib/i18n';
import { ToastProvider } from '@/ui';

const TOKEN = 'Q3f9Lk2mN8pR4tV6xZ1aB5cD7eF0gH2jK4lM6nP8qR0sT2uV';
const mockApi = { POST: jest.fn() };

jest.mock('expo-router', () => ({
  router: { back: jest.fn(), replace: jest.fn(), canGoBack: () => false },
  useLocalSearchParams: () => ({ token: 'Q3f9Lk2mN8pR4tV6xZ1aB5cD7eF0gH2jK4lM6nP8qR0sT2uV' }),
}));
jest.mock('@/lib/api', () => ({ api: () => mockApi }));

const wrap = () => (
  <I18nextProvider i18n={i18n}>
    <ToastProvider>
      <InviteLinkScreen />
    </ToastProvider>
  </I18nextProvider>
);

describe('An invite link opened in the app (C21.6)', () => {
  beforeEach(() => jest.clearAllMocks());

  it('checks the link at once, without asking for the code, then joins', async () => {
    mockApi.POST.mockResolvedValueOnce({ data: { data: { tenant: 'Gulf Coast Homes', team: null, role: 'agent', move: null } } }).mockResolvedValueOnce({ data: { data: { organisation: 'Gulf Coast Homes', role: 'agent' } } });
    await render(wrap());

    expect(await screen.findByText('Gulf Coast Homes invites you.')).toBeOnTheScreen();
    expect(mockApi.POST).toHaveBeenCalledWith('/me/moves/preview', { body: { token: TOKEN } });
    expect(screen.getByText('Your invite')).toBeOnTheScreen();
    expect(screen.queryByText('Invite code')).toBeNull();

    fireEvent.press(screen.getByRole('button', { name: 'Join Gulf Coast Homes' }));
    await waitFor(() => expect(router.replace).toHaveBeenCalledWith('/'));
    expect(mockApi.POST).toHaveBeenLastCalledWith('/me/moves', { body: { token: TOKEN, confirm: false } });
  });

  it('says when the invite is closed or for someone else', async () => {
    mockApi.POST.mockResolvedValueOnce({ error: { errors: { code: ['This invite has expired, was withdrawn or was already used.'] } } });
    await render(wrap());

    expect(await screen.findByText('This invite has expired, was withdrawn or was already used.')).toBeOnTheScreen();
  });
});
