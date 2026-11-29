# Load tests (k6)

Sprint 19.1 (ADR 0096). Each role's busiest journeys, weighted by how often people use them: candidates and agents 40% each, brokers 10%, and instructors, schools, providers and associations the rest. Every request is tagged with its journey, so the results break down by screen.

## Files

- `smoke.js`: a few users for 30 seconds. **CI runs it on every change** (Platform tests), against the seeded demo data.
- `load.js`: the Sprint 19 target. It ramps to 2× launch load (100,000 concurrent users, 20,000 requests a second) and holds for 30 minutes. Passes when p95 is under 300 ms (500 ms for broker reports), p99 under 800 ms and errors under 0.1%. `PROFILE=step` ramps in 10% steps to find where p95 bends.
- `lib/journeys.js`: what each role does.
- `lib/config.js`: the base URL and tokens.

## Run it

```bash
# 1. Demo data and tokens (refused in production; staging needs REOS_LOAD_TESTING=true)
cd apps/platform
php artisan migrate --seed
php artisan reos:load:tokens          # writes load/k6/tokens.json (git-ignored)

# 2. Smoke, locally
php artisan serve &
cd ../../load/k6 && k6 run smoke.js

# 3. The target, against staging on AWS only (never production), from k6 Cloud or a load-generator fleet
k6 run -e BASE_URL=https://staging.reos.com -e TARGET_VUS=100000 load.js

# 4. Tidy up
php artisan reos:load:tokens --forget
```

A single machine can't generate 100,000 users. Use k6 Cloud, or `k6 run --execution-segment` across several generators.
