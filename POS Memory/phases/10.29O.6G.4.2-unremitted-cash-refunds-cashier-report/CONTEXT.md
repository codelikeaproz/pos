# Phase 10.29O.6G.4.2 — Unremitted Cash Refunds and Cashier Report

## Sales Report Excel export refinement

The standard workbook has two tabs, **Sales Report** and **Refund Transactions**. The summary shows Cash / Product Sale, Customer Receivable, MISC, Sales Before Refunds, Senior Discounts, Void Sales, Refunds with count, and Total Net Sales with recorded transaction count. The export retains Manila period, Station, payment method, applied search, and generation time. Currency cells remain numeric. Discounts and voids are already reflected in Sales Before Refunds. Economic Refunds are deducted once in Total Net Sales and can result in a negative net for a Refund-only period.

The Sales Transactions columns are Date & Time, Order No., Type, Customer, MOP, Station, Cashier, Discount, Status, Void, and Sales Amount. The total line reconciles sales before Refunds, discounts, and voids. The Refund Transactions columns are Refund No., Original O.R., Date & Time, Type, Station, Original Cashier, Processed By, Reason, Refund Amount, Status, Confirmed By, and Date Confirmed. It ends with a single Refund count and amount. Completed handovers are visible only if confirmed before the report's exclusive cutoff. Pending rows leave confirmation details blank. Historical debt reductions and Accounting-funded payouts remain included and get a settlement note in Status where applicable. The standard workbook drops the technical payout worksheet and handover/funding columns. Authorized history and the underlying calculations remain available.

The original `report121.xlsx` contained `â‚±` in its format definition and `â€“` in its period cell. The exporter already passed those corrupted literals to OpenSpout. The fix uses the quoted Unicode peso symbol, an ASCII hyphen, and plain ellipses in the page's loading and export messages. Electron still downloads the file as a binary blob. OpenSpout's installed SheetView serializer writes the invalid `showZeroes` attribute when an explicit view is supplied. The export uses the library's default view to omit that attribute. AutoFilters remain, and printed worksheets are configured for legal landscape with a one-page width.

Lab evidence is in `pos-o6g42-ui-verification/sales-export-o6g42-3579fd49`. The actual Electron download is `sales-report.xlsx`. Microsoft Excel 16.0 build 20625 opened it in normal read-only mode and rendered both sheets with complete numeric values, readable timestamps, and no repair prompt. OpenSpout regression tests also read the workbook and verify valid XML, numeric styles, scope, and formula-safe strings. The fixture matched 16 recorded transactions and three Refunds, with ₱6,675.00 before Refunds, ₱600.00 in Refunds, and ₱6,075.00 net. The clean lab data was preserved. The separate automated fixtures verify empty, historical, and earlier period cutoff cases. Developer manual acceptance is pending.

Full SQLite regression passed 320 tests with 3,929 assertions. The disposable MySQL 8.0.46 container passed 319 tests with 3,924 assertions and skipped the SQLite-specific legacy item collision fixture. All 42 frontend tests, TypeScript, the Electron production build, Pint, and the Git whitespace check passed.

## Reporting and print layout closeout

The developer accepted the final report print layout on December 15, 2026. Credit Monitoring, Daily Reading, and Cashier Report share a left-aligned 28 mm CMU logo from `frontend/public/cmulogo.png` and three 12 pt Arial lines, with the university name in bold. A 0.5 px light gray rule sits 1.5 px below the heading. The TIN and report title are centered. Station and Business Period are left-aligned. The closing dashed rule and italic *Nothing Follows* appear once after each report's content. Manila print timestamps and pagination remain in the page footer.

The full Cashier Report offers All Cashiers or one cashier within the authorized Station and period. The print uses the same selected cashier groups as the screen. The Admin Dashboard now shows Void Sales for the selected Station or All Stations. It includes full and partial voids on orders from the current Manila business date and reconciles with the existing net sales calculation.

Latest verification passed 319 backend tests with 3,902 assertions, 42 frontend tests, TypeScript, and the Electron production build. The print lab ran all three native print buttons. Each captured PDF verified the 28 mm logo and 1.5 px gap, and the selected-cashier print contained only that cashier. The lab captured PDFs without dispatching a physical print job. The rebuilt manual app uses the disposable two-cashier lab database via `http://127.0.0.1:8806`. The latest lab evidence is under `pos-o6g42-ui-verification/cashier-print-bd2fa75c/logo-spacing-lab-1692cafa`.

This acceptance covers the report print presentation. O.6G.5 and operational activation await separate direction.

## Date filter follow-up

