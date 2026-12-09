# Daily Reading

The report now supports Today, This Week (Monday through Manila today), This Month (month to date), and Custom (inclusive From and To). Changing a period or Station loads the report automatically. Printing uses the displayed period and totals. The API accepts `from` and `to` alongside the existing single-`date` request format as separate options.

Daily Reading summarizes one Station across the selected Manila date range. Admin supplies a Station. Manager and Costing use their assigned Station and receive HTTP 409 when none is assigned. They can refresh and print the displayed Station report.

Each Order counts once. Classify MISC first, across both Cash and Credit. Regular Cash goes to Cash / Product Sale. Regular Credit goes to Customer Receivable as originated sales. Credit collections and remittance state do not affect the report.

Amounts use the stored final Order amount after discount and subtract recorded item void amounts once through the shared effective-amount expression. Fully voided orders contribute neither count nor amount. Partial voids remain in the original category. Later voids change the live report for the original sale date. Historical Station, amounts, and discount snapshots remain authoritative.

The report is read-only and returns all categories for zero activity. Unsupported transaction fields produce a readable conflict. Print Daily Reading uses the displayed response, including zero activity. Refresh is explicit. Business date comes from the report and the Manila print timestamp is generated separately in Electron Main. See [[references/printing]].
