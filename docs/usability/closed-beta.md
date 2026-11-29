# Closed beta (Sprint 19.4)

**Goal:** 40 pilot users, across every role, use REOS on production for two weeks with real integrations.
**Done when:** no blocker is open and the top 10 ease-of-use issues are fixed. Both numbers are on top of the beta fix list (`/admin/beta`).
**Owner:** Nelle (people and sessions). **Triage:** the engineering lead and on-call, each morning. **Runs in:** the AWS phase, on production.

## 1. Who takes part

The same mix as [usability check 1](check-1.md#2-who-takes-part): candidates and agents (at least four in Spanish), brokers, mentors, instructors, school and association administrators, and service providers. That's 40 people. Each person uses their own account in a pilot tenant, never a shared demo login.

## 2. Inviting them

1. **Pilot tenants:** Lone Star Realty, Texas Realty School and the pilot association, set up on production with their plans and features (Admin › Tenants).
2. **Tenant admins first:** once each admin has signed up, REOS gives them their tenant's admin role (Admin › People › the person › Roles). They set up two-step sign-in on their first sign-in.
3. **Then everyone else:** each tenant admin invites their people from **People** in their sidebar, choosing each person's role and language. The invitation is sent in that language.
4. **Phones:** pilot users install the TestFlight or Play internal-testing build (Sprint 20.1). Until then, the web works on any phone.
5. **Demo accounts:** for showing REOS to someone outside the pilot, use the journey personas on staging (`*@demo.reos.test`). Never on production.

## 3. During the two weeks

- **Reporting:** pilot users report anything from **Report a problem**: the person menu on the web, or Me on the phone. The report includes where they were, their role and organization, the app version, device, language and text size.
- **Every morning (15 minutes):**
  1. Open the fix list, and pick yesterday's date.
  2. Triage each new report: severity, status, ease of use, a duplicate if it repeats another, an owner, and the issue link.
  3. Blockers get fixed that day. A blocker means someone can't finish a job REOS is for.
- **Every Friday:** look at the top 10 ease-of-use issues and the open blockers. Write a short note to the pilot tenants: what was fixed this week, and what's next.
- **Weekly sessions:** Nelle runs short sessions with 3–5 pilot users each week, using the [usability check tasks](check-1.md#5-tasks-by-role). Findings go on the fix list as reports.

## 4. Ending

- **The beta ends** when the fix list shows no open blockers and 10 of 10 ease-of-use issues fixed, and the two weeks are over.
- **Pilot users keep their accounts,** and become the first customers at go-live (Sprint 20.3).
- **A final note** goes to the pilot tenants with what changed because of them.
