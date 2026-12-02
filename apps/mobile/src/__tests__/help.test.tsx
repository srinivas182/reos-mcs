import { fireEvent, render, screen } from '@testing-library/react-native';
import { router } from 'expo-router';
import { I18nextProvider } from 'react-i18next';

import HelpArticleScreen from '@/app/help/[slug]';
import HelpScreen from '@/app/help/index';
import { i18n } from '@/lib/i18n';
import { ToastProvider } from '@/ui';

const mockApi = { GET: jest.fn(), POST: jest.fn() };
const summary = (slug: string, title: string, roles: string[]) => ({ slug, title, summary: `${title} in a sentence.`, roles });
const index = {
  mine: [summary('agent-today', 'Your Today screen', ['agent']), summary('getting-started', 'Getting started with RealPod', ['all'])],
  others: [summary('broker-roster', 'Your agents and their licenses', ['broker'])],
  results: null,
};

jest.mock('expo-router', () => {
  const { useEffect } = jest.requireActual<typeof import('react')>('react');

  return {
    router: { push: jest.fn(), replace: jest.fn(), back: jest.fn() },
    usePathname: () => '/help',
    useLocalSearchParams: () => ({ slug: 'agent-today' }),
    useFocusEffect: (effect: () => void) => useEffect(effect, [effect]),
  };
});
jest.mock('expo-document-picker', () => ({ getDocumentAsync: jest.fn() }));
jest.mock('@/lib/api', () => ({ api: () => mockApi }));

const wrap = (ui: React.ReactElement) => (
  <I18nextProvider i18n={i18n}>
    <ToastProvider>{ui}</ToastProvider>
  </I18nextProvider>
);

beforeEach(() => jest.clearAllMocks());

describe('Help on the phone (B20.2a)', () => {
  it('lists the role’s articles first, then everything else, and opens one', async () => {
    mockApi.GET.mockResolvedValue({ data: { data: index } });
    await render(wrap(<HelpScreen />));

    expect(await screen.findByText('FOR YOU')).toBeOnTheScreen();
    expect(screen.getByText('EVERYTHING ELSE')).toBeOnTheScreen();
    expect(mockApi.GET).toHaveBeenCalledWith('/help', { params: { query: {} } });

    await fireEvent.press(screen.getByRole('button', { name: /Your Today screen/ }));
    expect(router.push).toHaveBeenCalledWith({ pathname: '/help/[slug]', params: { slug: 'agent-today' } });
  });

  it('searches, and says when nothing matches', async () => {
    mockApi.GET.mockResolvedValueOnce({ data: { data: index } }).mockResolvedValueOnce({ data: { data: { ...index, results: [] } } });
    await render(wrap(<HelpScreen />));
    await screen.findByText('FOR YOU');

    await fireEvent.changeText(screen.getByLabelText('Search help'), '  escrow  ');
    await fireEvent(screen.getByLabelText('Search help'), 'submitEditing');

    expect(await screen.findByText('No articles match')).toBeOnTheScreen();
    expect(screen.getByText('RESULTS FOR “ESCROW”')).toBeOnTheScreen();
    expect(mockApi.GET).toHaveBeenLastCalledWith('/help', { params: { query: { q: 'escrow' } } });
  });

  it('opens Report a problem from Help, without leaving it', async () => {
    mockApi.GET.mockResolvedValue({ data: { data: index } });
    await render(wrap(<HelpScreen />));
    await screen.findByText('FOR YOU');

    await fireEvent.press(screen.getByRole('button', { name: 'Report a problem' }));

    expect(screen.getByLabelText('What happened?')).toBeOnTheScreen();
    expect(router.back).not.toHaveBeenCalled();
  });

  it('says when help can’t be reached', async () => {
    mockApi.GET.mockResolvedValue({ data: undefined, error: { message: 'Network request failed' } });
    await render(wrap(<HelpScreen />));

    expect(await screen.findByText("Your report didn't send. Check your connection and try again.")).toBeOnTheScreen();
  });

  it('draws an article’s headings, steps and bold names, and its related articles', async () => {
    mockApi.GET.mockResolvedValue({
      data: {
        data: {
          slug: 'agent-today',
          title: 'Your Today screen',
          summary: 'Today shows what needs you first.',
          blocks: [
            { type: 'heading', text: 'Adding a to-do' },
            { type: 'list', ordered: true, items: [[{ text: 'Tap ', bold: false }, { text: 'Add', bold: true }, { text: '.', bold: false }], [{ text: 'Say or type it.', bold: false }]] },
            { type: 'paragraph', runs: [{ text: 'Done ones move to the end.', bold: false }] },
          ],
          related: [summary('agent-crm', 'Contacts and follow-ups', ['agent'])],
        },
      },
    });
    await render(wrap(<HelpArticleScreen />));

    expect(await screen.findByText('Adding a to-do')).toBeOnTheScreen();
    expect(mockApi.GET).toHaveBeenCalledWith('/help/{slug}', { params: { path: { slug: 'agent-today' } } });
    expect(screen.getByText('Today shows what needs you first.')).toBeOnTheScreen();
    expect(screen.getByText('Add')).toBeOnTheScreen();
    expect(screen.getByText('Say or type it.')).toBeOnTheScreen();
    expect(screen.getByText('Done ones move to the end.')).toBeOnTheScreen();

    await fireEvent.press(screen.getByRole('button', { name: /Contacts and follow-ups/ }));
    expect(router.replace).toHaveBeenCalledWith({ pathname: '/help/[slug]', params: { slug: 'agent-crm' } });
  });
});
