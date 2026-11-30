# ADR 0107: Spanish advertising checks, and each brokerage's own time zone

- Status: Accepted (A21.3)
- Date: 2026-11-30 (Sprint 21; spec in docs/sprints/S21-spec.md)

## Context

Two items carried forward from Sprint 15.

1. **Spanish advertising.** The compliance engine (B13.1, ADR 0057) checks every ad before it's published. Its phrase lists had a handful of Spanish entries, but a Spanish post could still steer ("vecindario seguro", "ideal para parejas"), promise ("venta garantizada"), or call a sales agent "su bróker", and pass. Team names in Spanish order ("Grupo Inmobiliario Miller") weren't recognized at all.
2. **Time zones.** Quiet hours, digests and each agent's morning brief already use the person's own zone. Brokerages didn't:
   - working hours for the approvals queue and its fallback were "8 AM to 6 PM Central" for everyone;
   - lead routing's off hours were Central;
   - the broker's morning brief went out at 7:30 Central.

   El Paso and Hudspeth County are on Mountain time, so a broker there got the brief at 6:30, and their queue counted hours that weren't working hours for them.

## Decision

1. **Spanish in every list, applied to every post.** Each list gains its Spanish entries:
   - fair housing, with Spanish fixes that read in a sentence ("con distribución amplia", "vecindario tranquilo");
   - claims;
   - unclear wording, sent for a second opinion;
   - exceptions (room and street names);
   - team-name words;
   - what a candidate can't advertise.

   A post is checked against both languages at once rather than detected first, so a post that mixes them is covered. Team names in Spanish order are found, and "soy su bróker", "como su corredor" and "el dueño" by a sales agent are caught. The AI second opinion answers in the sentence's language.
2. **A brokerage time zone,** `organisations.timezone`. It's one of seven US zones (Eastern, Central, Mountain, Arizona, Pacific, Alaska, Hawaii), and empty means Central, as before. The designated broker sets it in Approvals' settings, and the change is audited. A team follows its brokerage.
   - **Working hours** (8 AM to 6 PM on weekdays) are counted in it, so the queue's waiting hours and the fallback are local. The hint names the zone.
   - **Lead routing's off hours** are read in it.
   - **The broker's morning brief** goes at 7:30 on the brokerage's own weekdays. The job runs every five minutes and sends once per broker per local day.

## Consequences

- **Nothing changes for brokerages on Central** that don't pick a zone.
- **Spanish phrase lists are data, reviewed like the English ones.** They are a floor, not a ceiling: the second opinion still runs on unclear wording.
- **Scheduled platform jobs stay on Central** (payouts, regulator imports, CE confirmations). They don't message people at a time of day.

## Alternatives considered

- **Detecting the language first, then checking with one list.** Rejected: mixed posts are common, and checking both lists costs nothing.
- **A time zone per person for working hours.** Rejected: working hours are the office's. People keep their own zone for quiet hours and their own brief.
- **Inferring the zone from the brokerage's address.** Deferred: the address isn't always on file. A one-time choice is clear and auditable.
