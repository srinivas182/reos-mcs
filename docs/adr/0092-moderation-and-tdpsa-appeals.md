# ADR 0092: Moderation of ratings, and TDPSA appeals and deadlines

- Status: Accepted (B18.1a)
- Date: 2026-11-29 (Sprint 18; spec in docs/sprints/S18-spec.md)

## Context

Two items were carried in from Sprint 16:

- **Provider reviews (B16.3)** had no way to be reported. REOS's team handled complaints through Messages.
- **Agent feedback (A13.3b)** could be reported by the rated agent, and a report took the rating out of the average at once, with no review. Anyone could quietly bury a fair rating.

Privacy requests (A4.3b) already had TDPSA's 45-day clock and one extension. Three things were missing:

- **Appeals.** The Texas Data Privacy and Security Act requires an appeal process for a refusal. The controller answers in writing within 60 days, and when an appeal is denied, gives the consumer the online mechanism to complain to the Attorney General (Tex. Bus. & Com. Code §541.053).
- **Opt-out.** The law gives a right to opt out of targeted advertising, sale and significant profiling (§541.051(b)(5)), and REOS had no request kind for it.
- **Deadline warnings.** Nothing warned the team before a deadline passed.

## Decision

1. **One moderation queue** (`App\Moderation\Moderation`, back office **Moderation**, super admins with two-step):
   - it holds reported provider reviews and reported agent feedback, oldest first;
   - **Keep:** the rating counts again and can't be reported a second time;
   - **Remove:** needs a note. The rating is hidden from everyone but its author and left out of averages;
   - the person who reported is told (`ReportDecided`);
   - every decision is audited (`moderation.decided`).
2. **Providers report reviews** (`App\ProviderNetwork\ProviderReviews`, web and phone **Reviews**). A reported review stays up until REOS decides, so a provider can't hide criticism alone. The report can be taken back until then.
3. **Agent feedback:** a pending report still leaves the average, as today. A kept report returns to it (`AgentFeedbacks::counting`).
4. **Appeals** (`privacy_requests.appeal_*`):
   - the person appeals a decline once, within 60 days of it, from Settings › Profile › Your data;
   - REOS answers within 60 days with **Uphold** (written reasons, plus the Attorney General's TDPSA page as the mail's action) or **Reverse**;
   - Reverse reopens the request, due by the appeal's deadline;
   - every decline email now says how to appeal (§541.052(c));
   - all of it is audited.
5. **Opt-out requests** (`opt_out`) can be made from Your data. REOS doesn't sell personal data or use it for targeted ads, and confirms that in writing through the normal request flow.
6. **Deadlines:**
   - `reos:privacy:deadlines` runs daily and tells super admins how many requests and appeals are due within 7 days, and how many are late;
   - an extension is refused once the first 45 days have passed, because the notice must arrive within them (§541.052(b));
   - the compliance list sorts by the nearer deadline, the appeal's or the request's.

## Alternatives considered

- **Hiding a provider review as soon as it's reported** (like agent feedback). It would let providers bury fair criticism; agents rely on reviews when choosing.
- **A separate appeals table.** An appeal belongs to one request and happens once, so columns on the request keep one record per request, which is what the data map and the audit expect.

## Consequences

- REOS's team now owns review moderation in the product, with a trail. Messages reports (B6.1b) stay on Compliance.
- If REOS ever sells data or runs targeted ads, opt-out must become an automatic switch, not a written confirmation.
