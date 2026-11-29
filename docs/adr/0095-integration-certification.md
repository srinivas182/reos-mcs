# ADR 0095: Integration certification suites, evidence and partner reviews

- Status: Accepted (B18.3)
- Date: 2026-11-29 (Sprint 18; spec in docs/sprints/S18-spec.md, decision 5)

## Context

REOS has fifteen connectors, each with a simulator and a real driver: CRMs, transaction tools, e-signature, calendars and social channels. Each was tested in its own sprint, but nothing showed, in one place and with evidence, that a connector works end to end today: connect, read, write back, take webhooks, and disconnect. Partner reviews (app reviews, partner applications, contracts) were tracked only as a status in the integrations register. Decision 5 sets the certification levels as simulator, sandbox and live. An integration is certified for the pilot at sandbox or live.

## Decision

1. **One suite per connector** (`App\Certification\CertificationSuite`), run through the connector's own driver. Its five steps:
   - **connect:** the real sign-in path with PKCE, or the API key the way people paste it;
   - **read:** every stream;
   - **write back:** what the product writes. A CRM gets a note. A calendar event is added and removed. A draft envelope is created and read back. A post is published, as a video on YouTube and TikTok. A transaction tool takes a document;
   - **webhooks:** a delivery signed the vendor's way is accepted and names the connection, and a forged one is refused. Tools without webhooks say they poll;
   - **disconnect:** revoke, then forget the synced rows.
2. **Levels:**
   - **Simulator:** the whole suite, inside a transaction that's rolled back, so nothing is left behind. CI runs it for every connector (`reos:integrations:certify --all`, inside the Pest suite), so a broken connector fails the build.
   - **Sandbox:** runs against a pilot account already connected in sandbox mode. Connect means refreshing the token. Read runs, and write back runs against the test account. Webhooks are confirmed in the partner's review, and the account stays connected.
   - **Live:** the same, but nothing is written to real customers' data.
3. **Evidence:** each run (`certification_runs`) keeps every step's outcome, time and detail, plus the driver class, the record counts, the app version, who ran it and the connection used. It's audited (`integration.certified`).
4. **Partner reviews** (`integration_reviews`):
   - status: not needed, not started, submitted, in review, changes requested or approved, with the reference and dates. Until someone edits it, the register's access status is shown;
   - every change is audited.
5. **Certified for the pilot** means a sandbox or live run passed and the partner review is approved or not needed. The back-office board (Integrations › Certification) shows each connector's level, its last run per level with the steps, Run (choosing the pilot account), and the review.

## Alternatives considered

- **Recorded HTTP fixtures per vendor as the certification** (like the calendar contract tests, ADR 0013). They prove the driver parses a vendor's answers, but not that today's account and keys work. Fixtures stay as unit-level contract tests, and certification runs against the simulator and real sandboxes.
- **Certifying through the full connect screens in a browser.** That's slower and flakier, and the driver is where vendor behaviour lives. The screens have their own tests.

## Consequences

- All fifteen connectors pass on the simulator in CI. Sandbox and live runs wait for partner sandboxes and pilot accounts; most register entries are still `not_started`, and the AWS environment comes at the end of the plan. The board shows exactly which ones are left.
- Non-connector integrations (payments, lookups, messaging, AI) keep their existing health checks and testers (B3, B6). They join the suite when they gain a connector driver.
