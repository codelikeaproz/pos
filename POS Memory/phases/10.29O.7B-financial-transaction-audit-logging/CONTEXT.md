# Phase 10.29O.7B — Financial Transaction Audit Logging

The developer accepted O.7A when authorizing O.7B. This phase connects the existing audit service to committed financial operations. The O.7A schema, application authorization, Cash-only Refund policy, shared receipt sequence, inventory movements, reports, print and Excel calculations remain as established in the preceding phases.

## Coverage matrix

| Financial operation | Write boundary | Module / action | Entity and stable key | Captured changes |
| --- | --- | --- | --- | --- |
| Regular cash and Credit checkout | PosCheckoutController | POS / COMPLETED | Order and O.R., `sale:{order_id}` | New checkout status, payment method and sale type, subtotal, Senior discount, total, customer and Senior counts, item count. Cash records tender and change. Credit records initial outstanding and the Customer ID. |
| Cash and Credit MISC checkout | PosCheckoutController | MISC_ORDERS / COMPLETED | Order and shared O.R., `sale:{order_id}` | Same money fields as the corresponding payment method, with a MISC reference presence flag and the Order ID as the reference lookup. |
| Regular and MISC Credit collection | CreditPaymentController | CREDIT_MONITORING / PAYMENT_RECORDED | Payment and payment number, `payment:{payment_id}` | Prior and resulting total paid, outstanding and Credit status, plus the posted payment amount. Links to the original Order, O.R., Cashier and Customer IDs where available. |
| Ordinary partial and full Void | OrderVoidService | OR_TRANSACTIONS / PARTIALLY_VOIDED or VOIDED | Order and O.R., `void:item:{first_void_id}` or `void:order:{order_id}` for a full Void without line reversals | Prior and resulting Order status and sale amount after Voids, this operation's reduction, restored quantity, Cashier ID, first reversal ID where available and reason presence. The file supports full, single-line and multi-line Void routes. |
| Eligible Cash and Cash MISC Refund | RefundPostingService | REFUND / REFUND_RECORDED | Refund and refund number, `refund:{refund_id}:recorded` | Prior and resulting cumulative Refund and remaining refundable amounts, this Refund's economic amount, cash obligation, pending payout status, full or partial scope, restock total and affected line count. Links to the original Order, O.R. and Cashier. The Refund holds the reason and item allocations. |
| Cash handover confirmation | RefundPostingService | REFUND / REFUND_HANDOVER_CONFIRMED | Refund and refund number, `refund:{refund_id}:handover` | Pending-to-paid status, confirmed amount and saved UTC confirmation time. Links to the original Order, O.R., Cashier, Refund processor, payout and funding source. The confirming employee is the event actor. The payout holds the original handover reference. |
| Sale Remittance | SaleRemittanceController | SALE_REMITTANCE / REMITTED | Affected Orders, `remittance:first-order:{smallest_order_id}` | Prior and resulting remittance status, remitted cash, confirmed deductions, Order count, sorted Order and Station IDs. The committed Orders identify original Cashiers. |

The registry adds `PARTIALLY_VOIDED`. All other identifiers come from O.7A. For a single-Station operation the event uses the recorded resource Station. A cross-Station Admin remittance uses a null singular Station and a bounded list of affected Station IDs. A future read endpoint must authorize this entire scope before returning the row. Historical O.R. values outside the accepted identifier format remain on the Order and are available through the Order ID.

### Payload examples

- Credit: `old_values = {"outstanding_amount":"500.00","status":"UNPAID","total_paid":"0.00"}` and `new_values = {"amount":"200.00","outstanding_amount":"300.00","status":"PARTIALLY_PAID","total_paid":"200.00"}`.
- Handover: `old_values = {"status":"PENDING_PAYOUT"}` and `new_values = {"cash_amount":"100.00","status":"PAID_OUT"}`. Metadata links the payout and its server-recorded UTC confirmation time.
- Remittance after that payout on a ₱500.00 sale: `new_values = {"cash_amount":"400.00","confirmed_refund_amount":"100.00","order_count":1,"status":"REMITTED"}`.

