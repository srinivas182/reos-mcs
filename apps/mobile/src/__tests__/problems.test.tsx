import * as DocumentPicker from 'expo-document-picker';
import { fireEvent, render, screen, waitFor } from '@testing-library/react-native';
import { I18nextProvider } from 'react-i18next';

import MeScreen from '@/app/me';
import type { Me } from '@/lib/auth';
import { i18n } from '@/lib/i18n';
import { rememberScreen, screenBefore } from '@/lib/problems';
import { ToastProvider } from '@/ui';

const mockApi = { POST: jest.fn() };
const sofia = {
  id: 1,
  name: 'Sofia Reyes',
  email: 'sofia.reyes@example.com',
  phone: null,
  roles: [{ role: 'candidate', organisation: { id: 5, name: 'Texas Realty School', type: 'school' }, admin: false }],
  active_role: { role: 'candidate', organisation_id: 5 },
  permissions: [],
  two_step: { enabled: false, required: false },
} as unknown as Me;

jest.mock('expo-router', () => ({ router: { push: jest.fn(), back: jest.fn() }, usePathname: () => '/me' }));
jest.mock('expo-document-picker', () => ({ getDocumentAsync: jest.fn() }));
jest.mock('@/lib/api', () => ({ api: () => mockApi }));
jest.mock('@/lib/auth', () => ({ useAuth: () => ({ user: sofia, switchRole: jest.fn(), signOut: jest.fn(), refresh: jest.fn() }) }));

const wrap = (ui: React.ReactElement) => (
  <I18nextProvider i18n={i18n}>
    <ToastProvider>{ui}</ToastProvider>
  </I18nextProvider>
);

beforeEach(() => jest.clearAllMocks());

describe('Report a problem on the phone (B19.4)', () => {
  it('remembers the screen before Me', () => {
    rememberScreen('/');
    rememberScreen('/licence-journey');
    rememberScreen('/me');

    expect(screenBefore('/me')).toBe('/licence-journey');
  });

  it('sends the kind, what happened, a screenshot and where it happened, from Me', async () => {
    rememberScreen('/licence-journey');
    rememberScreen('/me');
    jest.mocked(DocumentPicker.getDocumentAsync).mockResolvedValue({
      canceled: false,
      assets: [{ uri: 'file:///cache/today.png', name: 'today.png', mimeType: 'image/png', lastModified: 0, size: 2048 }],
    } as DocumentPicker.DocumentPickerResult);
    mockApi.POST.mockResolvedValueOnce({ data: { data: { id: 'r1', kind: 'hard', status: 'new', created_at: null } }, error: undefined, response: { ok: true, status: 201 } });
    await render(wrap(<MeScreen />));

    await fireEvent.press(screen.getByRole('button', { name: 'Report a problem' }));
    expect(screen.getByText(/The screen you were on, your role and organization/)).toBeOnTheScreen();
    await fireEvent.press(screen.getByRole('radio', { name: 'Hard to use' }));
    await fireEvent.changeText(screen.getByLabelText('What happened?'), 'I couldn’t find where to change my exam date.');
    await fireEvent.press(screen.getByRole('button', { name: 'Screenshot (optional)' }));
    await waitFor(() => expect(screen.getByRole('button', { name: 'today.png' })).toBeOnTheScreen());
    const appended = jest.spyOn(FormData.prototype, 'append');
    await fireEvent.press(screen.getByRole('button', { name: 'Send report' }));

    await waitFor(() => expect(screen.getByText('Thanks. Your report reached the RealPod team.')).toBeOnTheScreen());
    expect(mockApi.POST.mock.calls[0]?.[0]).toBe('/problem-reports');
    const parts = Object.fromEntries(appended.mock.calls.map((call) => [call[0], call[1]]));
    appended.mockRestore();
    expect(parts).toMatchObject({ kind: 'hard', body: 'I couldn’t find where to change my exam date.', 'context[path]': '/licence-journey', 'context[locale]': 'en', 'context[text_size]': 'standard' });
    expect(parts.screenshot).toEqual({ uri: 'file:///cache/today.png', name: 'today.png', type: 'image/png' });
  });

  it('keeps the report when it doesn’t send', async () => {
    mockApi.POST.mockResolvedValueOnce({ data: undefined, error: { message: 'Network request failed' }, response: { ok: false, status: 0 } });
    await render(wrap(<MeScreen />));

    await fireEvent.press(screen.getByRole('button', { name: 'Report a problem' }));
    await fireEvent.changeText(screen.getByLabelText('What happened?'), 'The lesson video stops.');
    await fireEvent.press(screen.getByRole('button', { name: 'Send report' }));

    expect(await screen.findByText("Your report didn't send. Check your connection and try again.")).toBeOnTheScreen();
    expect(screen.getByDisplayValue('The lesson video stops.')).toBeOnTheScreen();
  });
});
