# Phase 10.29N.2 — Admin & Manager Dashboard Refinement

## Shared dashboard

The shared React page and `GET /api/dashboard` now present seven cards per role. The previous ten-card layout used gross regular sales and displayed separate cards for transactions, voids and each stock alert.

| Section | Admin | Manager |
| --- | --- | --- |
| Sales Overview | Today’s Sales with active Order count, Cash / Product Sale, Customer Receivable, MISC | Same four cards with assigned-Station scope |
| Operational Attention | Unremitted Cash, Stock Alerts, Pending Production | Unremitted Cash, Stock Alerts, Active Cashiers |

## Financial and operational rules

- The Manila-date dashboard uses each Order's effective amount after discounts and voids. Both Cash and Credit MISC belong only to MISC. Cash and Customer Receivable cards cover regular sales. Customer repayments do not change the historical amount. Fully voided Orders are excluded from active counts and values, and partial voids contribute once at their remaining value.
- Unremitted Cash shares the same all-date pending Cash scope as Accounting and uses the existing remittance history eligibility rules. It includes Cash MISC and subtracts partial voids.
- Low Stock counts positive `station_items.quantity` at or below the existing Product reorder point. Out of Stock counts balances at or below zero. Counts represent Station/Product balances within scope, including separate balances for the same Product across Stations. No new approval, activity, or price eligibility criterion was added to the existing inventory alert population.
- Pending Production counts submitted records in the current or compatible legacy pending status, across all dates. Manager does not receive this field. Active Cashiers counts enabled accounts with the Cashier role at the Manager's Station, including Cashiers without any current sales.
- Admin may select one Station or All Stations. Manager parameters cannot override the assigned Station. Missing Manager assignment fails with HTTP 409. No role authority or schema changes were introduced.

## Table and report boundaries

Today's Sales keeps regular sale history, including fully voided Orders. Its count is labeled separately from the active KPI count. The existing Payment Method filter, page sizes, historical detail, and Admin Station column remain. Manager's table omits the redundant Station column. The order number cell displays void status where relevant, and fully voided Orders show remittance as not applicable. Station switching clears stale results before showing the next Station's values.

Daily Reading, Sales Report and Cashier Report keep their own endpoints and calculations. The reconciliation fixture verifies Dashboard and Daily Reading agree for equivalent populations. Accounting keeps its four-card layout, and Cashier Home and POS retain their existing flow. Financial writes are unchanged.

## Status and next phase

Focused SQLite and isolated MySQL each passed 70 tests and 968 assertions. The full Laravel Feature suite passed 249 tests and 2,267 assertions. Pint, TypeScript, the Electron production build, and all 11 existing frontend/Electron tests passed. Graphify refreshed to 2,201 nodes, 6,176 edges, and 136 communities.

Live Electron review of the role-specific layout and Station switching is pending. Phase 10.29O remains on hold pending Dashboard or role-workspace feedback.
