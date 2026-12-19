# Communication

## Announcements and audiences

Users with `communication.announcements.manage` can publish announcements to
all active accounts, active students, active instructors, a selected role,
users with an enrolment in a selected programme, or one selected active user.
For each announcement, the administrator chooses one external channel (email
or SMS); the in-app notification remains enabled for the full audience.
Announcement titles and message bodies are stored once; recipient delivery
rows contain channel, status, timestamps, and a bounded error identifier, not
copied message content.

The composer supports bold, italic, headings, bullet and numbered lists, and
links. HTML is sanitized server-side to an explicit element and URL-scheme
allow-list before it is stored or rendered. SMS receives a plain-text version
of the message. Administrators can save, update, load, and delete shared
templates; templates contain the title and message, not attachments.

Administrators may attach up to five PDF, text, or image files, each up to
10 MB. Files are stored on the private disk, attached to email deliveries, and
available from the in-app inbox only to announcement recipients and
communication managers. SMS does not carry attachments. The allowed editor
markup is provided by Tiptap; server-side sanitization uses HTMLPurifier.

Publishing creates a delivered in-app notification and a pending email or SMS
delivery for each matching user. These records and the announcement are
created atomically. Email and SMS jobs dispatch after commit so external
communication cannot interrupt source admission, payment, or result workflows.
Recipients can mark only their own in-app notifications as read.
The authenticated navigation bell counts only delivered in-app notifications
that are unread for the signed-in user; email and SMS deliveries are excluded.
Marking an inbox item as read refreshes the bell count.

## Email retries and SMS

Email delivery is queued and retried with bounded backoff. The final failed
delivery stores the exception class rather than provider exception text.
Authorized communication managers can retry failed email deliveries; retry
clears the previous error and attempt count.

Verification-email resends return custom feedback for mail transport failures.
The resend form also detects offline, interrupted, and timed-out browser
requests; after an uncertain timeout, candidates are advised to check their
inbox before resending.

SMS delivery uses the BulkSMS Nigeria API through the `SmsProvider` contract.
Set `BULKSMS_NIGERIA_API_TOKEN` and `BULKSMS_NIGERIA_SENDER_ID` in the
environment; the API base URL and gateway have documented defaults in
`.env.example`. `BULKSMS_NIGERIA_DRY_RUN=true` returns a simulated result
without making an HTTP request.

`SendSms` sends one message synchronously and returns the provider acceptance
status and message ID; acceptance is not a delivery receipt. Announcement
SMS resolves a number from the user's profile first, then `users.phone`, and
then the applicant profile. Numbers are normalized and duplicate numbers
receive one provider send while each user's delivery is tracked. Missing or
invalid numbers are recorded as skipped and shown in the admin report; if none
are reachable, the in-app announcement still publishes without claiming an
SMS was sent.

Announcement SMS jobs are encrypted and make one attempt because a timeout
can happen after the provider has accepted a billable request. The admin
report distinguishes accepted, simulated, failed, and skipped SMS; failures
must be reconciled with provider status before a manual resend. Bulk SMS
utilities also normalize and deduplicate recipients, then dispatch encrypted
jobs on the `sms` queue after the surrounding database transaction commits.
Connection failures surface as a safe, actionable `SmsProviderException`
without exposing provider response text or credentials.

Run a Laravel queue worker for asynchronous email and SMS delivery in deployed
environments, for example `php artisan queue:work --queue=sms,default`. A
synchronous queue driver sends jobs inline and is intended only for local
development or tests. Announcement delivery reports reflect provider
acceptance, not downstream delivery receipts; automated receipt polling is
not implemented.
