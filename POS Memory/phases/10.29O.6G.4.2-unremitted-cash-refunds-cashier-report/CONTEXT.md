# Phase 10.29O.6G.4.2 — Unremitted Cash Refunds and Cashier Report

## Business rule

New Refunds require an eligible unremitted regular Cash or Cash MISC Order. Full and partial Refunds, repeated partial Refunds, eligible partial Voids, Senior Discount allocation, and optional zero-default restock retain their rules. Review and posting use the original Order’s unremitted Cash. The server rejects client funding overrides. Recorded payouts still require separate authorized cash handover.

This supersedes the previous isolated workflow for new Accounting-funded Refunds after remittance. Completed remittance shows “This transaction has already been remitted. Refunds are only allowed before remittance.” The posting transaction rechecks this boundary after locking the Order. A signed review cannot bypass it.

## Historical compatibility

No schema, migration, backfill, or package change. Preserve historical funding codes, actors, original remittances, receipts, restocks, Credit adjustments, and reporting. An authorized exact replay can recover a historical Refund while new posting is disabled. Historical Accounting-funded payout confirmation retains its independent gate. Operators continue to find unresolved historical obligations in authorized Refund History and the pending payout queue.

## Cashier Report

The shared page and POS F11 keep the original Cashier’s item table and the Subtotal, Senior Discounts, Sales Before Refunds, Refunds with count, and Total summary. Electron prints the same summary. A Refund-only period retains its negative total. Detailed attribution stays in authorized Refund History, O.R./MISC detail, Sales Report, and existing Excel exports.

## Additional Sales Report and Sale Remittance refinement

The developer requested less detail inside routine cells. Sales Report now shows **Refund Transactions** with Refund No., Original O.R., Date, Station, Cashier, Processed By, Refund Amount, and Status. Each row reports the recorded Station within the existing authorized scope. Completed means a cash handover was confirmed at the report cutoff. Pending means confirmation was still outstanding then. Historical debt-only Refunds show No Cash Payout. Records with an unrecorded payout show Needs Review. Total Refunds comes from the same complete filtered economic amount used in the Sales Report summary, independently of the page. Detailed Excel and historical Refund views preserve the payout and actor information.

Sale Remittance shows Order No., Type, Date, Customer, MOP, Station, Cashier, Refund, Cash Amount, Status, Date Remitted, Remitted By, and the selection checkbox. Refund is the Order’s applicable confirmed cash payout, or a dash if zero. Cash Amount uses the existing server amount, with held orders identified by Pending Refund and excluded from select-all. On the clean fixture, ₱600 and ₱500 sales have ₱200 and ₱100 in confirmed deductions and ₱400 remittable each. The confirmation shows ₱1,100 less ₱300 and totals ₱800. Completed remittances and historical Accounting-funded records retain their existing treatment.

The additional UI refinement changed no backend contracts or calculations. Native Electron checked 1920×1080, 1366×768, and 1024×640. Tables retain horizontal scrolling at narrower widths. The clean fixture copy showed ₱300 in Total Refunds, matching numeric Excel totals and the two detailed Excel Refund lines. In the disposable copy, adding a pending ₱100 payout to the Order with an earlier confirmed ₱200 kept its Refund and Cash Amount at ₱200 and ₱400. Select All skipped that Order. Handover raised the confirmed Refund to ₱300 and made the remaining ₱300 selectable.

For the additional UI refinement, all 35 frontend tests and all 58 targeted Laravel report and Refund tests passed with 1,268 backend assertions. TypeScript, Electron production build, and git diff --check passed. Graphify refreshed to 2,813 nodes, 8,021 edges, and 144 communities.

Refund Transactions and Total Refunds (`refund-acceptance-o6g41/dashboard-kpi-verification/o6g42-tables-refund-transactions-1366.png`) · Sale Remittance (`refund-acceptance-o6g41/dashboard-kpi-verification/o6g42-tables-sale-remittance-1920.png`) · Confirmation (`refund-acceptance-o6g41/dashboard-kpi-verification/o6g42-tables-remittance-confirmation-1366.png`) · Disposable Pending Refund (`refund-acceptance-o6g41/dashboard-kpi-verification/o6g42-tables-pending-refund-1920.png`)

## Lab

Use the existing isolated `pos-refund-o6g41-clean.sqlite` database and `http://127.0.0.1:8804` backend. Cash-before-remittance and complete eligibility testing are the applicable lab capabilities. Historical Accounting payout testing is disabled in this manual lab. The operational gates remain disabled. O.6G.5, Audit Logs, System Error Logs, and BIR remain on hold.

Cash fixtures include `OR-LAB-PENDING` (unremitted), `OR-LAB-CASH-REMITTED` (remitted), `OR-LAB-MISC` (unremitted), `OR-LAB-MISC-REMITTED` (remitted), `OR-LAB-SENIOR` (discounted), and `OR-LAB-CREDIT-A` (Credit). Select This Month or December 13, 2026 in Cashier Report to see ₱5,600 subtotal, ₱100 Senior Discounts, two Refunds totaling ₱300, and ₱5,200 total.

## Verification

- Laravel SQLite passed all 317 tests with 3,839 assertions. MySQL 8.0.46 passed 316 tests with 3,834 assertions and skipped one SQLite-specific fixture. Frontend/Electron passed all 33 tests. TypeScript, production build, changed-file Pint, and git diff --check passed.
- Independent MySQL connections verified Refund-first and remittance-first ordering, duplicate and competing Refunds, payout confirmation and remittance, inventory races, Station transfer, and session revocation. The audit covered 22 Refunds and payouts, including five confirmed payouts and six restock movements, with no anomalies. Historical Accounting-funded payouts in this dedicated probe were seeded as prior records and remained subject to their gate.
- Native Electron checked eligible review, remitted denial with Refund History, Manager Cashier Report, and POS F11 at 1920×1080, 1366×768, and 1024×640. The manual fixture remained available for developer review. Electron rendered a one-page lab report and a four-page synthetic pagination sample with repeated headers and the summary on the final page. Physical printer verification is pending.
- Graphify refreshed to 2,808 nodes, 8,010 edges, and 146 communities.

Eligible review (`refund-acceptance-o6g41/dashboard-kpi-verification/o6g42-eligible-refund-1366.png`) · Remitted denial (`refund-acceptance-o6g41/dashboard-kpi-verification/o6g42-remitted-denial-1366.png`) · Cashier Report (`refund-acceptance-o6g41/dashboard-kpi-verification/o6g42-cashier-report-1366.png`) · POS F11 (`refund-acceptance-o6g41/dashboard-kpi-verification/o6g42-pos-f11-1366.png`) · Printed PDF (`refund-acceptance-o6g41/dashboard-kpi-verification/o6g42-cashier-report-print.pdf`)
