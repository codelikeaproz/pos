# Phase 10.29O.6G.2 — Cash-only Refund backend

## Status and baseline

O.6G.2 implements the approved O.6G.1 Cash-only Refund rule. The starting HEAD was af73b6a, with the O.6A–F implementation and O.6G.1 documentation in the local working tree. The prior evidence was 314 SQLite tests, 313 MySQL tests with one SQLite-only skip, and 26 frontend and Electron tests. The configured local database had no Refund records when inspected in O.6G.1. All O.6G.2 write tests use isolated databases.

## Eligibility and backend changes

- The backend uses the original Order payment method. Only eligible regular Cash and Cash MISC may receive new Refunds. Unpaid, partially paid and fully paid Credit, including Credit MISC, return HTTP 409 with “Refunds are available for Cash transactions only” for preview and for new submission. Client payment fields and historical signed Credit quotes cannot override that decision.
- Eligibility retains historical status, remaining quantity and existing fields and adds can_post, posting_block and posting_message. The debt-only availability field remains zero for compatible clients. Authorization and Station failures keep their existing response semantics. The new reasons distinguish Cash-only denial, review-only role, fully voided, fully refunded, disabled funding, unsupported Orders and exhausted value.
- The retired debt-only configuration and new-mutation debt-first calculation are removed. New Cash drafts use historical line values and allocate all net adjustment to cash with zero receivable reduction. Cash does not load Credit Payment rows. A boolean check still rejects inconsistent historical Cash with recorded Credit Payments. Historical Credit review continues to use stored Credit Payments, Refunds, debt reductions and payouts.
- The current frontend consumes the backend reason and availability. No dialog, receipt layout, navigation, or reporting presentation redesign was made.

## Cash operation and handover

- Full, partial and repeated partial Cash Refunds use original quantities and selling prices. Senior Discounts and residual cents retain the exact historical allocation. Cash MISC uses the same engine and keeps its O.R., reference, payer and description. O.6G.2 adds no MISC Void path.
- An eligible undiscounted regular Cash Partial Void leaves only the remaining quantity and net value available. Fully voided transactions and ordinary Void after a posted Refund stay blocked. Existing Credit Void policy stays in effect.
- Restock defaults to zero. Explicit restoration requires the original Station and an active, approved Product in the compatible historical Unit. Exactly one linked REFUND_RESTOCK movement per restored line commits with the Refund and payout obligation. Non-restocked items create no extra stock movement.
- The posting response keeps the Refund ID and number, monetary fields and funding and adds posted status and payout ID. Creation commits one pending obligation equal to the net Refund. Cash returned stays zero until a separate authorized handover confirmation records the actual confirmer, time and reference.
- Unremitted pending payouts hold only the affected Order. Confirmed applicable payouts reduce eligible remittance once. Remitted Cash uses separately gated accounting funds without changing completed or unrelated remittances.

## Historical compatibility and security

The Credit posting restriction does not erase legacy balances, historical Refunds, existing Credit Payments, receipts, payout obligations, or report totals. The old debt-only, mixed and fully paid cases are exercised through controlled persisted history. A pending legacy Credit payout is visible through authorized history and the pending queue. Its established confirmation path still requires the right actor, Station and accounting-funded testing capability. When gates are closed, reconcile via authorized read-only history and follow the approved funding and handover procedure before any future operational action.

An exact historical Credit replay resolves the committed record after locking and validating the current actor, bearer session, Order Station and fingerprint. It can return HTTP 200 with the old record even with mutation flags off because it performs no financial write. A missing or conflicting match cannot create any Credit Refund or consume a number. Cash continues to honor the existing disabled route behavior. Refund and payout keys remain separate.

Signed previews continue to bind the actual actor, locked original Order, items, fractions, disposition, historical amounts and funding. Funding changes require a fresh preview. The shared Order lock, restored-product and stock locks, rollback, current roles and tokens, same-key recovery and scoped Electron document fetch are retained. Restart recovery still relies on authorized history because pending renderer intents are in memory.

## Schema, reports and source changes

No migration, package, schema or historical data rewrite. All historical columns, sequences, payout rows and relationships remain in use. Ordinary Credit repayment, Customer available Credit, Dashboards, Daily Reading, Sales Report and Excel, Cashier Report, Credit Monitoring, Accounting Collections, Sale Remittance, O.R./MISC and stock history retain their existing authoritative calculations. Economic adjustment and actual payout dates remain separate.

Changed runtime files are backend/config/refunds.php, backend/app/Http/Requests/StoreRefundRequest.php, backend/app/Http/Controllers/Api/RefundController.php, backend/app/Http/Resources/RefundResource.php, backend/app/Services/RefundPostingService.php, backend/app/Services/RefundEligibilityService.php, backend/app/Services/RefundDraftCalculator.php, frontend/src/features/refunds/RefundWorkspace.tsx and frontend/src/types/refund.ts. The relevant verification files are backend/tests/Feature/RefundFoundationTest.php and backend/tests/Support/financial-concurrency.php.

## Verification

- SQLite in memory passed all 315 Laravel tests with 3,762 assertions. MySQL 8.0.46 passed 314 Laravel tests with 3,757 assertions and the expected SQLite-only skip.
- Independent MySQL connections confirmed real InnoDB waits during competing Cash Refunds, same-key retries, Cash MISC, discounted residual allocations, remittance, Void, stock restoration and payout confirmation. Credit attempts were rejected while competing with payment, ordinary Void, duplicate requests and cross-Station checkout. The isolated integrity audit found zero anomalies across 24 Refunds, 24 payout obligations and six restock movements.
- Independent MySQL Refund, payout and Credit Payment commits stayed outside already-open report snapshots and appeared in the next reads.
- Frontend and Electron tests passed (26). TypeScript checking, the production Electron build, Pint and git diff --check passed.
- Graphify reindexed the code with 2,777 nodes, 7,920 edges and 154 communities.
- Tests used isolated databases. No migration, backfill, package or operational data change was required by this phase. Manual workstation acceptance and physical printer verification remain pending.

## Next phase and gates

O.6G.3 is the next implementation phase after explicit direction. The simplified dialog and receipt, broader report reconciliation and manual acceptance remain O.6G.3–O.6G.5. Cash posting, payout and restoration remain gated for operational use. Funding approval, historical reconciliation policy, actual physical handover and release acceptance remain outstanding. Audit Logs and BIR 10.30 stay on hold.
