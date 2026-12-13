# Phase 10.29O.6C.2 — Cash Refunds Before Remittance

## Status and scope

The isolated Cash Refund, handover confirmation, and remittance integration are implemented. Cash mutation requires both the Laravel testing environment and `REFUNDS_CASH_BEFORE_REMITTANCE_TESTING=true`. The flag defaults to false. It does not enable Cash Refunds or payout confirmation on an operational workstation. The O.6C.1 debt-only Credit capability keeps its separate configuration.

Admin and assigned-Station Managers are the actors used in isolated verification. Accounting retains assigned-Station review, and Cashiers can read history for their own in-Station Orders. Posting supports full, partial, and repeated partial quantities on completed undiscounted regular Cash sales with no Void or remittance. Collected Credit, remitted Cash, discounts, MISC, existing Voids, stock restoration, Refund UI, and receipt printing remain outside this slice.

## API, economics, and payout

- `POST /api/orders/{order}/refunds` uses the same request contract and globally unique Refund UUID as the Credit slice. A Cash Refund posts its economic amount and a separate pending `refund_payouts` row atomically. The original Order, O.R., cash tender, change, and stock remain historical.
- `POST /api/refunds/{refund}/confirm-payout` uses its own request UUID and required handover reference. The server derives the amount from the Refund header, verifies the original Station and funding marker, and records the actual confirmer and UTC timestamp. Matching retries return the existing result. Conflicting keys, actor identities, or references cannot replace the confirmed handover.
- Refund history exposes the original O.R., economic amounts, payout state, pending and confirmed amounts, funding marker, actual actors, and timestamps. The payout confirmation UUID stays private. Credit Refunds do not require a payout record.
- A recorded confirmation is an operator attestation. If the response is lost, check Refund detail and retry the same identity without repeating physical handover. Uncertain handover requires reconciliation.

## Remittance and locking

The posting transaction uses actor, Customer for Credit only, original Order, ordered Order Items, and sequence locks. Confirmation locks the actor, original Order, and payout row. Sale Remittance locks selected Orders in ID order before reading payout state. An unresolved payout holds only its original Order. Confirmed payouts reduce that Order's remittable cash once. A fully paid-out, fully refunded Order has nothing left to remit. The complete remittance batch fails if a selected Order is held or the supplied desktop preview total is stale. Original completed remittance entries cannot be changed by this workflow.

The Sale Remittance list and both unremitted Cash KPIs use these balances. Daily Reading, Sales Report, Cashier Report, and sales presentation on the dashboards still require O.6E reconciliation.

## Schema and policy

The additive migration creates one restrictive payout row per Cash Refund. Confirmation fields are all present or all absent. The Refund header remains authoritative for the cash amount. Existing debt-only Orders, Refunds, and sequence entries require no data migration. The populated disposable MySQL migration, payout-table rollback, and re-apply preserved each of those fixture rows.

Before enabling operational Cash use, obtain approval for the authorized unremitted cash source, custodian, Accounting authority, authorized handover and evidence, reconciliation responsibility, and uncertain or erroneous payout handling. O.6C.3 next addresses collected Credit and remitted Cash using separate approved funding. O.6C.4 covers the remaining eligibility and approved inventory restoration. O.6D–O.6F, Audit Logs O.7A–O.7F, System Error Logs O.7G–O.7K, and release verification O.8A–O.8D stay scheduled. BIR 10.30 remains on hold.

## Verification

| Check | Result |
| --- | --- |
| SQLite Feature suite | 301 passed, 3,321 assertions |
| Isolated MySQL Feature suite | 300 passed, 3,316 assertions, one existing SQLite-specific test skipped |
| MySQL concurrency | Ten Cash scenarios passed, including competing refunds, key replay, both Void paths, remittance, duplicate payout confirmation, Manager transfer during both writes, and cross-Order numbering |
| PHP Pint, TypeScript, Electron production build, Git whitespace | Passed |
| Graphify | 2,563 nodes, 7,131 edges, 148 communities |
