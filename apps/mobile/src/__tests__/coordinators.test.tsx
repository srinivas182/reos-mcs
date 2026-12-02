import { fireEvent, render, screen } from '@testing-library/react-native';
import { I18nextProvider } from 'react-i18next';

import { CoordinatorsCard } from '@/features/coordinators/CoordinatorsCard';
import { i18n } from '@/lib/i18n';
import { ToastProvider } from '@/ui';

const mockApi = { GET: jest.fn(), POST: jest.fn(), PUT: jest.fn(), DELETE: jest.fn() };
jest.mock('@/lib/api', () => ({ api: () => mockApi }));

const off = { dates: true, documents: true, parties: false, messages: false };
const view = (shares: unknown[] = [], approval = false) => ({
  data: { data: { coordinators: [{ id: 41, name: 'Tina Brooks', business: 'Brooks Closings' }], approval, shares } },
});
const wrap = (closed = false) => (
  <I18nextProvider i18n={i18n}>
    <ToastProvider>
      <CoordinatorsCard deal="d1" closed={closed} />
    </ToastProvider>
  </I18nextProvider>
);

beforeEach(() => jest.clearAllMocks());

describe('Coordinators on the phone (A21.2)', () => {
  it('shares with a connected coordinator, and says when the broker approves first', async () => {
    mockApi.GET.mockResolvedValue(view([], true));
    mockApi.POST.mockResolvedValue({ data: { data: { id: 's1', status: 'pending', switches: off } } });
    await render(wrap());

    expect(await screen.findByText(/approves coordinator shares first/)).toBeOnTheScreen();
    await fireEvent.press(screen.getByRole('radio', { name: 'Tina Brooks. Brooks Closings' }));
    await fireEvent.press(screen.getByRole('button', { name: 'Share deal' }));

    expect(mockApi.POST).toHaveBeenCalledWith('/deals/{deal}/coordinators', { params: { path: { deal: 'd1' } }, body: { coordinator_id: 41, switches: off } });
    expect(await screen.findByText("Sent to your broker. Tina Brooks sees the deal once it's approved.")).toBeOnTheScreen();
  });

  it('shares by email with a coordinator outside RealPod', async () => {
    mockApi.GET.mockResolvedValue(view());
    mockApi.POST.mockResolvedValue({ data: { data: { id: 'g1', status: 'active', switches: off } } });
    await render(wrap());

    await fireEvent.changeText(await screen.findByLabelText("Coordinator's name"), 'Grace Hill');
    await fireEvent.changeText(screen.getByLabelText("Coordinator's email"), 'grace@hillclosings.example');
    await fireEvent.press(screen.getByRole('button', { name: 'Share by email' }));

    expect(mockApi.POST).toHaveBeenCalledWith('/deals/{deal}/coordinators/email', {
      params: { path: { deal: 'd1' } },
      body: { name: 'Grace Hill', email: 'grace@hillclosings.example', locale: 'en', switches: { dates: true, documents: true, parties: false } },
    });
    expect(await screen.findByText('Emailed Grace Hill a link to this file.')).toBeOnTheScreen();
  });

  it('changes what a coordinator sees, keeps messages off by email, and removes access', async () => {
    mockApi.GET.mockResolvedValue(
      view([
        { id: 's1', coordinator: 'Tina Brooks', guest: false, email: null, switches: off, status: 'active', end_reason: null, ended_at: null, note: null },
        { id: 'g1', coordinator: 'Grace Hill', guest: true, email: 'grace@hillclosings.example', switches: off, status: 'active', end_reason: null, ended_at: null, note: null },
        { id: 'o1', coordinator: 'Omar Diaz', guest: false, email: null, switches: off, status: 'declined', end_reason: 'declined', ended_at: null, note: 'Use our in-house coordinator.' },
      ]),
    );
    mockApi.PUT.mockResolvedValue({ data: {} });
    mockApi.DELETE.mockResolvedValue({ data: {} });
    await render(wrap());

    expect(await screen.findByText('Grace Hill · By email')).toBeOnTheScreen();
    expect(screen.getByText("Omar Diaz · Sent back by your broker · Your broker's note: Use our in-house coordinator.")).toBeOnTheScreen();

    const parties = screen.getAllByRole('switch', { name: 'Parties and contacts' });
    await fireEvent(parties[0], 'valueChange', true);
    expect(mockApi.PUT).toHaveBeenCalledWith('/deal-shares/{share}', { params: { path: { share: 's1' } }, body: { switches: { ...off, parties: true } } });
    expect(screen.getAllByRole('switch', { name: 'Messages to you' })[1]).toBeDisabled();

    await fireEvent.press(screen.getByRole('button', { name: 'Remove Grace Hill' }));
    expect(mockApi.DELETE).toHaveBeenCalledWith('/deal-shares/{share}', { params: { path: { share: 'g1' } } });
  });

  it('shares nothing new on a closed deal', async () => {
    mockApi.GET.mockResolvedValue(view());
    await render(wrap(true));

    expect(await screen.findByText("Closed and canceled deals can't be shared.")).toBeOnTheScreen();
    expect(screen.queryByRole('button', { name: 'Share by email' })).toBeNull();
  });
});
