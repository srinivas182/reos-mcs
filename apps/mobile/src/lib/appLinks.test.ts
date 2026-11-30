import { redirectSystemPath } from '@/app/+native-intent';

import { rememberInvite, routeForLink, takeInvite } from './appLinks';

const TOKEN = 'Q3f9Lk2mN8pR4tV6xZ1aB5cD7eF0gH2jK4lM6nP8qR0sT2uV';

describe('invite links that open the app (C21.6)', () => {
  it('routes invite links and QR codes on reos.com and tenant addresses to their screens (the done-when)', () => {
    expect(routeForLink(`https://lone-star.reos.com/invite/${TOKEN}`)).toBe(`/invite/${TOKEN}`);
    expect(routeForLink(`https://reos.com/invite/${TOKEN}/`)).toBe(`/invite/${TOKEN}`);
    expect(routeForLink('https://reos.com/join/community/k3v9q2m7tz?via=qr')).toBe('/join/community/k3v9q2m7tz?via=qr');
    expect(routeForLink('https://reos.com/join/community/k3v9q2m7tz')).toBe('/join/community/k3v9q2m7tz');
    expect(routeForLink('https://reos.com/join/ABCD2345')).toBe('/join/ABCD2345');
    expect(routeForLink(`reos://invite/${TOKEN}`)).toBe(`/invite/${TOKEN}`);
    expect(routeForLink('/join/community/k3v9q2m7tz?via=qr')).toBe('/join/community/k3v9q2m7tz?via=qr');

    // The system hands the app the link; the router opens the screen.
    expect(redirectSystemPath({ path: `https://lone-star.reos.com/invite/${TOKEN}`, initial: true })).toBe(`/invite/${TOKEN}`);
  });

  it('leaves everything else alone', () => {
    expect(routeForLink('https://reos.com/deals')).toBeNull();
    expect(routeForLink(`https://evil.example/invite/${TOKEN}`)).toBeNull();
    expect(routeForLink(`https://reos.com.evil.example/invite/${TOKEN}`)).toBeNull();
    expect(routeForLink('https://reos.com/invite/short')).toBeNull();
    expect(routeForLink('reos://auth?code=1')).toBeNull();
    expect(redirectSystemPath({ path: 'reos://auth?code=1', initial: false })).toBe('reos://auth?code=1');
  });

  it('keeps an invite through sign-in, once', () => {
    rememberInvite(`/invite/${TOKEN}`);
    expect(takeInvite()).toBe(`/invite/${TOKEN}`);
    expect(takeInvite()).toBeNull();
  });
});
