# Phase 10.29O.3 — Cashier Report Subtotal & Discount Transparency

## Status and goal

Implemented and verified. Each existing Cashier Report group shows Subtotal, Senior Discounts, and Total below its five-column table. The shared page, POS F11, and authorized Windows print document display the same backend values. Phase 10.29O.2 transaction coverage and keyboard changes were preserved in the working tree.

## Existing implementation and amounts

Previously the report displayed item rows and only the net cashier Total. Subtotal now sums the displayed historical item amounts in integer centavos. Each item amount retains its stored line and void arithmetic. Senior Discounts comes from persisted `orders.discount_amount` for the same eligible Order population. Checkout writes that field from its Senior Discount calculation. The discount aggregate runs at Order level and is independent of item joins, so multi-item Orders count once and distinct Orders with equal discounts each contribute.

The authoritative Total remains the sum of stored net Order totals less Order void amounts. The three values reconcile for valid checkout and void workflows. Checkout persists the net total after the Order discount. The void service blocks partial voids on Senior-discounted sales and the report excludes fully voided sales from both aggregations. The read-only local MySQL check found two eligible historical Orders, zero reconciliation residuals, and zero discounted partial voids. A synthetic historical inconsistency test confirms that the report displays stored values even when they do not reconcile. No balancing amount is inferred.

## Scope and rendering

Regular Cash, regular Credit / Utang, Cash MISC, and Credit MISC all contribute within the same recorded Cashier and Station boundaries. Historical prices, quantities, units, and grouping are authoritative. Subsequent repayments do not alter the item totals or the displayed discount. Admin selects the Station. Manager, Accounting, Costing, and Cashier retain their assigned-Station scope. Costing retains Cashier selection and POS F11 retains its read-only print restriction for Cashier. The shared view passes its existing authorized snapshot to printing. The document validates all three monetary fields and displays zero discounts without a minus sign.

Daily Reading changes only its on-screen date range label. It now uses the same Manila formatting as Cashier Report, including both dates for a single day, for example `Dec 8, 2026 – Dec 8, 2026`. Date filtering, printing, classifications, counts, and amounts remain unchanged. Sales Report, Dashboards, checkout, voids, and other financial write paths are unchanged. No schema or package change was needed.

## Verification

| Check | Result |
| --- | --- |
| Focused SQLite and disposable MySQL | 29 tests and 519 assertions each |
| Full Laravel Feature suite on each engine | 257 tests and 2,485 assertions, up from 255 and 2,454 |
| Frontend and Electron | 15 passed, including print payload validation, keyboard, and session isolation |
| Formatting and production build | PHP Pint, TypeScript, Electron production build, and Git whitespace checks passed |
| Graphify | 2,248 nodes, 6,301 edges, 148 communities |

The four-sale fixture still reports ₱225.04 Subtotal, ₱9.00 Senior Discounts, and ₱216.04 Total. Tests cover multiple lines, identical discounts on distinct Orders, zero discounts, discounted full void, partial void, historical values, repayments, Station isolation, and malformed print payloads. Daily Reading retains its regression fixture of 188 transactions and ₱16,339.00.

## Live Electron and known gaps

In an isolated production Electron build with disposable MySQL, the Admin report showed two Cashier groups with different discount amounts and preserved its five columns, Station selector, and date filter. Costing displayed the same summaries with an authorized print control. POS F11 matched the shared report, hid print for Cashier, and Escape restored focus and retained the active cart. Daily Reading showed the formatted dates and retained its MISC total. Mocked print dispatch verified both groups, exact amounts, and zero discounts. Physical printing and a target workstation walkthrough were not performed.

Keep the existing report permissions and financial semantics during operator acceptance. Leave Phases 10.29O.2 and 10.29O.3 uncommitted, unpushed, and undeployed for review.
