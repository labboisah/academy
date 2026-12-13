# Finance Workflows

## Invoice generation

Invoices are generated from an approved student programme enrolment and a
fee structure matching the same programme and academic session.

All amount fields use `DECIMAL(15,2)`. The authoritative calculation is:

- subtotal = sum(invoice item quantity x unit amount)
- total = subtotal - approved discounts
- paid = sum(payment allocations)
- balance = max(total - paid, 0)

## Payments

Payment providers implement a common verification contract. Supported
provider adapters are Paystack and Flutterwave. Sandbox credentials belong in
environment variables.

Students can view only invoices belonging to their programme enrolments.
Starting checkout recalculates the invoice balance, creates or reuses a
pending payment, and redirects to the configured provider. Repeated checkout
requests reuse an existing checkout URL for the same balance.

Callbacks require a configured provider secret and a valid signature/secret,
then verify the transaction with the provider API. A payment is recorded as
successful only when the verified reference, amount, and currency match the
initiated payment. Provider API errors are surfaced so the callback can be
retried; a provider-confirmed failed payment is marked failed and can be
restarted. The authenticated provider-return page also performs server-side
verification so a failed return releases the invoice for a new checkout.
Replayed successful callbacks do not create duplicate payments.

Successful invoice payments are allocated automatically up to the remaining
invoice balance. If a previously superseded checkout later succeeds, the
verified payment is still recorded and only the remaining balance is allocated;
any excess remains unallocated for finance reconciliation. Students can view
receipts for their own successful payments.

## Application fees and module tuition

Programme-family application fees are configured separately from student
invoices. A candidate's application snapshots the fee and currency when the
draft is created; Flutterwave verification is required before the application
form is unlocked. Application payments are associated with the application
and are not allocated to invoices.

Course-module tuition is configured as `DECIMAL(15,2)`. The candidate's
all-modules or custom selection determines the tuition total, calculated with
decimal arithmetic and snapshotted per module at application submission.
Pricing changes do not rewrite existing application snapshots.

## Allocations and refunds

Allocations belong to payments and invoices; they are the only relationship
used to calculate paid balances. Allocations cannot exceed invoice balances
or remaining payment amounts.

Refund approval requires `finance.refunds.approve`. Refunds cannot exceed the
original payment amount.
