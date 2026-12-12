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

The `SmsProvider` interface is an extension point only. No SMS vendor,
credentials, delivery implementation, or SMS UI is configured until a provider
is selected.

Run a Laravel queue worker for asynchronous email delivery in deployed
environments. A synchronous queue driver sends email inline and is intended
only for local development or tests.
