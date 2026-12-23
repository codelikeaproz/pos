# Reporting Context

The O.6G.5 Cash-only Refund acceptance lab reconciles Sales Report, Daily Reading and Cashier Report at ₱6,075.00 net. Microsoft Excel reopened the current two-sheet workbook. See [[phases/10.29O.6G.5-cash-refund-final-acceptance/CONTEXT|Phase 10.29O.6G.5]].

Sales Report uses a shared Dashboard-style KPI card layout. The first row is Total Net Sales, Cash / Product Sale, Customer Receivable, and MISC. The second row is Sales Before Refunds, Senior Discounts, Void Sales, and Refunds. The amounts and counts use the existing report response. Export Excel uses the standard primary action with a spreadsheet icon and exports those same figures to two tabs, Sales Report and Refund Transactions.

Admin and Manager Sales Overview displays Today’s Net Sales and separate Refunds Posted Today and Sales Before Refunds cards. The amounts retain their current Manila date basis and Station authorization.

Today’s Refunds on the Admin and Manager Dashboard lists Refunds by Manila posting date, newest first, 10 records per page. Admin Station selection scopes the table and returns it to page one. Managers see their assigned Station. Refund pagination is independent of Today’s Sales pagination and filters, and the Refund KPI covers all matching pages.

Total Net Sales uses the same economic measure on screen and in Excel. Technical cash timing and historical debt totals remain available in authorized Refund details and reconciliation records.

[[phases/10.29O.6G.4-cash-only-refund-reporting-reconciliation/CONTEXT|Phase 10.29O.6G.4]] retains economic Refund posting-date reporting and payout confirmation-date reporting. Cash-only Sales workbooks omit the debt reduction column.

In the current Sales Report, Refund Transactions shows the original O.R., Manila posting date, recorded Station and Cashier, processor, amount, and a concise period-end status. Total Refunds uses the complete filtered economic amount. The routine Cashier Report shows the original Cashier and summarized deductions. Authorized Refund details and the Sales Excel workbook preserve detailed attribution and payout information.

Phase 10.29O.4E adds Pending Production as the Manager Dashboard’s eighth card and preserves Active Cashiers. Pending Production counts assigned-Station records awaiting confirmation across all Production Dates. The Manager can search today’s regular sale history and export the existing scoped Sales Report. Daily Reading reuses the same Station totals for Manager, Costing, and authorized Admin selection.

The current Admin and Manager Sales Overview follows [[phases/10.29O.6G.4.1-financial-ui-simplification-lab-reset/CONTEXT|O.6G.4.1]]. Refunds Today follows the Manila posting date. Sales Before Refunds already reflects Discounts and Voids. Senior Discounts is a separate KPI and does not reduce Today’s Net Sales again. The Admin Station selector scopes all these measures. Managers see their assigned Station.

Phase 10.29O.4D counts Manager Credit Payments in Accounting collections for the original Order’s Station. Cashier Report, Sales Report, Daily Reading and Manager Today’s Sales continue to use the original eligible sales. Cash Sale Remittance uses eligible Cash Product and MISC Orders.

Accounting Sales Report and Excel exports use the authenticated Station for metadata, totals, and rows. Cashier Report uses the recorded Order Station, including Orders from cashiers transferred afterward.

Admin and Manager Dashboard cards reconcile with Daily Reading for the same Station and Manila date. They include eligible Cash and Credit MISC in the MISC card only. The Dashboard table retains regular sale history including fully voided rows, with a separate row count and table-only Payment Method filter. Sales Report and Cashier Report retain their own existing populations.

The Admin and Manager Dashboards show Void Sales for amounts removed by full and partial voids on orders from the current Manila business date. Admin uses the selected Station or All Stations. Manager always uses the assigned Station. Accounting's six KPIs use the same card styling as the other Dashboards.

## Read

- [[Architecture]], [[Rules]], and [[Database Schema]] for the relevant report sections
- [[phases/10.22A-sales-report/Phase 10.22A Sales Report Context|Phase 10.22A context]]
- [[phases/10.27-monthly-end-removal/CONTEXT|Phase 10.27 context]]
- [[phases/10.22B-monthly-inventory/Phase 10.22B Monthly Inventory Context|Phase 10.22B historical context]]
- Current report controllers, pages, migrations, and tests

## Stable invariants

- Manager reports ignore client Station selection and use the authenticated Manager's Station. Delivery sent/received/variance history is separate from Sales reporting.

