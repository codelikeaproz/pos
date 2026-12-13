# Phase 10.29O.6G.4 — Cash-only Refund Financial Reporting and UI Reconciliation

## Status and baseline

Implemented as a reporting and presentation revision after the developer reported successful manual testing of the O.6G.3 Cash Refund workflow. The existing accepted Refund dialog, handover and receipt remain in place. This phase began with 315 SQLite and 314 MySQL Feature passes and 32 frontend/Electron tests, including the manual UI refinements after the original O.6G.3 baseline of 31. Developer review of the financial reports and O.6G.5 acceptance are pending.

## Financial presentation

| Surface | Presentation and financial basis |
| --- | --- |
| Credit Monitoring | Three complete filtered totals on screen and print. Total Credit Amount uses the effective historical charge before Refund debt reductions and after applicable Voids. Total Payments Received shows recorded Credit payments. Total Outstanding includes any historical debt reduction. Nonzero historical reconciliation appears in a separate conditional section. Credit table, filters, Record Payment and authorized history remain. Historic detail links to the original authorized O.R. |
| Customer Management | Removed the ordinary Refund Debt Reduction column. Identity, credit limits, Station outstanding and authorized global availability remain. Stored historical adjustments still affect balances. |
| Accounting Dashboard | Collections Today and Monthly Collections show gross recorded Credit payments. Periods with an actual legacy Credit payout show gross collections, confirmed historical payout, and net collection cash flow separately. Pending payout and Cash-funded payout cards appear when applicable. Unremitted Cash remains separate. |
| Sale Remittance | Selection and confirmation use Cash Sales After Voids, any applicable confirmed Cash Refunds, and Total Remittable Amount. The final amount is the server-authorized amount summed over the selected Orders. A held Order displays a cash handover message and transaction link with no selection control. Completed remittances retain the amount determined by the original funding and subsequent accounting-funded payouts remain separate. |
| Daily Reading and Dashboard | Existing calculations remain authoritative. Economic Refunds reduce the net sales amount once on the posted Manila date. Sale counts and original sale dates remain separate. Current held cash sits outside eligible remittance. |
| Sales Report and Excel | Posted Refund activity retains the original transaction and cashier, actual processor and payout confirmer. Normal Cash display omits redundant Credit settlement information. Excel writes numeric values and protects user text against formulas. The debt column and summary row appear only when the full filtered result has a recorded debt reduction. Confirmed and pending EOP values remain separate from cash actually paid during the period. |
| Cashier Report and print | Original cashier grouping, original Items, recorded prices, Senior Discounts, and Void basis remain. Confirmation actor and date are displayed separately from the Refund processor when the handover occurred before the report cutoff. |
| Station Inventory, O.R. and MISC | Explicit REFUND_RESTOCK, original Station and actual actor remain. Both Cash sale types use the accepted workflow. Historic Credit Refund records and print documents remain available to authorized users. |

## Source and safeguards

Renderer updates cover Credit Monitoring, Customer Management, Accounting Dashboard, Sale Remittance, O.R. search, Sales and Cashier reports, and the shared Refund report table. Electron updates the Credit Monitoring and Cashier report documents. Laravel changes are limited to the Sales workbook presentation and adding the Cashier report's handover attribution to its already authorized snapshot. No financial write paths, schema, packages, checkout rules, role scopes, or operational capability flags changed.

- Laravel: `backend/app/Http/Controllers/Api/CashierReportController.php`, `backend/app/Services/ReportExportService.php`, and `backend/tests/Feature/RefundFoundationTest.php`.
- Renderer: `CreditMonitoringPage.tsx`, `credit-monitoring-page.css`, `CustomerManagementPage.tsx`, `AccountingDashboardPage.tsx`, `SaleRemittancesPage.tsx`, `sale-remittances-page.css`, `OrTransactionsPage.tsx`, and `SalesReportPage.tsx` under `frontend/src/pages/`. Related source includes `src/types/creditMonitoring.ts`, `src/types/cashierReport.ts`, `src/features/refunds/RefundReportTable.tsx`, and `src/features/reports/CashierReportView.tsx`.
- Electron: `frontend/electron/ipc/creditMonitoringDocument.ts`, `frontend/electron/ipc/cashierReportDocument.ts`, and `frontend/tests/printing-ipc.test.mjs`.

## Automated verification

