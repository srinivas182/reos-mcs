// The Sprint 19 target (A19.1, Sprint Plan 19.1): 2× launch load,
// 100,000 concurrent users and 20,000 requests a second, p95 under 300 ms.
// Run from k6 Cloud or a fleet of load generators against staging on AWS,
// never against production. PROFILE=step ramps in stages to find the knee.
import { visit } from './lib/journeys.js';

const target = Number(__ENV.TARGET_VUS || 100000);
const profiles = {
  // Ramp to 2× and hold for 30 minutes.
  target: [
    { duration: '10m', target: target / 2 },
    { duration: '10m', target },
    { duration: '30m', target },
    { duration: '5m', target: 0 },
  ],
  // Steps of 10% to see where p95 bends.
  step: Array.from({ length: 10 }, (_, i) => ({ duration: '5m', target: Math.round((target * (i + 1)) / 10) })),
};

export const options = {
  scenarios: {
    reos: { executor: 'ramping-vus', startVUs: 0, stages: profiles[__ENV.PROFILE || 'target'], gracefulRampDown: '1m' },
  },
  thresholds: {
    http_req_failed: ['rate<0.001'],
    http_req_duration: ['p(95)<300', 'p(99)<800'],
    'http_req_duration{journey:agent}': ['p(95)<300'],
    'http_req_duration{journey:candidate}': ['p(95)<300'],
    'http_req_duration{journey:broker}': ['p(95)<500'],
    http_reqs: [`rate>${Number(__ENV.TARGET_RPS || 20000) * 0.95}`],
  },
};

export default visit;