Credit Monitoring, O.R. Transactions, MISC Orders, Sale Remittance, Production, Spoilage, Transaction History, and POS F6/F7 show the count beside the selected or matching date range. All Dates uses the server’s earliest and latest authorized matching dates before pagination. Custom retains its selected dates, and individual transactions show their recorded time. Sales Report, Cashier Report, and Daily Reading use the same on-screen range format.

The sidebar lists default to This Month. The selected range remains visible for empty lists, and reports show the date before results or Station selection. Month abbreviations are uppercase in on-screen period summaries.

## Business rule

New Refunds require an eligible unremitted regular Cash or Cash MISC Order. Full and partial Refunds, repeated partial Refunds, eligible partial Voids, Senior Discount allocation, and optional zero-default restock retain their rules. Review and posting use the original Order’s unremitted Cash. The server rejects client funding overrides. Recorded payouts still require separate authorized cash handover.

This supersedes the previous isolated workflow for new Accounting-funded Refunds after remittance. Completed remittance shows “This transaction has already been remitted. Refunds are only allowed before remittance.” The posting transaction rechecks this boundary after locking the Order. A signed review cannot bypass it.

## Historical compatibility

No schema, migration, backfill, or package change. Preserve historical funding codes, actors, original remittances, receipts, restocks, Credit adjustments, and reporting. An authorized exact replay can recover a historical Refund while new posting is disabled. Historical Accounting-funded payout confirmation retains its independent gate. Operators continue to find unresolved historical obligations in authorized Refund History and the pending payout queue.

## Cashier Report

The shared page and POS F11 keep the original Cashier’s item table and the Subtotal, Senior Discounts, Sales Before Refunds, Refunds with count, and Total summary. Electron prints the same summary. A Refund-only period retains its negative total. Detailed attribution stays in authorized Refund History, O.R./MISC detail, Sales Report, and existing Excel exports.

## Additional Sales Report and Sale Remittance refinement

The developer requested less detail inside routine cells. The on-screen Sales Report shows **Refund Transactions** with Refund No., Original O.R., Date, Station, Cashier, Processed By, Refund Amount, and Status. Each row reports the recorded Station within the existing authorized scope. Completed means a cash handover was confirmed at the report cutoff. Pending means confirmation was still outstanding then. Historical debt-only Refunds show No Cash Payout. Records with an unrecorded payout show Needs Review. Total Refunds comes from the same complete filtered economic amount used in the Sales Report summary, independently of the page. Authorized Refund History preserves detailed payout and actor information.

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

## Sales Report KPIs and primary actions

Sales Report uses eight cards in this order: Total Net Sales, Cash / Product Sale, Customer Receivable, MISC, Sales Before Refunds, Senior Discounts, Void Sales, and Refunds. The four-column layout responds to available workspace width and becomes two columns at 1024 pixels. The Sales Adjustments container and its repeated amounts were removed. The report uses its authoritative period totals, including a negative result for a Refund-only period. Sales Before Refunds already reflects discounts and voids. Recorded Credit sales are separate from outstanding debt. Excel keeps its spreadsheet icon, authorization, filter scope, and workbook structure, with the shared CMU primary styling.

The O.R. header shows Pending Refunds with a positive-only yellow indicator. It reads the unsearched pagination total from the existing Station-authorized pending payout endpoint. History and queue search and pagination do not change the indicator. Posting and confirmed handover, returning from details or history, Station changes, and session changes refresh the count. Obsolete responses are discarded. The Refund ledger, Sales and Refund Transactions tables, remittance rules, and all backend contracts retain their behavior.

Verification passed with 38 frontend/Electron tests, 58 targeted SQLite Laravel tests (1,240 assertions), TypeScript, and the Electron production build. Native Electron verified the grid at 1920×1080, 1366×768, and 1024×640. The disposable fixture demonstrated badge updates after recording and confirming the same pending obligation, and no Main Gate count in an Annex Manager session. The exported workbook reconciled the original disposable fixture amounts of ₱6,350.00 before Refunds, ₱50.00 in Refunds, and ₱6,300.00 net. The earlier clean fixture was unavailable on this machine. The separate verification database is pos-refund-ui-c25243efd67e41eeab7c56fea2a03ee3.sqlite at http://127.0.0.1:8804. No operational database was used. O.6G.5 still awaits manual acceptance.

O.R. and Sales order details, Credit Payment History, Record Credit Payment, and Refund dialogs share the same borderless transaction metadata layout at the top. The Refunds section below order details retains its boxed financial breakdown and cell dividers. Order, Credit and Refund states use uppercase badges in the details and related tables. COMPLETE refund handover and COMPLETED sale are green. Pending and partial states keep their warning tones. This is a display-only refinement.
