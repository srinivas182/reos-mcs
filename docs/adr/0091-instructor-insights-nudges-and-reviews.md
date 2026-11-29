# ADR 0091: Instructor insights, nudges and session reviews

- Status: Accepted (A18.3)
- Date: 2026-11-29 (Sprint 18; spec in docs/sprints/S18-spec.md)

## Context

The instructor dashboard (ADR 0026, screen 42) showed the school's three most-missed topics, but only from quick practice quizzes. It covered every candidate at the school, not the instructor's own students, and nothing followed from it. Instructors couldn't see who had stalled. Students rated sessions (A10.2), but the instructor never saw the comments and couldn't answer. Canvas-style item analysis works per quiz, not per exam topic, and has no nudge.

## Decision

1. **An instructor's students** are everyone with progress (`course_progress`) in a course they teach (`course_instructors`), in any school. `App\Teaching\InstructorInsights::students` gives, for each student:
   - their progress per course;
   - when they were last active (the latest of lesson heartbeats, submitted tests and course progress);
   - their practice average over 30 days, from scored test answers;
   - **at risk** when an unfinished course has had no activity for 7 days, or practice is under 70% (TREC's pass mark). Both reasons are shown, and at-risk students come first.
2. **Insights** look at the same students' answers over 30 days:
   - practice and exam tests (pretest items left out) and quizzes;
   - topics are the state exam outline (`QuizTopic`), ranked by miss rate, with how many students missed each;
   - the top five missed questions;
   - the lesson to review: the lesson behind the topic's most-missed question when it's in the instructor's courses (via the question's review item), else the instructor picks one.
3. **Nudges:** the instructor sends a note and a lesson to every student who missed the topic in the window.
   - Notification `InstructorNudge`: in-app, push to `/learn/{id}` and mail;
   - once per topic per instructor a week (cache key);
   - only lessons students can open (library, or approved) in the instructor's courses;
   - audited (`teaching.nudged`) on the course's school.
4. **Session reviews:** ratings that count (`SessionBookings::published`: at least 24 hours old, not pending or hidden by the brokerage's review) for the instructor or mentor.
   - The instructor or mentor replies (`session_bookings.reply`, `replied_at`), and can edit the reply;
   - the student is told once (`ReviewReplied`);
   - audited;
   - the dashboard's rating comes from these reviews.
5. **Where it shows:**
   - web: Students, Insights and Reviews for instructors (these replace the planned nav items); Reviews for mentors;
   - phone: Insights on Today for instructors (topics, a nudge sheet, students at risk), and Reviews from Me for instructors and mentors;
   - earnings were already on the phone (B5.2b).

## Alternatives considered

- **Per-quiz item analysis (Canvas).** It hides the pattern across quizzes. Exam topics are what the licence exam scores.
- **Showing every rating at once.** That breaks the A13.1b rules (the 24-hour delay and the brokerage's review of low ratings), so replies follow the same published set.
- **Free-form broadcast messages to all students.** The nudge goes only to those who missed the topic, so it stays relevant and doesn't turn into marketing.

## Consequences

- An instructor who teaches in two schools sees students from both; each nudge is audited on the school of the chosen lesson, or of their first course.
- Insights depend on students practising; with no answers, the page says so.
