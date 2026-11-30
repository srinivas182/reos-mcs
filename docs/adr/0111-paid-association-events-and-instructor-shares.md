# ADR 0111: Paid association events with member and public prices, and a share per instructor

- Status: Accepted (C21.7)
- Date: 2026-11-30 (Sprint 21; spec in docs/sprints/S21-spec.md)

## Context

**Association events** (A18.1b) are free, and only active members linked to their record can register. Associations sell tickets elsewhere today (Eventbrite, Square, their membership system's registration module) and type the data back in by hand. They need:
- a member price and a public price;
- payment;
- CE on attendance, as for free events.

**Schools** (A18.2) set one share of paid sessions for every instructor. Schools agree different terms with different instructors.

## Decision

1. **Prices on the event:** `member_price_cents` (null: free for members) and `public_price_cents` (null: members only).
   - A member never pays more than the public price, so a member price above it is refused.
   - Registering returns the person's price.
2. **Sold through REOS billing** (`App\Associations\AssociationEventSales`):
   - **Products:** one product per price, sold by the association. Its payouts get each sale less REOS's platform fee (B5.2b).
   - **Members only at the member price:** the member-price product is refused at checkout for anyone who isn't an active member. A copied link doesn't get the member price.
   - **Holding a seat:** a paid registration is `held` while the person pays, and counts against capacity, so two people can't pay for the last seat. It's `going` once the order is paid, through `Checkout::fulfil`.
   - **Refunds:** cancelling a paid seat more than 24 hours before the start refunds it in full. Inside 24 hours it's refused. The association cancelling the event refunds everyone who paid.
   - **CE:** comes on attendance, unchanged.
3. **Non-members register** for an event with a public price, from the event's own page, `/association-events/{event}`.
   - The association copies the link from its events list.
   - Signed out, the page shows the event and its prices, and signing in returns to it.
   - Signed in, it shows the person's price and **Register**, which goes to checkout for a paid seat.
   - A members-only event's page is a 404 for anyone who isn't a member.
4. **Event seats need no booking:** products for event seats (community expert sessions, B17.2, and association events) are sold as sessions without a booking. `Product::isEventSeat()` lets checkout start them. Before this, checkout refused any session without a booking, so a community's paid session couldn't actually be bought.
5. **A share per instructor:**
   - **Where it's kept:** `school_settings.instructor_shares` holds each instructor's own share, from 50% to 100%, the same bounds as the default. Saving the school's settings keeps it.
   - **Setting it:** the school admin sets it, or puts the instructor back on the default, on Settings (`PUT /api/v1/school/instructors/{instructor}/share`). It's audited with before and after.
   - **Effect:** the instructor's session products pay the new share from the next sale. Their earnings, on the web and the phone, say what their share is at each school and whether it was agreed with them.

## Consequences

- **One system for associations' events:** member and public prices, payment, payouts and CE.
- **Refunds follow one rule (24 hours)** for now. Associations may want their own policy, which would use the refund policies of B5.2.
- **A share change doesn't touch past sales;** their payout lines stay as they were written.
- **Course products' splits** (set by REOS on screen 67) are unchanged. The per-instructor share covers paid sessions, where schools asked for it.

## Alternatives considered

- **Member pricing as a sponsor discount** (B5.1b). Rejected: sponsor discounts follow role memberships, while association membership is a linked record (A18.1a). The receipt would also call the member price a sponsorship.
- **A new product kind for event seats.** Rejected for now: gateways route by kind, so each gateway's settings would need it before any event could be sold.
- **Per-instructor splits on each product.** Rejected: a school thinks of the share per instructor, not per product, and sessions are made from the instructor's hours.
