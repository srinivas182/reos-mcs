/**
 * Invite links that open the app (C21.6, ADR 0110). Universal links (iOS)
 * and App Links (Android) bring https://realpod.app/... and
 * https://<tenant>.realpod.app/... invite links here. Each is routed to its
 * screen, and kept through sign-in, so the link isn't lost between the web
 * and the app.
 */

/** The invite paths the app opens, the same as its screens and the server's association files. */
const INVITES: { pattern: RegExp; route: (m: RegExpExecArray, query: URLSearchParams) => string }[] = [
  // A brokerage, team, school or association invitation (A15.1).
  { pattern: /^\/invite\/([A-Za-z0-9]{48})\/?$/, route: (m) => `/invite/${m[1] ?? ''}` },
  // A community's link or QR code (B17.2): the QR code says so.
  { pattern: /^\/join\/community\/([a-z0-9]{6,24})\/?$/, route: (m, q) => `/join/community/${m[1] ?? ''}${q.get('via') === 'qr' ? '?via=qr' : ''}` },
  // Invite and earn (B14.3b).
  { pattern: /^\/join\/([A-Za-z2-9]{8})\/?$/, route: (m) => `/join/${m[1] ?? ''}` },
];

/** REOS's own addresses: realpod.app and every tenant on it. */
const REOS_HOST = /^([a-z0-9-]+\.)*realpod\.app$/;

/**
 * The app route for a link, or null when it isn't an invite. Takes a full
 * https link, a realpod:// link, or a path the router already has.
 */
export function routeForLink(link: string): string | null {
  let path = link;
  let query = new URLSearchParams();

  if (/^[a-z][a-z0-9+.-]*:/i.test(link)) {
    try {
      const url = new URL(link);

      if (url.protocol === 'https:' && !REOS_HOST.test(url.hostname)) {
        return null;
      }

      // realpod://invite/abc puts "invite" in the host.
      path = url.protocol === 'https:' ? url.pathname : `/${url.host}${url.pathname}`;
      query = url.searchParams;
    } catch {
      return null;
    }
  } else {
    const [bare = '', search = ''] = link.split('?');
    path = bare.startsWith('/') ? bare : `/${bare}`;
    query = new URLSearchParams(search);
  }

  for (const invite of INVITES) {
    const match = invite.pattern.exec(path);

    if (match) {
      return invite.route(match, query);
    }
  }

  return null;
}

let pending: string | null = null;

/** Keep an invite that arrived while signed out, to open after sign-in. */
export function rememberInvite(route: string): void {
  pending = route;
}

/** The invite waiting for sign-in, once. */
export function takeInvite(): string | null {
  const route = pending;
  pending = null;

  return route;
}
