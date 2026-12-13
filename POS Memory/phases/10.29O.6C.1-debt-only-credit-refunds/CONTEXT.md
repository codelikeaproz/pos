# Phase 10.29O.6C.1 — Debt-only Credit Refunds

## Scope and enablement

The user approved Admin and assigned-Station Manager posting for completed, undiscounted regular Credit sales with no Void. Full Refunds select every remaining quantity and succeed only when the entire adjustment fits in outstanding debt. Partial and repeated partial Refunds may use fractional quantities. A partially paid Credit sale can be refunded within its unpaid balance. MISC, discounted, previously voided and remitted Orders remain outside this milestone, as do physical payouts and restock while their policies are completed. These boundaries are temporary.

Mutation is disabled by default. Set `REFUNDS_DEBT_ONLY_ENABLED=true` only in an isolated environment. Do not deploy this interim feature to operational workstations. No new migration or package is required.

## Contract and recovery

`POST /api/orders/{order}/refunds` accepts a request UUID in `idempotency_key`, a reason, a `FULL` or `PARTIAL` scope, and for partial scope a list of original `order_item_id` and `quantity` values. A supplied restock quantity must be zero. The server calculates from historical snapshots and returns 201 after commit. Resend the same normalized payload and UUID after an ambiguous response to receive the saved result with 200. A different intent with that key returns 409. Authorization is rechecked before replay, and request keys and fingerprints remain private.

The existing eligibility and history GET endpoints remain available. Eligibility now includes `debt_only_available_cents` for authorized operators while enabled. Cashiers can view Refund history and detail for their own Orders at the assigned Station. Accounting retains assigned-Station review and awaits approval for its mutation scope.

## Transaction and accounting

The transaction takes a shared lock on the actor, then locks the Customer, original Order, and original Order Items in stable order. Locks coordinate with Credit checkout, Credit Payments, and Void. The prospective adjustment is recalculated from the historical line amounts, prior Refunds, and latest payment history. The Manila counter, Refund header, and Refund Items commit together. The original Order, O.R., Credit Payments, prices, and stock remain historical.

Posted receivable adjustments reduce Credit Monitoring and customer balances, Accounting outstanding balances, the payment ceiling, and the cross-Station credit-limit calculation. Credit Monitoring identifies a fully refunded unpaid Order as Refunded and excludes it from Paid. Ordinary Void rejects an Order with a posted Refund. Cash remittance and sales report adjustments follow future phases. No Refund UI, receipt, cash posting or payout record was added.

## Remaining milestones

1. **O.6C.2 — Cash Refunds Before Remittance.** Approve a funding source, authorized payout roles, handover proof, and reconciliation. Deduct actual returned cash from retained Cash once.
2. **O.6C.3 — Collected Credit and Remitted Cash Refunds.** Reduce debt first, pay excess through an approved funding path, and preserve completed remittances and original payments. See the proposed separate payout record in [[references/refunds]].
3. **O.6C.4 — Complete Refund Eligibility.** Apply deterministic historical Senior Discount allocation, Cash and Credit MISC, and eligible remaining quantities after partial Void. Add explicitly approved stock restoration with default zero. Fully voided Orders stay excluded.

O.6D adds UI and receipt printing. O.6E reconciles financial reporting. O.6F verifies Refund security and integrity. Audit Logs, System Error Logs, and comprehensive release testing stay in O.7A–O.7F, O.7G–O.7K and O.8A–O.8D respectively. BIR 10.30 remains on hold.

## Verification

Tests cover full and repeated partial posting, historical prices, exact debt-only splits, Credit and Void integration, role and Station scope, key replay and conflict, rollback after a failed detail insert, and no stock movement or payment creation. Isolated MySQL probes exercised matching and competing Refunds, global UUID conflicts, and Refund races with Void, Credit Payment, and cross-Station Credit checkout.

| Check | Result |
| --- | --- |
| SQLite Feature suite | 298 passed, 3,269 assertions |
| Isolated MySQL Feature suite | 297 passed, 3,264 assertions, one SQLite-specific test skipped |
| MySQL concurrency | Six Refund races passed alongside the existing financial and Production probes |
| PHP Pint, TypeScript, Electron production build, and Git whitespace | Passed |
| Graphify | 2,521 nodes, 7,022 edges, 149 communities |
