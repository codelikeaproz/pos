# Phase 10.29O.6G.5 — Cash-only Refund security and acceptance

## Current Refund policy

New Refunds apply to eligible unremitted Cash sales and Cash MISC Orders. The write transaction authorizes the active operator, persisted session, and recorded Station before resolving an exact retry or posting new work. A new operation requires a current preview signed for the operator, role, assignment, original Order and Station, and server-calculated quantities, amounts, and funding. The preview expires after ten minutes. The server returns a conflict for a stale preview. An authorized exact retry of an already committed request can recover the result after expiry.

Recording a Refund creates a pending cash obligation and affects economic sales on the posting date. Confirming physical handover is a separate action. A pending payout holds its source Order from remittance. Confirming an unremitted Cash payout reduces eligible remittance once. Stock is restored only for explicitly selected eligible quantities. Existing Credit and Accounting-funded records remain readable and retain their historical effects. Superseded policies that offered new Credit Refunds or new Accounting-funded Refunds are historical only. Production capability defaults remain off.

## Role and permission matrix

| Role | Eligibility review | New Refund preview/post | History, detail and print | Pending queue | Cash handover |
| --- | --- | --- | --- | --- | --- |
| Admin | Global | Global within approved rules | Global | Global | Global within the enabled gates |
| Manager | Assigned Station | Assigned Station | Assigned Station | Assigned Station | Assigned Station within the enabled gates |
| Accounting | Assigned Station | Denied | Assigned Station | Assigned Station, read-only | Denied |
| Cashier | Denied | Denied | Own Orders at assigned Station | Denied | Denied |
| Production | Denied | Denied | Denied | Denied | Denied |
| Costing | Denied | Denied | Denied | Denied | Denied |

## Verification

| Check | Actual result |
| --- | --- |
| SQLite backend regression | 322 passed, 3,962 assertions. |
| MySQL 8.0.46 backend regression | 321 passed, 1 skipped, 3,957 assertions. The skipped case is specific to SQLite. |
| Frontend regression | 42 passed. TypeScript and Electron production build passed. |
| MySQL independent workers | 47 contention cases passed, including Cash and Cash MISC, competing partial quantities, same-key recovery, both Refund/remittance orderings, duplicate handover, ordinary Void, stock contention, Station transfer, role and active status changes, bearer revocation, and new Accounting-funded and Credit denials. The disposable workers share an explicit test signing key. |
| MySQL ledger audit | 23 Orders, 24 Refunds, 24 lines, 24 payout obligations, five confirmed payouts, and six restock movements. Zero anomalies. |
| MySQL report snapshot | Independent Refund, payout, and Credit Payment commits appeared only after the open report snapshot ended. |
| Manila cross-date test | ₱500.00 sale, separate ₱100.00 Refund, separate handover, then ₱400.00 remitted. The remittance hold and economics followed the appropriate dates. No stock movement was recorded. |
| Monthly isolated lab | 16 sales, three Refunds, ₱6,675.00 before Refunds, ₱600.00 refunded, and ₱6,075.00 net. Daily Reading and Cashier Report reconcile. Cashier allocation was ₱6,000.00 and ₱75.00. Pending payouts started at zero and outstanding Credit was ₱500.00. |
| Excel | Actual workbook reopened in Microsoft Excel. Two sheets, readable ₱ values and date separator, the full O.R. numbers shown on Refund Transactions, and the expected lab range. |
| Electron Refund documents | O.R. OR-LAB-LONG generated Refund REF-20261215-000001 in the verification copy. Pending Record before cash handover and confirmed Receipt after an acknowledged simulated ₱2,000.00 handover each generated five PDF pages with 40 rows in the source document. No inventory was restored. |
| Rendered PDF review | Both five-page documents show all 40 lines, long item names and reasons, Manila timestamps and page numbers with no blank pages or clipped financial amounts. The one-page pending Senior Refund Record shows a ₱50.00 discount and ₱450.00 outstanding. The one-page confirmed partial Refund Receipt shows one unit, ₱50.00 returned, and the confirmer and handover reference. |
| Native Electron layout | Captured 13 screens at each of 1920×1080, 1366×768 and 1024×640. The images include the five Refund views and eight operational and report pages. Tab focus stayed in the Pending Refunds dialog and Escape closed it. |
| Native follow-up reconciliation | The simulated ₱2,000.00 Cash handover and subsequent pending ₱450.00 Senior Refund reduced economic sales to ₱3,625.00 in Sales Report, Daily Reading and Cashier Report. The separate pending cash obligation was ₱450.00. |
| Formatter and Graphify | Pint and `git diff --check` passed. Graphify rebuilt 3,934 nodes and 9,789 edges. The focused traversal covered Refund authorization, posting, inventory, reporting, export and the Electron workspace. |

Evidence includes the [Sales Report XLSX](<C:/Users/User/Documents/Codex/pos-o6g42-ui-verification/g5-acceptance-8247bb00/sales-report.xlsx>), [pending Refund Record PDF](<C:/Users/User/Documents/Codex/pos-o6g42-ui-verification/g5-acceptance-8247bb00/refund-record.pdf>), [confirmed Refund Receipt PDF](<C:/Users/User/Documents/Codex/pos-o6g42-ui-verification/g5-acceptance-8247bb00/refund-receipt.pdf>), [Sales Report at 1920×1080](<C:/Users/User/Documents/Codex/pos-o6g42-ui-verification/g5-acceptance-8247bb00/report-1920.png>), [Refund preview at 1366×768](<C:/Users/User/Documents/Codex/pos-o6g42-ui-verification/g5-acceptance-8247bb00/refund-preview-1366.png>), and [pending cash handover at 1024×640](<C:/Users/User/Documents/Codex/pos-o6g42-ui-verification/g5-acceptance-8247bb00/cash-handover-1024.png>).

## Changed source

- `backend/app/Services/RefundPostingService.php` and `backend/app/Http/Requests/StoreRefundRequest.php` enforce bounded signed previews and retain the explicit conflict for an obsolete preview.
- `backend/tests/Feature/RefundFoundationTest.php` tests expiry, context changes, exact recovery, and reconciliation across operational dates.
- `backend/tests/Support/financial-concurrency.php` tests excess concurrent partial quantities, forced funding rejection, and role and active status changes while an operation waits.
- `frontend/src/features/refunds/RefundWorkspace.tsx` fixes malformed separators and keeps the Funding field for historical Accounting-funded cases.

No schema or dependency change. The phase carries the preceding uncommitted O.6G.4.2 Excel refinement.

## Developer acceptance

The isolated Electron lab was running on O.R. Transactions as the Main Gate Manager and its PHP endpoint on port 8811 returned HTTP 200 at handoff. Use the [manual acceptance guide](manual-acceptance.md). PDF evidence came from Electron’s print renderer. Automated IPC tests cover native print selection and cancellation. Physical printer output and developer or stakeholder acceptance are pending. Operational activation, O.7A, System Error Logs, and BIR 10.30 remain on hold.
