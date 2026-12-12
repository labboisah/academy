# Assessments and Results

## AlignEx CBT policy

AlignEx at `C:\laragon\www\alignex` is the authoritative CBT platform for
candidate login, paper delivery, server timing, answer persistence,
anti-cheating events, submission and result scoring.

The Academy Platform owns course/assessment configuration, student enrolment,
result publication workflow and certificate eligibility review. It does not
duplicate answer keys or score AlignEx CBT attempts locally.

Handshake contract:

1. Academy sends active student/candidate records to AlignEx.
2. Academy sends an exam definition and enrolled candidate links to AlignEx.
3. AlignEx creates or updates the exam and assigns the candidates.
4. Students launch the exam through the AlignEx candidate application.
5. AlignEx finalizes and scores the attempt on its server.
6. AlignEx sends a replay-safe, HMAC-signed result callback to
   `/webhooks/alignex/results`.
7. Academy stores the received score/result as draft course-result data.
8. Academy instructors submit and authorized officers approve/publish under
   the existing result separation-of-duties workflow.

All candidate IDs, exam IDs and attempt IDs are external identifiers stored
without replacing Academy student/enrolment/course-result primary keys.

## Candidate package workflow

1. Academy prepares questions and setup for the exam.
2. Academy selects or verifies the active student candidate.
3. Academy creates an immutable candidate package containing candidate identity,
   exam schedule/duration, fixed questions and options, and the Academy return/result URLs.
   The signed package includes a SHA-256 content hash.
4. Academy sends the package to AlignEx over a signed HMAC request. AlignEx
   rejects reuse of a package ID with different content and preserves question
   and option external IDs.
5. AlignEx imports or updates the candidate, exam, paper and attempt, then
   acknowledges the exact package with an exam ID, candidate ID, attempt ID and
   content hash.
6. The candidate clicks **Attempt exam** in the Academy portal.
7. Academy confirms the package with AlignEx and redirects the browser using a
   five-minute, single-use launch token. AlignEx stores only its token hash and
   requires the token for package candidates.
8. AlignEx confirms the exam start window and displays the candidate package.
   Unconfirmed packages cannot start, and the package's attempt limit is
   enforced server-side.
9. AlignEx saves answers and server timing, marks the exam, and stores the result.
10. AlignEx posts a signed result callback to Academy and creates a signed
    browser return URL back to the Academy assessment result page. A durable
    AlignEx outbox retries failed result callbacks.
11. Academy resolves the callback to the candidate package and applies it once.
    The browser return only navigates; it cannot write result data. Academy
    stores the result as draft course-result data; publication still follows
    the submitted/approved/published workflow.

Result callbacks have a unique event ID and immutable payload hash. Replays of
the same event are acknowledged without rewriting a result; changed content
under the same ID is rejected. The Academy return page remains pending until
the signed server callback is stored.

## Assessment configuration

Course assessment components store component name, type, weight, maximum
score and sort order. Component weights must total exactly 100%.

## Exams

Exams define duration, permitted window, attempt limit and randomized
selection/order preference. Objective answers are graded automatically.
Subjective answers remain manually gradable.

Student-facing responses exclude correct answers and options marked correct
while an attempt is open or before publication.

An active attempt is resumed rather than duplicated. Duplicate submissions
return the existing submitted attempt. Expired attempts close as `timeout`.

## Results

Course results store raw and maximum scores, grade and grade snapshot.
The result workflow is `draft -> submitted -> approved -> published`.

Instructors may submit; separate approver/publisher permissions are required
for later transitions. Corrections require an authorized reason and remain in
append-only result correction history.
