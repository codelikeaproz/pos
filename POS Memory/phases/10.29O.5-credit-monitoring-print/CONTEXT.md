# Phase 10.29O.5 — Credit Monitoring Print Report

## Printed columns

O.R Number, Station, Type, Date, Customer, Credit Amount, Total Paid, Outstanding, Age, Status. The Station column is present for all roles and comes from the Order's recorded Station. Complete O.R numbers are rendered. The on-screen table also displays the recorded Station in place of Order No. Order Number search and payment workflows retain their existing behavior.

## Authorization and data

Electron fetches filtered rows from the authenticated Credit Monitoring print endpoint using the configured server address. It accepts filters and a session token from the renderer. The endpoint reuses the list's Station scope, search and monetary calculations, returns all matching rows, and derives the Station name through the original Order. Admin can print multiple Stations. Manager and Accounting receive data scoped to their Station.

## Layout

Legal Landscape (14 × 8.5 in) with a centered four-line Courier New 11 pt header and 10 pt body. The university name and report title are bold. Above the table, Station shows the authorized Station name or All Stations for Admin, and Business Period uses the applied Manila date filters, including one-sided ranges and All dates. Table headings repeat on subsequent pages. The footer shows the actual Asia/Manila print timestamp in italic Courier New 8 pt on the bottom-left and page numbering on the bottom-right. The document contains no Printed-by field.

## Verification

Full SQLite suite passed with 279 tests and 2,983 assertions. Verification exercises recorded Station after cashier transfer, Admin multi-Station, Manager and Accounting isolation, Cashier denial, Order Number search, stable financial amounts and independence from screen pagination. No migration is required.

All 17 frontend/Electron tests, TypeScript, PHP Pint, the Electron build and Git whitespace checks passed. Isolated Electron verification generated five A4 Landscape pages for Admin (106 rows), Manager (105 rows) and Accounting (105 rows). The first and last Admin pages were visually inspected for complete O.R numbers, repeated table headings, header alignment, footer position, italic Manila timestamp and page numbering. The test intercepted physical print dispatch.
