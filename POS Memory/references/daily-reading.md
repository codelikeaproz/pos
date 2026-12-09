# Daily Reading

The report now supports Today, This Week (Monday through Manila today), This Month (month to date), and Custom (inclusive From and To). Changing a period or Station loads the report automatically. Printing uses the displayed period and totals. The API accepts `from` and `to` alongside the existing single-`date` request format as separate options.

Daily Reading summarizes one Station across the selected Manila date range. Admin supplies a Station. Manager and Costing use their assigned Station and receive HTTP 409 when none is assigned. They can refresh and print the displayed Station report.

Each Order counts once. Classify MISC first, across both Cash and Credit. Regular Cash goes to Cash / Product Sale. Regular Credit goes to Customer Receivable as originated sales. Credit collections and remittance state do not affect the report.

Net amounts use the stored final Order amount after discount and subtract recorded item void amounts once through the shared effective-amount expression. The displayed categories add the stored discount back to the eligible net amounts. Subtotal sums those categories. The Senior Discounts row counts qualifying Orders and deducts their stored discount once to reconcile to the existing net TOTAL. Fully voided orders contribute neither count nor amount. Partial voids remain in the original category. Later voids change the live report for the original sale date. Historical Station, amounts, and discount snapshots remain authoritative.

The report is read-only and returns all categories for zero activity. Unsupported transaction fields produce a readable conflict. Print Daily Reading uses the displayed response, including zero activity. Refresh is explicit. Business date comes from the report and the Manila print timestamp is generated separately in Electron Main. See [[references/printing]].

## Phase 10.29O.6

Daily Reading presents pre-discount amounts after applicable voids, Subtotal, the count and amount of stored Senior Discounts, and the unchanged net TOTAL. Daily Reading, Cashier Report, Credit Monitoring and POS receipts share a Manila timestamp and actual page numbering in Courier New. See [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]].
