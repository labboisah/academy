# Certificates

## Templates and eligibility

Certificate templates can be global or programme-specific. Each template
defines a passing percentage, optional minimum attendance, whether graded
assignments are required, and whether outstanding financial balances require
clearance. Only mandatory `ProgrammeCourse` mappings are used to evaluate a
programme's required courses.

Before issuing, the eligibility action requires:

- A published course result for each mandatory course at or above the
  template's passing percentage.
- At least one passing submitted attempt for every published exam attached to
  each mandatory course offering. AlignEx's authoritative `passed` result is
  accepted; otherwise the attempt score is compared with the sum of exam
  question marks.
- A passing latest grade for every active or published assignment when graded
  assignments are required.
- Attendance at or above the configured percentage, counting `Present` and
  `Late` records as attended. Attendance is not required when the template
  leaves its minimum unset.
- No positive balance on a non-void, non-cancelled invoice, unless an
  authorized financial waiver with a reason has been recorded.

The template's passing percentage is used for published course results,
submitted exam attempts, and graded assignments. Missing mandatory results,
published exams, or required assignment grades prevent issuance.

## Issuance, verification, and revocation

Issuance requires `certificates.issue`; template management, waivers, and
revocation require `certificates.manage`. Each enrolment can have only one
issued certificate at a time. Revocation frees the enrolment for reissue, and
the new certificate links to the revoked certificate.

## Administration screens

The authenticated Certificates menu separates Templates, Issue, Waiver,
Revoke, and Register. Templates, Waiver, and Revoke require
`certificates.manage`; Issue requires `certificates.issue`; Register requires
`certificates.view`. The existing `/admin/certificates` route remains available
as the register page. This navigation change does not remove a student's
owner-scoped certificate list or download access.

The system generates a unique certificate number and a cryptographically
random verification token. Only the SHA-256 hash of the token is stored. The
token is embedded as a QR code pointing to the throttled public verification
route. The PDF is stored on the private disk; downloads require either
`certificates.view` or ownership of the certificate's enrolment. Public
verification displays the certificate number, learner name, programme, and
issue date only for a valid certificate; it omits student number, email, and
revocation details. Revoked certificates fail verification.

PDF generation uses Dompdf and Endroid QR Code. Configure a publicly reachable
`APP_URL` so external verifiers can open the QR destination.
