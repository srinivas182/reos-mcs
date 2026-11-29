// Smoke: a few users for 30 seconds, in CI on every change (A19.1). It
// proves the journeys answer and nothing has regressed badly; the real
// targets are in load.js.
import { visit } from './lib/journeys.js';

export const options = {
  vus: Number(__ENV.VUS || 5),
  duration: __ENV.DURATION || '30s',
  thresholds: {
    http_req_failed: ['rate<0.01'],
    // A single-process dev server in CI: generous, but catches a 10× regression.
    http_req_duration: [`p(95)<${__ENV.P95 || 1500}`],
    checks: ['rate>0.99'],
  },
};

export default visit;
