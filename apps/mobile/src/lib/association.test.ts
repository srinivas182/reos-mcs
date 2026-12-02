import { hasSeats, loadMyAssociations, priceKeys, setEnrolment, setRegistration } from './association';

const mockApi = { GET: jest.fn(), POST: jest.fn(), DELETE: jest.fn() };
jest.mock('@/lib/api', () => ({ api: () => mockApi }));

describe('my association on the phone (A18.1b)', () => {
  it('registers, cancels, joins and says when an event is full', async () => {
    mockApi.GET.mockResolvedValueOnce({ data: { data: [{ id: 1, name: 'Texas REALTORS®', nrds_id: '108412233', events: [], programs: [] }] } });
    await expect(loadMyAssociations()).resolves.toHaveLength(1);

    mockApi.POST.mockResolvedValueOnce({ data: { going: true, status: 'going', checkout_url: null } });
    await expect(setRegistration('e1', true)).resolves.toEqual({ status: 'going', checkout_url: null });
    expect(mockApi.POST).toHaveBeenLastCalledWith('/me/associations/events/{event}/registration', { params: { path: { event: 'e1' } } });
    mockApi.DELETE.mockResolvedValueOnce({ data: { going: false } });
    await setRegistration('e1', false);
    expect(mockApi.DELETE).toHaveBeenCalled();

    mockApi.POST.mockResolvedValueOnce({ error: { errors: { program: ["This program isn't taking new members."] } } });
    await expect(setEnrolment('p1', true)).rejects.toThrow("This program isn't taking new members.");

    expect(hasSeats({ capacity: 2, going: 2 })).toBe(false);
    expect(hasSeats({ capacity: null, going: 400 })).toBe(true);
  });

  it('holds a paid seat with where to pay, and names the prices (C21.7)', async () => {
    mockApi.POST.mockResolvedValueOnce({ data: { going: false, status: 'held', checkout_url: 'https://texas-realtors.realpod.app/checkout/9' } });
    await expect(setRegistration('e1', true)).resolves.toEqual({ status: 'held', checkout_url: 'https://texas-realtors.realpod.app/checkout/9' });

    expect(priceKeys({ price: { member: 4500, public: 9500 } })).toEqual([
      { key: 'associations.events.prices.member', price: 4500 },
      { key: 'associations.events.prices.public', price: 9500 },
    ]);
    expect(priceKeys({ price: { member: null, public: 2500 } })?.[0]).toEqual({ key: 'associations.events.prices.memberFree' });
    expect(priceKeys({ price: { member: 1500, public: null } })?.[1]).toEqual({ key: 'associations.events.prices.membersOnly' });
    expect(priceKeys({ price: { member: null, public: null } })).toBeNull();
  });
});

