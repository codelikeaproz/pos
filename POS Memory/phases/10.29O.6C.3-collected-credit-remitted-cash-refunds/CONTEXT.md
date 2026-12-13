# Phase 10.29O.6C.3 — Collected Credit and Remitted Cash Refunds

## Status and scope

The collected Credit and remitted Cash workflow is implemented for isolated testing. `REFUNDS_ACCOUNTING_FUNDED_TESTING=true` requires the Laravel testing environment. It defaults to off and is independent of the prior debt-only and unremitted Cash settings. Operational funding and rollout remain unapproved. Admin and assigned-Station Managers exercise the test workflow. Accounting retains assigned-Station review and Cashier retains own-Order history.

Completed, undiscounted regular sales support full, partial, and repeated partial Refunds. Discounts, MISC, prior Voids, and positive restock remain outside this milestone. Original Orders, O.R. numbers, Credit Payments, completed remittance records, prices, and stock stay intact.

## Credit reconciliation

Let E be the original eligible net sale, P the sum of historical Credit Payments, D cumulative receivable reductions, C cumulative cash obligations, H confirmed cash returns, and U pending cash obligations.

| Measure | Calculation |
| --- | --- |
| Outstanding and Credit Payment ceiling | E − P − D |
| Remaining economic sale | E − D − C |
| Net retained collections | P − H |
| Pending cash | C − H |

The economic sale reconciles to outstanding plus net retained collections less pending cash. Credit drafts reduce current unpaid debt first. A cash obligation consumes remaining economic value when posted, and it reduces actual retained collections only when confirmed. Historical payments remain intact. Credit checkout and available credit use the receivable reduction once, independent of payout creation or confirmation. Eligibility rejects impossible historical splits. Credit Monitoring exposes the economic amount, historical collections, pending cash, confirmed returns, and net retained collections on its API.

## Funding, payout, and remittance

The posting service derives `ACCOUNTING_REFUND_FUNDS` for collected Credit and previously remitted Cash. `UNREMITTED_CASH` remains the source for regular Cash before remittance. The accounting marker does not represent a verified institutional balance or availability. The service reuses existing Refund and payout tables with no migration or backfill.

Existing POST routes, normalized request fingerprints, separate confirmation UUIDs, handover reference, and Station-scoped history apply. A single posting transaction records the Refund, Refund Items, sequence, and any payout obligation. Confirmation takes the actor, Order, and payout locks and records the actual confirmer and timestamp. Posting also locks Customer for Credit and Order Items in stable order. Same-key retries preserve the original economic and handover records. After ambiguous physical handover, check status and reconcile instead of handing cash over again.

Pending unremitted-cash payouts hold only their affected Orders. Confirmed unremitted-cash payouts reduce remittable cash once. Accounting-funded payouts have no effect on completed or unrelated remittances or the unremitted Cash KPI. Disabling financial capability does not hide existing obligations or history. Cashier/Accounting mutation remains unavailable. Both current-authority and Station changes are checked at the authoritative lock.

## Deferred and release decisions

Before operational enablement, confirm institutional funding, authorized Accounting and payout actors, handover evidence, and reconciliation or correction workflow. Full reporting in Accounting Collections, Sales, Sale Remittance history presentation, Cashier Report, Dashboard, and Daily Reading remains scheduled for O.6E. Next is O.6C.4 covering historical Senior Discounts, Cash/Credit MISC, eligible partial Voids, and approved stock restoration. Refund UI and printing remain O.6D and security verification O.6F. Audit Logs O.7A–O.7F, System Error Logs O.7G–O.7K, and release testing O.8A–O.8D stay scheduled. BIR 10.30 remains on hold.

## Verification

| Check | Result |
| --- | --- |
| SQLite Feature suite | 305 passed, 3,401 assertions |
| Fresh isolated MySQL Feature suite | 304 passed, 3,396 assertions, one SQLite-specific test skipped |
| MySQL concurrency | Ten new O.6C.3 scenarios passed alongside earlier probes |
| Failing payout confirmation | Transaction rolled back and the same confirmation UUID succeeded on retry |
| PHP Pint and Git whitespace | Passed |
| Graphify | 2,584 nodes, 7,180 edges, 158 communities |
