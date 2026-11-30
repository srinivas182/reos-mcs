import { routeForLink } from '@/lib/appLinks';

/**
 * Links the system hands the app (C21.6): an invite link or QR code goes to
 * its invite screen; anything else keeps the router's own handling.
 */
export function redirectSystemPath({ path }: { path: string; initial: boolean }): string {
  return routeForLink(path) ?? path;
}
