# Reporting Context

## Read

- [[Architecture]], [[Rules]], and [[Database Schema]] for the relevant report sections
- [[phases/10.22A-sales-report/Phase 10.22A Sales Report Context|Phase 10.22A context]]
- [[phases/10.22B-monthly-inventory/Phase 10.22B Monthly Inventory Context|Phase 10.22B context]]
- Current report controllers, pages, migrations, and tests

## Stable invariants

- Manager reports ignore client Station selection and use the authenticated Manager's Station. Delivery sent/received/variance history is separate from Sales reporting.

- Sales Report amounts and discounts come from persisted `orders` and `order_items`; Void amounts come from persisted void audit rows. Never infer them from current Prices.
- The Sales Report separates `Product Sales` and `MISC`, while `Total Sales` is their combined final amount after voids. Transaction rows use Type, Void, and Amount; redundant Gross and Net labels are not shown.
- Do not display a Cash Sales summary KPI/export row. Retain Credit / Utang, and use the Payment Method filter or transaction MOP for Cash-only review.
- Customer-facing and administrative views avoid Gross/Net terminology: normal transactions show `Total` or `Amount`, while a transaction with void activity shows `Original Total`, `Voided`, and `Final Total`.
- Monthly End Inventory comes from a frozen Station inventory snapshot plus manual Physical Counts.
- Reconciliation adds audit metadata and an Inventory Movement reference to a finalized discrepancy while preserving every report snapshot field.
- Monthly variance is Physical Count minus System Count: negative Short, zero Match, positive Over, null Uncounted.
- Sales Reports and Monthly End Inventory are separate read/reporting domains and must not mutate each other.
- Excel export is Admin-only and read-only. Sales exports reuse the screen filters and include all matches; finalized Monthly End exports use frozen snapshots and reconciliation audit fields.
- Sales export iterates matching Orders in bounded chunks instead of materializing the full history in PHP memory.
- Credit payments are collections against existing sales and never increase Sales Report revenue; Accounting collection KPIs read `credit_payments` separately.
- MISC Orders are shown through separate read-only history and Accounting KPIs and are included as a separately identified category in Sales Report/export. They remain excluded from Dashboard Product Sales and Cashier Report. Their item quantities still reduce Station inventory through normal sale movements.
- Phase 10.25 Cashier Report is Station-scoped and Manila-period-aware. It renders one table per historical cashier using persisted regular-Sale Order Item snapshots and void rows. Cash and Credit / Utang regular Sales are included; MISC is excluded.
- Item rows show net quantity/amount after voids and retain the historical Unit Price. The cashier Total uses actual net Product Sales after Order discounts, which are not allocated across individual Item rows.
- PDF, CSV, formal report printing, advanced charts, and comparative analytics remain deferred.
