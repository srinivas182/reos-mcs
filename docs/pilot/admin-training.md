# Admin training: the first session (B20.2b)

Each pilot tenant's admins get one 60-minute session in their first week, on a call with their screen shared. It's done when each admin has done every step in their own tenant, not when they've watched someone else do it. This guide is the agenda. The help centre (**Help** in the person menu) has the same steps for later.

## Before the session

- **The tenant is provisioned** (`README.md`) and the admin has accepted their invitation.
- **The admin has two-step sign-in on.** Every admin role needs it. If they don't have it yet, start with **Settings › Security**; it takes about a minute.
- **The trainer has the tenant's page open in the back office:** members, seats, domain status and invitations.
- **The session language is the one the admin chose.** Their language follows them from **Settings**, and Spanish is complete.

## Everyone (10 minutes)

1. **Find your way around:**
   - **the sidebar** lists everything for the role;
   - **the top bar** shows the state, the role and the person menu;
   - **each page** starts with what it's for.
2. **Switch role,** if the admin holds more than one (a broker is usually an agent too): the role chip in the top bar.
3. **Find help:** **Help** in the person menu. Search for "invite" together.
4. **Report a problem:** in the person menu. Say what to report in the pilot: anything that's broken, hard to use or missing. Each report reaches the REOS team with the screen it came from.

## Association admins (Texas REALTORS®), 50 minutes

1. **Members:** read the counts, and find a member by name or NRDS number. **Sync now** pulls from the membership system. While the association's API isn't connected yet, the admin imports the export instead: **Import a CSV** shows what the file would add, update and drop. Nothing changes until **Import this file**.
2. **Member CE:** who is behind or overdue. Send the nudge to members who are behind. Each member gets it at most once a week.
3. **Events:** schedule one event with CE credit, then find it the way a member would.
4. **Programs:** look through them together.
5. **Branding and domain:** check the name and color. If the domain is still waiting, show its status and the two DNS records.
6. **Reports:** go through this month's numbers together.
7. **Invite another admin:** **Invite people**, role association admin.

## School admins (Texas Realty School), 50 minutes

1. **Course catalog:** open a course and check its price and what students see.
2. **State approvals:** each course's approval with TREC, and when it expires.
3. **Instructors:** invite one instructor (**Invite people**). Show where their hours and availability appear.
4. **Students:** find a student and their progress.
5. **CE reporting:** what is due to TREC, and how a roster is sent.
6. **Sales and payouts:** a sale, a refund under the refund policy, and when payouts land.
7. **Settings:** the school's own settings.

## Brokers (each pilot brokerage), 50 minutes

1. **Set up your brokerage,** on the Dashboard. Work through it together:
   1. **Verified with TREC**
   2. **Bring in your agents:** every agent TREC lists under the brokerage's license. Add an email or phone for agents who aren't on REOS yet, then **Invite all**.
   3. **Choose who pays for seats**
   4. **Upload your policy manual:** it teaches the **Virtual broker**.
   5. **Set your advertising policy**
   6. **Add mentors**
2. **Approvals:** approve or send back one post. Explain that agents' posts, pages and escalated questions all come here.
3. **Agents and deals:** who needs help, and which deals are at risk.
4. **CE compliance:** agents whose CE is due.
5. **Team and routing:** how new leads reach agents.
6. **Brokerage settings:** two-step for every admin, and the roles people hold.

## After the session

- **Reports:** ask the admin to send one report in their first week, even a small one. A first report shows they know how.
- **Record the session** in the launch log (`docs/operations/launch.md` §6): the date, who attended, and anything they couldn't finish.
- **Follow up:** anything the admin couldn't do becomes a problem report triaged on the beta fix list (`/admin/beta`), like any other.
