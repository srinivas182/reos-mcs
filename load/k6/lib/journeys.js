// What each role does most, weighted by how often (A19.1). Every request is
// tagged with its journey so results break down by screen.
import http from 'k6/http';
import { check, group, sleep } from 'k6';
import { BASE_URL, headers, tokenFor } from './config.js';

const day = (offset) => new Date(Date.now() + offset * 86400000).toISOString().slice(0, 10);
const week = [day(0), day(7)];

const get = (token, path, journey) => {
  const res = http.get(`${BASE_URL}${path}`, { ...headers(token), tags: { journey, name: path.split('?')[0] } });
  check(res, { [`${path} answered`]: (r) => r.status === 200 });
  return res;
};

export const journeys = {
  // Candidates: Today, practice, the catalogue (the biggest group at launch).
  candidate: { weight: 40, run: (t) => group('candidate', () => {
    get(t, '/api/v1/me', 'candidate');
    get(t, '/api/v1/me/study', 'candidate');
    get(t, '/api/v1/practice/tests', 'candidate');
    get(t, '/api/v1/integrations/live', 'candidate');
  }) },
  // Licensed agents: Today, contacts, deals, calendar, notifications.
  agent: { weight: 40, run: (t) => group('agent', () => {
    get(t, '/api/v1/agent/today', 'agent');
    get(t, '/api/v1/contacts', 'agent');
    get(t, '/api/v1/deals', 'agent');
    get(t, `/api/v1/calendar/events?from=${week[0]}&to=${week[1]}`, 'agent');
    get(t, '/api/v1/notifications', 'agent');
  }) },
  // Brokers: oversight and the closings report.
  broker: { weight: 10, run: (t) => group('broker', () => {
    get(t, '/api/v1/organisation/oversight', 'broker');
    get(t, '/api/v1/organisation/reports/closings?period=this_month', 'broker');
  }) },
  instructor: { weight: 4, run: (t) => group('instructor', () => {
    get(t, '/api/v1/teaching/insights', 'instructor');
  }) },
  school_admin: { weight: 2, run: (t) => group('school', () => {
    get(t, '/api/v1/school/ce-reports', 'school');
  }) },
  provider: { weight: 2, run: (t) => group('provider', () => {
    get(t, '/api/v1/provider/profile', 'provider');
  }) },
  association_admin: { weight: 2, run: (t) => group('association', () => {
    get(t, '/api/v1/association/members', 'association');
  }) },
};

const roles = Object.keys(journeys);
const total = roles.reduce((n, r) => n + journeys[r].weight, 0);

/** One visit by a role picked by weight, then a short think time. */
export function visit() {
  let pick = Math.random() * total;
  const role = roles.find((r) => (pick -= journeys[r].weight) < 0) || 'agent';
  journeys[role].run(tokenFor(role));
  sleep(Math.random() * 2 + 0.5);
}
