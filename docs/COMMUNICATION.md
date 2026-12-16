# Communication

## Announcements and audiences

Users with `communication.announcements.manage` can publish announcements to
all active accounts, active students, active instructors, a selected role, or
users with an enrolment in a selected programme. Announcement titles and
message bodies are stored once; recipient delivery rows contain channel,
status, timestamps, and a bounded error identifier, not copied message
content.

Publishing creates a delivered in-app notification and a pending email
delivery for each matching user. These records and the announcement are
created atomically. Email jobs dispatch after commit so communication failure
cannot roll back the source admission, payment, or result workflow. Recipients
can mark only their own in-app notifications as read.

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
status and message ID; acceptance is not a delivery receipt. `SendBulkSms`
normalizes and deduplicates recipients, then dispatches one encrypted job per
recipient on the `sms` queue after the surrounding database transaction
commits. SMS jobs make one attempt because a timeout can happen after the
provider has accepted a billable request; reconcile failures before manually
resending to avoid accidental duplicates. Connection failures surface as a
safe, actionable `SmsProviderException` without exposing provider response
text or credentials.

Run a Laravel queue worker for asynchronous email and SMS delivery in deployed
environments, for example `php artisan queue:work --queue=sms,default`. A
synchronous queue driver sends jobs inline and is intended only for local
development or tests. SMS is exposed as a reusable integration; announcement
SMS UI and delivery-report polling are not part of this implementation.
