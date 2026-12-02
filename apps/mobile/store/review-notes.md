# App Review notes (A20.1)

Paste the section for each store into App Store Connect (App Review Information) and the Play Console (App content › App access). Passwords are in Secrets Manager under `reos/production/review-accounts`; refresh the accounts with `php artisan reos:review:accounts --keep-password` before each submission.

## Sign-in

RealPod is for people in Texas real estate. Accounts come from a school, brokerage or association, so the app needs sign-in. Use these review accounts (same password for all). Each shows the app as one role:

| Role | Email | What to look at |
| --- | --- | --- |
| Candidate | review.candidate@realpod.app | Today, Learn, Practice (a timed simulation), License journey |
| Agent | review.agent@realpod.app | Today, Contacts, Deals, Messages, CE wallet |
| Broker | review.broker@realpod.app | Today, approvals, announcements; switch to Agent from Me |
| Mentor | review.mentor@realpod.app | Mentoring, sessions |
| Instructor | review.instructor@realpod.app | Teaching, insights, sessions |
| Service provider | review.provider@realpod.app | Profile, agents in your area |

The review accounts are sandboxed. They see and reach only each other, so nothing you do reaches a real person.

## Things to know

- **Account deletion:** Me › Privacy and my data › Delete account.
- **No in-app purchases.** Courses, bookings and memberships are bought from the person's school, brokerage or association; the app shows what they have.
- **Permissions are asked only when used:**
  - camera and microphone, in a video session or when recording a practice video;
  - microphone and speech recognition, when holding the mic to add a to-do;
  - contacts, when tapping Add phone contacts or saying a name;
  - Face ID, when turning it on in Privacy and my data.
- **Language:** the app follows the phone's language (English or Spanish), and it can be changed in Me › Language and accessibility.