## Atomicity and recovery

The controllers and services record after the business writes and before committing their database transaction. Previous balances and status come from the locked business records. Required audit failure rolls back the matching transaction, including inventory, Refund sequences, or payout state where applicable. Validation, authorization, stale review, rejected batch, preview, and successful replay of an existing operation do not emit a success entry. Refund recording and handover are separate events. Authorized successful historical replay preserves records created before auditing without backfilling them. Business routes and business idempotency still determine when an operation is created or replayed. The audit key protects the ledger identity and never authorizes a retry.

The Audit Log captures the authenticated employee, assigned Station, and authorized resource Station separately. Audit JSON stores approved amounts, statuses and IDs. Arbitrary notes and references such as MISC business references, handover references, and Void and Refund reasons remain in their original records. Cashier and Customer identities use existing IDs where needed. Audit rows are not used to calculate balances, reports, payout obligations, remittance, or inventory. No schema change is needed beyond the O.7A migration.

## Verification matrix

| Operation | Success and forced rollback coverage | Retry and contention coverage |
| --- | --- | --- |
| Regular Cash checkout | FinancialAuditTest checks Senior pricing and cash tender; forced audit failure leaves no Order, stock movement or audit row. | Competing stock requests and shared O.R. allocation. |
| Regular Credit checkout | FinancialAuditTest checks opening balance and Customer ID; forced failure leaves inventory and Order state intact. | Cross-Station requests sharing a Credit limit. |
| Cash MISC checkout | FinancialAuditTest checks module, shared O.R., cash values and privacy; forced failure leaves no Order or inventory movement. | No dedicated checkout race for this subtype. |
| Credit MISC checkout | FinancialAuditTest checks module and opening balance; forced failure leaves no Order or inventory movement. | No dedicated checkout race for this subtype. |
| Partial and final Credit collection | FinancialAuditTest checks both stages for regular and MISC and verifies rollback of a payment. | Competing payments and Credit payment versus Void. |
| Partial and full Void | FinancialAuditTest checks both partial routes and full Void with their own deltas, plus rollback for each route. | Duplicate full Void and Void versus remittance and Refund. |
| Refund recording | RefundFoundationTest checks the reply, replay, restock, and forced rollback of the Refund, line, payout, sequence and stock writes. | Same-key recovery, competing Refunds, and contention with payment, Void, inventory posting and remittance. |
| Cash handover | RefundFoundationTest checks the separate employee and saved timestamp, exact replay and forced rollback of payment state. | Duplicate payout confirmation and payout versus remittance. |
| Sale Remittance | FinancialAuditTest checks cross-Station Admin batch and Manager scope. RefundFoundationTest checks the confirmed deduction. Forced failure leaves the Orders unremitted. | Duplicate batch and contention with Void, Refund or cash handover. |

## Verification and handoff

The complete SQLite suite passed 333 tests and 4,197 assertions. The focused tests cover successful attribution and money snapshots, sensitive-field exclusion, mixed-Station remittance, repeat attempts, and a forced audit insert failure at each financial write path. The Cash Refund test reconciles a ₱500.00 original sale, ₱100.00 Refund and handover, and ₱400.00 remittance with one inventory movement. Pint and the Git whitespace check passed. Graphify rebuilt 4,104 nodes and 10,174 edges.

The complete isolated MySQL 8.0.46 suite passed 332 tests and 4,192 assertions, with one expected skip for a SQLite-only migration fixture. The MySQL 8.0.46 concurrency harness passed 44 scenarios with independent PHP workers and verified InnoDB waiters, durable business results, and audit entry counts and identities for each race. The follow-up Refund integrity check examined 20 Orders, 21 Refunds, 21 Refund Items, 21 payouts, three confirmed payouts and six restock movements. It reported zero anomalies.

Operational and administrative recording, Audit Logs read access, UI and technical logging remain future phases. The developer subsequently authorized O.7C.
