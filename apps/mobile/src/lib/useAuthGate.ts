import { type Href, router, useGlobalSearchParams, usePathname, useSegments } from 'expo-router';
import { useEffect } from 'react';

import { rememberInvite, routeForLink, takeInvite } from '@/lib/appLinks';
import { useAuth, type Me } from '@/lib/auth';
import { hasSignedInBefore } from '@/lib/onboarding';

/** Screens of the 60-second setup that only make sense once signed in. */
const SETUP = ['setup', 'plan'];

/** A candidate who hasn't done the 60-second setup yet (journey screen 8). */
export const needsSetup = (user: Me | null): boolean => user !== null && !user.onboarding.completed && user.onboarding.path === 'become_agent';

/**
 * Keeps people on the right screens:
 * - signed out → the path chooser on first launch (journey screen 1), Sign in after that;
 * - locked → Face ID unlock;
 * - signed in → the 60-second setup if it's due, otherwise wherever the
 *   sign-in said (new phone, Face ID offer or Today), never back to sign-in;
 * - an invite link opened while signed out (C21.6) waits through sign-in
 *   (and the setup), then opens.
 */
export function useAuthGate(): void {
  const { status, user, landing, clearLanding } = useAuth();
  // Read as plain strings: the generated route types narrow this tuple.
  const segments: readonly string[] = useSegments();
  const group = segments[0];
  const screen = segments[1];
  const inAuth = group === '(auth)';
  const inOnboarding = group === '(onboarding)';
  const onLock = group === 'lock';
  const onSetup = inOnboarding && SETUP.includes(screen ?? '');
  const pathname = usePathname();
  const { via } = useGlobalSearchParams<{ via?: string }>();
  const invite = routeForLink(via === 'qr' ? `${pathname}?via=qr` : pathname);

  useEffect(() => {
    if (status === 'loading') {
      return;
    }

    if (status === 'signedOut') {
      if (invite !== null) {
        rememberInvite(invite);
      }

      if (!inAuth && (!inOnboarding || onSetup)) {
        router.replace(hasSignedInBefore() ? '/sign-in' : '/start');
      }
    } else if (status === 'locked') {
      if (!onLock) {
        router.replace('/lock');
      }
    } else if (needsSetup(user)) {
      if (!onSetup) {
        router.replace('/setup');
        clearLanding();
      }
    } else if (inAuth || onLock || landing !== null) {
      // An invite waiting for sign-in opens instead of Today; a new phone or the Face ID offer comes first.
      const waiting = landing === null || landing === '/' ? takeInvite() : null;
      router.replace((waiting as Href | null) ?? landing ?? '/');
      clearLanding();
    } else if (group !== 'new-device' && group !== 'face-id') {
      const waiting = takeInvite();

      if (waiting !== null) {
        router.replace(waiting as Href);
      }
    }
  }, [status, user, group, inAuth, inOnboarding, onLock, onSetup, landing, clearLanding, invite]);
}
