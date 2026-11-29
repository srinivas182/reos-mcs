# ADR 0089: Association events with CE, programs and reports

- Status: Accepted (A18.1b)
- Date: 2026-11-29 (Sprint 18; spec in docs/sprints/S18-spec.md)

## Context

Associations run CE events (Legal Update at a conference, a broker responsibility day) and programs (new-agent programs, leadership academies). Association systems register attendees. But the CE only reaches the member when they upload a certificate, and the association can't see who is behind on CE. With members now linked to their records (A18.1a), REOS can join events, programs and CE.

## Decision

1. **Events** (`association_events`, `association_event_registrations`, RLS on the association):
   - online (the join link shows only to registered members) or in person, with an optional capacity;
   - only active members linked to their record register, one seat at a time (the event row is locked).
2. **CE from events:**
   - an event counts for CE only with an approved course number and its hours, given together (decision 3), plus the mandatory course it counts as, if any;
   - when the association saves attendance after the event starts, each attendee gets a `CeCompletion`: source `association_event`, hours, course code, provider "Association (course number)";
   - unticking removes it, and saving twice issues it once;
   - the completion counts in the member's CE wallet and requirements like any other.
3. **Programs** (`association_programs`, `association_program_enrolments`): members join while a program is open and within its places, and the association marks completions. Closing stops new members.
4. **Sponsorships** show the association's sponsor pools and codes from B5.3 (AI help credits and seats for candidates). REOS still sets them up.
5. **Reports:**
   - members and sign-in rate;
   - member CE (A18.1a);
   - events held, registrations, attendance and CE hours earned;
   - programs;
   - sponsorship balances and codes used.
6. **A member's view** (web `/my-association`, phone `association`): upcoming events with the CE note, Register or Can't go, Join online, and programs to join or leave.
7. Every association action is audited on the association.

## Alternatives considered

- **Members upload a certificate after the event.** That's the pain today; attendance is the record.
- **Reusing provider communities (B17.2) for association events.** Different rules: communities are provider-led with verified agents and providers; association events are for its members and issue CE.

## Consequences

- Reporting event CE to TREC stays with the association or school that holds the course approval; the REOS CE report (A11.3) covers REOS-delivered courses.
- Paid association events are not built; events are free to members for now.