- SQLite Laravel Feature passed 315 tests and 3,770 assertions. MySQL 8.0.46 passed 314 tests and 3,765 assertions, with one expected SQLite-specific skip.
- All 33 frontend/Electron tests passed, including the ordinary Credit print summary and conditional legacy print fields. TypeScript, Electron production build, PHP 8.3 Pint on the phase PHP files, and Git whitespace checks passed.
- The independent MySQL snapshot probe confirmed open report reads retain their snapshot across separately committed Refunds, payouts and Credit Payments. The production-like InnoDB race probe and integrity audit passed. The audit found zero anomalies across 24 Refunds, 24 payout obligations, five confirmations and six restocks. The isolated MySQL schemas were removed.

## Native Electron and output evidence

The separate loopback lab on port 8804 used disposable SQLite data. It included ordinary and historically adjusted Credit, Cash and Credit MISC, Senior Discounts, Partial Void, confirmed and pending Cash Refunds, a completed remittance with later Accounting payout, and an explicit 0.50-unit Refund restock. The main manual Refund lab on port 8803 and its data were outside this test.

- Ordinary Credit showed **₱1,500.00**, **₱500.00**, and **₱1,000.00** in the three normal rows. Historical Credit separately reconciled **₱500.00 − ₱100.00 − ₱150.00 = ₱250.00**. The authorized print data matched those values.
- In the same Manila business period, Dashboard, Daily Reading, Sales Report and Cashier Report agreed on **₱8,081.25 net economic sales** from **₱9,026.25 sales before Refunds** minus **₱945.00 in eight economic Refunds**. The all-method workbook also matched. Cash-only Excel contained six numeric Refund rows and **₱5,281.25** net. The legacy debt column appeared only in the mixed workbook.
- Sale Remittance and the confirmation dialog showed **₱500.00 after Voids, ₱50.00 confirmed Cash Refund, ₱450.00 eligible to remit**. The pending example remained held. The completed ₱500.00 example retained its original amount after its separately funded payout.
- Accounting showed **₱1,100.00 gross collections**, **₱50.00 confirmed historical Credit payouts**, and **₱1,050.00 net collection cash flow**. Credit report/print and Sales export API authorization were exercised with assigned-Station and nonfinancial roles, in addition to backend coverage.
- Five PDFs were rendered by Electron and checked for amounts, identifiers, reporting headings, Manila print time, and actual page numbers. The multipage Credit stress case preserved 95 synthetic document rows across eight pages with repeated headers. No physical printer was used.

Credit Monitoring screen (`refund-reporting-o6g4/credit-1366.png`) · Credit Monitoring print (`refund-reporting-o6g4/credit-monitoring.pdf`) · Historical Credit print (`refund-reporting-o6g4/credit-historical.pdf`) · Sale Remittance (`refund-reporting-o6g4/remittance-1366.png`) · Remittance confirmation (`refund-reporting-o6g4/remittance-confirmation-1366.png`) · Pending Cash Refund hold (`refund-reporting-o6g4/pending-hold-1366.png`) · Cashier Report PDF (`refund-reporting-o6g4/cashier-report.pdf`) · Daily Reading PDF (`refund-reporting-o6g4/daily-reading.pdf`) · Mixed Sales workbook (`refund-reporting-o6g4/sales-all.xlsx`) · Cash-only workbook (`refund-reporting-o6g4/sales-cash.xlsx`)

Graphify recorded 2,798 nodes, 7,968 edges, and 155 communities. The screens passed native verification at 1920×1080, 1366×768, and 1024×640. On narrow displays, the full Credit and Remittance table can be scrolled horizontally to reach the last columns while amounts and dates stay readable. Record Payment was opened in Electron and covered by backend tests.

Accounting Dashboard (`refund-reporting-o6g4/accounting-dashboard-1366.png`) · Sales Report (`refund-reporting-o6g4/sales-report-1366.png`) · Historical Credit screen (`refund-reporting-o6g4/credit-historical-screen.png`)

The reporting lab was stopped after verification. To review it again, run `start-backend.ps1` and then `start-electron.ps1` from the evidence folder without initialization. Sign in with `manager@refund.test` or `accounting@refund.test` and development password `password`. Stop this lab with its `stop-lab.ps1`. Its scripts target port 8804, its own SQLite file, and its own Electron profile.

## Readiness

Operational Refunds remain disabled by default. Cash funding and handover approval, physical Epson output and developer review remain separate from automated and native verification. O.6G.5 awaits explicit direction. Audit Logs, System Error Logs, release verification and BIR 10.30 retain their roadmap boundaries.
