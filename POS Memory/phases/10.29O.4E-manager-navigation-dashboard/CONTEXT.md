# Phase 10.29O.4E — Manager Navigation & Dashboard Reconciliation

## Status and baseline

Implemented on the O.4A–O.4D working tree. The phase completes shared Manager workspace navigation and Station reporting. Manager keeps the persisted role and Station scope.

## Sidebar and route authorization

| Group | Modules |
| --- | --- |
| Main | Dashboard, POS |
| Inventory & Operations | Product Management, Station Inventory, Price, Production, Spoilage |
| Sales & Transactions | Credit Monitoring, O.R Transactions, MISC Orders, Sale Remittance |
| Reports | Sales Report, Daily Reading, Cashier Report |
| Customers | Customer Management |
| Staff | User Management |

The sidebar and route guards share role definitions. Notifications remain in the header and personal history. Daily Reading data and Print are available for assigned-Station Manager and Costing. Admin chooses the Station. Station options remain Admin-only. A missing assignment returns 409 and the desktop shows the assignment error. Station Management and the Accounting Dashboard remain protected from Manager access.

## Dashboard and operations

The Manager’s four sales cards remain Today’s Sales, Cash / Product Sale, Customer Receivable, and MISC. Its four operational cards are Unremitted Cash, Stock Alerts, Active Cashiers, and Pending Production. Pending Production counts Station records awaiting confirmation across all Production Dates. It uses the same compatibility mapping as the Admin Dashboard. Active Cashiers counts enabled Cashier accounts in the Manager’s Station. Admin has seven Dashboard cards and Accounting has four. The Manager’s Today’s Sales table supports search, payment filter, pagination, and the existing historical details.

Product requests and eligible peer approval, Station Price history and writes, own Production draft actions, peer confirmation, Credit repayment, Customer Management, and the four subordinate User roles continue through their shared pages. Manager Production opens to Pending Confirmation and keeps Draft and All statuses available.

## Daily Reading and printing

The existing report supports Manila Today, This Week, This Month, and Custom dates, with a Refresh button. The screen and print document show both dates even when the report covers a single day. The report uses existing net sales and the same four displayed rows, including Total. It uses recorded Station and excludes repayments from sales. Manager Print uses the current scoped response and identifies the actual signed-in operator. Manager Cashier Report retains the five-column layout, Subtotal, Senior Discounts, and Total. Its existing print action and Sales Report Excel export use the Station scope.

## Production and customer rules

The current Production requirements and code both require exactly one active positive Station Price per confirmed item. O.4E preserves that rule, Product readiness, quantity and variance checks, and inventory posting from actual confirmed quantities. Customer Management shows Station outstanding, while the POS picker continues to show global available credit.

## Session isolation and database

Workspace UI state is keyed by account, role and Station. Report requests are canceled on scope change and printing checks the displayed period and scope. This read-only phase uses the existing tables and does not need a migration. Existing financial writes and notification recipients retain their current behavior.

## Verification

- Focused Dashboard, Daily Reading and Manager Station checks passed with 16 tests and 223 assertions per engine.
- Full Feature suites passed with 271 tests and 2,832 assertions each on SQLite and isolated MariaDB.
- The Dashboard test produced 4 and 7 pending records for the two Managers and 11 for Admin across both Stations. Drafts, final records, and extra Product lines did not affect the count.
- Daily Reading reproduced the fixture of 188 transactions and ₱16,339.00 for Manager, Costing, and Admin at the same Station. Station authorization, Manila boundaries, discounts, and voids passed.
- All 15 frontend and Electron tests, TypeScript, Electron build, Pint, and git diff --check passed.
- Graphify rebuilt 3,127 nodes, 7,596 edges, and 175 communities.

## Live Electron and responsive verification

Used disposable accounts and an isolated SQLite API in native Electron. Resized the actual window to 1920×1080 and 1366×768, where each Dashboard row had four cards, and 1024×640, where both rows wrapped to two columns without clipping KPI values. At the smaller size, checked the User form dialog and Daily Reading print control.

Verified Manager A’s 16 modules and eight cards, Admin’s seven cards, Manager dashboard search, the Product and Price actions, Production pending and own-draft views, Credit Monitoring and Customer Management, and the four User role options. Verified historical date selection and refresh, the displayed Station and totals, and intercepted the Daily Reading and Cashier Report documents at the native print boundary. The Daily Reading document matched the Station, two dates, counts, total, and active Manager name. The capture intercepted the printer call and returned cancellation. No physical printer output was tested.

Signed out and switched across the six roles. Manager B saw its own pending count and Daily Reading context. An unassigned Manager saw the Station assignment message with Profile and Logout available. Accounting and Cashier were denied the Daily Reading direct route. Cashier F11 kept its read-only report without a print action.

The phase introduces no financial write-path changes. The earlier MariaDB concurrency probes were not rerun.

## Unresolved policy and next phase

Global Product edits and direct approved creation, Product self-approval, Production self-confirmation and draft takeover, global Customer credit-limit changes, and broader notification policy require separate decisions. BIR 10.30 remains on hold. Next is O.4F — Manager Authority & Security Verification.
