# Phase 10.29N.3 — Shared Sales Report KPI & UI Refinement

The shared Admin, Manager and Accounting Sales Report previously showed seven KPIs, including a combined Product Sales amount and payment method totals that also included MISC. It now shows five cards with mutually exclusive Sales categories.

| Card | Definition |
| --- | --- |
| Total Sales | Sum of remaining values in the filtered report, with the recorded Order count underneath. The count includes fully voided Orders. |
| Cash / Product Sale | Remaining regular Cash Product Sales. |
| Customer Receivable | Remaining regular Credit Product Sales at origination. Subsequent repayments do not reduce this historical sales metric. |
| MISC | Remaining Cash and Credit MISC amounts. |
| Sales Adjustments | Stored Senior Discounts and authorized Void Sales as separate values. |

Each sale enters one category. All monetary fields use persisted sale and void values. A fully voided Order contributes zero to net sales and stays in the historical table and count. Partial voids reduce the effective amount once. Stored discounts are already reflected in sales totals.

The existing endpoint computes summary amounts in integer cents over one filtered Order population. The table, detail and workbook retain recorded Station ownership, historical Price and financial snapshots. Report search, Manila dates, Station and Payment Method affect both the report and export; pagination affects rows shown on screen.

Admin retains the global Station selector and Station column. Manager and Accounting use the assigned Station in all reads, detail and exports. The scoped table omits the Station column. The frontend retains Export Excel for Admin and Accounting, while Manager's existing scoped API export remains authorized. Delayed responses cannot apply old totals to new filters; the existing token guard protects downloads across sessions.

The workbook retains its existing summary labels and transaction columns and adds Cash / Product Sale and Customer Receivable from the same summary as the API. Its filter and frozen header follow the transaction header after the additional summary rows.

No migrations, packages, authorization changes or financial writes. Admin/Manager and Accounting dashboards, Daily Reading, Cashier Report, Cashier POS and Costing workflows retain their existing behavior. At equivalent Station/date and filters, Daily Reading can match net amounts while counting only active transactions.

Focused SQLite and isolated MySQL each passed 71 tests and 947 assertions, including inspection of generated workbooks for totals, scoped rows, worksheet count and filter range. The full Laravel Feature suite passed 251 tests and 2,326 assertions. All 11 frontend/Electron tests, TypeScript, production build, and Pint passed. Graphify refreshed to 2,206 nodes, 6,189 edges, and 138 communities.

Manual Electron review and interactive Excel verification remain pending. Phase 10.29O stays on hold until stakeholder review.
