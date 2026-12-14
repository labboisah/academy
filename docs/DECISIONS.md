# Architecture and Product Decisions

| Decision | Rationale |
|---|---|
| One academy, one application and database | Matches v1 scope and avoids premature multi-tenancy. |
| The supplied KernelBridge mark is the official academy logo; its navy (`#011F5B`) and red (`#D00000`) are used across shared layouts and certificates | Keeps public pages and issued certificates aligned with the academy identity without adding a dependency or changing learning workflows. |
| The sign-in page uses a minimal guest layout with the official logo inside the form card | Keeps authentication focused and visually separate from the public site's navigation and footer. |
| Navbar links use decorative inline SVG icons alongside visible text labels | Improves menu scanning while preserving accessible names and avoiding an icon dependency. |
| Public navigation includes a visible Home link with a decorative house icon | Makes the route home discoverable without relying only on the linked academy logo. |
| Native text inputs, selects and textareas share a compact branded baseline; checkbox and button controls retain their specific sizing | Keeps form fields consistent across public and authenticated pages while preserving the distinct behavior of non-text controls. |
| Composite database indexes use explicit names within MySQL's 64-character identifier limit | Prevents generated migration identifiers from exceeding MySQL's limit while retaining the intended indexed columns. |
| Create replacement indexes before dropping indexes that support MySQL foreign keys | Preserves InnoDB's required foreign-key index during schema transitions and rollback. |
| Modular monolith | Keeps domain boundaries clear with a single deployment. |
| Programme -> Courses -> Lessons | Required academic hierarchy. |
| One programme enrolment plus course-offering bridge | Prevents duplicate student accounts and supports hybrid delivery. |
| Decimal money storage | Prevents floating-point financial errors. |
| Livewire 4 and Flux UI | Approved UI stack, subject to verified package versions. |
| Africa/Lagos and NGN defaults | Appropriate safe defaults for Nigeria. |
| Reference records use status/archival | Prevents destructive removal of academic history. |
| Grading bands preserve scale snapshots | Result processing in later stages must store the applied grade and scale data. |
| AlignEx owns CBT delivery and scoring; Academy accepts results only through a signed, package-scoped callback | Browser returns are navigation-only; immutable package hashes, one-use launch tokens, replay protection and a durable AlignEx outbox protect the cross-platform lifecycle. |
| Certificate templates use a configurable percentage threshold against published course results, submitted exam attempts, and required assignment grades | Keeps eligibility explainable and adjustable per academy/programme without weakening the mandatory-course completion gate. |
| Public certificate verification stores only a hash of the QR token and displays limited learner details | Supports independent verification while protecting student identifiers and private PDF files. |
| SMS delivery remains an interface until an SMS provider is selected | Avoids coupling the academy to an unapproved vendor or storing unused credentials. |
| Enrolment CSV exports are identity-only and role-scoped | Supports operational reporting while excluding finance and unrelated student records. |
| Candidates must sign in to apply, view application status, or download acknowledgements; new drafts are owned by the account and legacy applicant profiles can only be claimed with a verified matching email | Prevents profile takeover and reference enumeration while allowing an existing candidate to submit applications for additional programmes. |
| Application fees are configured per programme family and snapshotted when an application starts; module tuition is configured per course module and snapshotted on submission | Preserves the amount agreed at checkout and keeps later pricing changes from altering submitted applications. |
| Application forms unlock only after server-side Flutterwave verification matches the payment reference, amount, and currency | Prevents browser-return parameters or mismatched provider transactions from granting access to application data. |
| Flutterwave V4 uses OAuth client credentials, direct-charge orchestration, browser-encrypted card fields, HMAC-SHA256/base64 webhook signatures, and server-side charge verification | Replaces hosted V3 checkout behavior while keeping application access gated by exact reference, decimal amount, and currency verification. |
| Acknowledgement slips are generated only for submitted applications and are accessible only to the owning account | Provides candidates with evidence of submission without exposing private application data. |
| Seeded programme families start inactive with a zero application-fee placeholder until an administrator configures their fees and programme assignments | Avoids inventing academy pricing or family mappings and keeps unpriced families unavailable to applicants. |
| The initial Super Admin is bootstrapped from environment-provided credentials; seeders never contain a default password and do not reset an existing password | Keeps admin credentials out of source control and makes repeated seeding safe. |
| Newly created academic sessions default to active and expose an explicit status control; existing current draft sessions are repaired to active | Prevents an application-initiation session from being hidden by an implicit draft default. |
| Guardians use managed child applicant profiles under their authenticated account instead of child login accounts | Keeps the guardian in control of payment and consent while allowing separate child applications, application histories and managed student records. |
| Payment callbacks must match the initiated reference, exact decimal amount, and currency before allocation | Prevents mismatched provider transactions from changing invoice balances; stale successful checkouts remain visible for reconciliation. |
| Application and tuition invoices snapshot the configured 2% gateway charge, 7.5% gateway VAT on that charge, and 7.5% academy VAT on a 20% profit base; payable totals use decimal arithmetic | Makes candidate invoices auditable, keeps historic rates stable, and avoids adding the academy profit base itself to the amount due. |
| Academic administration uses separate programme, course, module, batch, programme-course mapping, course offering, schedule, and assessment pages; create/edit forms open on request and referenced records cannot be deleted | Keeps administration focused while protecting application, enrolment, and academic history from broken relationships. |
| The shared authenticated layout loads Flux assets; programme-family management and academic catalogue links are grouped under Academic Structure and remain gated by their respective permissions | Keeps Flux modal and control behavior available across Livewire screens while making academic navigation distinct from general configuration without broadening access. |
| Academic catalogue tables use padded cards, subpixel text smoothing, and higher-contrast, larger cell text | Improves table readability and keeps content away from card edges on desktop and mobile layouts. |
| Password reset requests return a generic result and are rate-limited by email/IP and IP | Prevents account enumeration and reduces reset-email abuse without blocking all users behind an address-only key. |
| `/up` uses Laravel's built-in health route and checks configured critical dependencies | Avoids shadowing framework boot health and gives monitors a non-diagnostic readiness signal for database, cache, queue, and primary storage. |
| Production security headers are conservative and CSP remains a deployment gate | Apply broadly safe headers without breaking Livewire/Vite; enable a tested CSP only after its asset/nonce policy is verified. |
| Backup RPO, RTO, and retention values are proposals pending academy approval | Prevents planning assumptions from being mistaken for configured or verified recovery commitments. |
| Keep the product single-academy and defer tenant implementation until pilot evidence and isolation requirements are approved | The current schema, permissions, storage, integrations, and operations are not tenant-scoped; speculative tenant changes would destabilize the v1 product without validated requirements. |
