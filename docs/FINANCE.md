# Finance Workflows

## Invoice generation

Tuition invoices are generated from an approved student programme enrolment
and a fee structure matching the same programme and academic session.
Application invoices are generated for a candidate's application and use its
snapshotted programme-family application fee.

All amount fields use `DECIMAL(15,2)`. The authoritative calculation is:

- subtotal = sum(invoice item quantity x unit amount)
- chargeable amount = max(subtotal - invoice discounts, 0)
- gateway charge = chargeable amount x configured gateway percentage (default 2%)
- gateway VAT = gateway charge x configured gateway VAT percentage (default 7.5%)
- transaction charges = gateway charge + gateway VAT
- academy profit base = chargeable amount x configured profit percentage (default 20%)
- academy VAT = academy profit base x configured academy VAT percentage (default 7.5%)
- payable total = chargeable amount + transaction charges + academy VAT
- paid = payment allocations for tuition invoices; verified successful application payments for application invoices
- balance = max(payable total - paid, 0)

Each calculated amount is rounded to two decimal places. Rates are stored with
the invoice so later configuration changes do not rewrite existing invoices.

## Payments

Payment providers implement a common verification contract. Supported
provider adapters are Paystack and Flutterwave. Sandbox credentials belong in
environment variables.

Finance administrators and officers can review the academy-wide payment
register, including pending and failed provider transactions. Authorized
finance staff can record an offline payment as a separate successful payment
with its receipt reference, method, received date, notes, and recording actor
audited. Tuition and service payments are allocated to the selected invoice;
application payments remain associated with the application and are included
in its payment-derived balance. A manual payment cannot exceed the recalculated
invoice balance or reuse another manual receipt reference.

Finance staff can also review the academy-wide invoice register and create a
service invoice for an active student enrolment. Service invoices use one
descriptive line item and snapshot the currently configured gateway charge,
gateway VAT, academy profit percentage, and academy VAT before applying the
standard invoice calculation. Invoice paid, partial, and pending statuses are
derived from verified payments and allocations. Only unpaid non-application
invoices without allocations or pending, superseded, or successful payments
can be voided; voiding records the actor, time, and reason and sets the balance
to zero. Voided invoices cannot be paid.

Candidates can view invoices belonging to their own account or the currently
selected managed child. Application, tuition, and service invoices appear in the same
invoice history, with status, downloadable PDF, and charge breakdown.
Invoices show gateway fees together as transaction charges and show the
academy-tax amount under the concise label `VAT (7.5%)`; the underlying
calculation and payable total are unchanged.
Starting application-invoice checkout recalculates the invoice balance,
creates or reuses a pending payment, and redirects to the configured provider.
Repeated checkout requests reuse an existing checkout URL for the same balance.

Callbacks require a configured provider secret and a valid signature/secret,
then verify the transaction with the provider API. A payment is recorded as
successful only when the verified reference, amount, and currency match the
initiated payment. Provider API errors are surfaced so the callback can be
retried; a provider-confirmed failed payment is marked failed and can be
restarted. The authenticated provider-return page also performs server-side
verification so a failed return releases the invoice for a new checkout.
Replayed successful callbacks do not create duplicate payments.

Successful tuition payments are allocated automatically up to the remaining
invoice balance. If a previously superseded checkout later succeeds, the
verified payment is still recorded and only the remaining balance is allocated;
any excess remains unallocated for finance reconciliation. Students can view
receipts for their own successful payments.

## Application fees and module tuition

Programme-family application fees are configured separately from tuition. A
candidate's application snapshots the fee and currency when the draft is created;
Flutterwave verification is required before the application form is unlocked.
The application fee invoice is created before payment, and the hosted checkout
amount must match that invoice's payable total. Application payments are
associated with the application and are not allocated to tuition invoices.

Course-module tuition is configured as `DECIMAL(15,2)`. The candidate's
all-modules or custom selection determines the tuition total, calculated with
decimal arithmetic and snapshotted per module at application submission.
Pricing changes do not rewrite existing application snapshots.

## Allocations and refunds

Tuition payment allocations belong to payments and invoices and cannot exceed
invoice balances or remaining payment amounts. Application invoices instead
derive paid status from their verified successful payments.

Refund approval requires `finance.refunds.approve`. Refunds cannot exceed the
original payment amount.
