// Shared settings for REOS load tests (A19.1, ADR 0096).
import { SharedArray } from 'k6/data';

export const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8000';

// Minted by `php artisan reos:load:tokens` (never committed).
export const tokens = new SharedArray('tokens', () => JSON.parse(open(__ENV.TOKENS || '../tokens.json')));

export function tokenFor(role) {
  const local = { candidate: 'sofia.reyes', agent: 'james.miller', broker: 'linda.park', mentor: 'dana.brooks', instructor: 'rachel.hughes', school_admin: 'paul.diaz', provider: 'ana.ruiz', association_admin: 'karen.webb', super_admin: 'ops' }[role];
  const row = tokens.find((t) => t.email.startsWith(`${local}@`));
  if (!row) throw new Error(`No token for ${role}; run reos:load:tokens`);
  return row.token;
}

export function headers(token) {
  return { headers: { Authorization: `Bearer ${token}`, Accept: 'application/json', 'Accept-Language': 'en' } };
}