- Sales Report amounts and discounts come from persisted `orders` and `order_items`; Void amounts come from persisted void audit rows. Never infer them from current Prices.
- The Sales Report separates `Product Sales` and `MISC`, while `Total Sales` is their combined final amount after voids. Transaction rows use Type, Void, and Amount; redundant Gross and Net labels are not shown.
- Sales Report shows regular Cash Product Sales and regular Credit Product Sales as exclusive categories alongside MISC. The workbook retains the existing combined Product Sales and Credit / Utang rows and adds the explicit Cash / Product Sale and Customer Receivable rows.
- Total Sales includes a historical count of all filtered Orders, including fully voided rows with zero remaining value. Sales Adjustments presents stored Senior Discounts and Void Sales separately. Totals already reflect those adjustments.
- Date, Station, Payment Method and search filters affect the summary, table and Excel export. Pagination affects the displayed table page. Admin sees the Station column; Manager and Accounting use their authenticated Station without that extra column.
- Customer-facing and administrative views avoid Gross/Net terminology: normal transactions show `Total` or `Amount`, while a transaction with void activity shows `Original Total`, `Voided`, and `Final Total`.
- Monthly End Inventory, reconciliation, their Excel export, and their table-creation migration are removed and stakeholder-deferred.
- Sales Report remains independent, read-only, and active. Its Excel export reuses the screen filters and includes all matches.
- Sales export iterates matching Orders in bounded chunks instead of materializing the full history in PHP memory.
- The workbook uses numeric peso values, Manila Excel datetime cells, and a Sales Before Refunds table total. Its Refund tab presents posting-date activity and confirmation status as of the selected period end, with settlement context for applicable historical records. Payout reconciliation and handover evidence remain in their existing authorized records.
- Credit payments are collections against existing sales and never increase Sales Report revenue; Accounting collection KPIs read `credit_payments` separately.
- MISC Orders have separate read-only history and retain their distinct category in Sales Report/export and Daily Reading. Dashboard Product Sales excludes MISC. Cashier Report includes its actual item lines. Inventory quantity continues to reflect the original sale movements.
- Cashier Report is Station-scoped and Manila-period-aware. It renders one table per historical Cashier using Order Item snapshots and void rows from regular and MISC Cash and Credit / Utang sales.
- The full Cashier Report opens on All Cashiers. Admin, Manager, Accounting, and Costing can select a single cashier to display and print that cashier’s report. Choices come from active cashiers at the authorized Station and cashiers with qualifying historical activity there for the selected period.
- Item rows retain the historical Unit Price and subtract recorded void quantities and amounts from stored line values. Each cashier group shows the sum of displayed amounts as Subtotal, the stored Senior Discounts counted once per eligible Order, and the existing net Total. Order-level discounts remain separate from item rows.
- PDF, CSV, formal report printing, advanced charts, and comparative analytics remain deferred.
# Daily Reading reconciliation

See [[references/daily-reading]] for the separate Station/day report. For the same eligible orders, net amounts reconcile with Sales Report. Sales Report counts fully voided orders in its transaction population. Daily Reading excludes them.

## Phase 10.29O.6

Daily Reading presents pre-discount amounts after applicable voids, Subtotal, the count and amount of stored Senior Discounts, and the unchanged net TOTAL. Daily Reading, Cashier Report, Credit Monitoring and POS receipts share a Manila timestamp and actual page numbering in Courier New. See [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]].

Credit Monitoring, Daily Reading, and Cashier Report print the supplied CMU logo at 28 mm wide on the left beside three lines in 12 pt Arial identifying the Republic of the Philippines, Central Mindanao University in bold, and Musuan, Maramag, Bukidnon. A light gray 0.5 px rule sits 1.5 px below this heading, above the centered TIN 621-400-00 and report title. Station and Business Period appear below, aligned left.

Those three printed reports end with a dashed rule and one centered, italic “Nothing Follows” below the final content.

Credit Monitoring, O.R. Transactions, MISC Orders, Sale Remittance, Production, and Spoilage default to This Month so the selected bounds are visible even for empty lists. Transaction History and POS F6/F7 default to All Dates. Today, Yesterday, This Week, and This Month use Manila dates, with Monday as the start of the week. Custom reveals From and To. Sales Report, Cashier Report, and Daily Reading retain their default periods and show the selected dates before report data loads. Spoilage filters use the stored incident date and preserve Station scope.

List summaries show the record count on the left and the period on the right. On-screen period dates use uppercase month abbreviations, for example DEC 1, 2026 to DEC 8, 2026. All Dates shows the earliest and latest Manila dates across matching records in the authorized scope, independent of pagination. With no matches the summary shows All Dates. A dated filter shows its selected bounds even when there are no matches. Production uses the recorded Production Date or the Manila delivery date for legacy records. Individual transaction rows continue to show their recorded time.

Sales Report Refund Transactions and Dashboard Today’s Refunds use independent page and row-size controls. Refund totals and counts reflect the full applicable filter or Manila day.
