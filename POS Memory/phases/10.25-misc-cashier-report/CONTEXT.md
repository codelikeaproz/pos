# Phase 10.25 — MISC Payment and Cashier Report

Status: **Complete and stakeholder-accepted after manual logic testing on 2026-11-23.** Physical printer/hardware validation remains separate.

## Delivered

- POS F8 opens required MISC audit details without clearing the current item cart; POS F11 opens the current-Station Cashier Report.
- Applying F8 classifies the current checkout as `MISC`. Reference Number, Organization/Payer, and Description are required; amount comes from the cart.
- MISC reuses normal Cash or Credit / Utang checkout, optional Senior discount, authoritative Prices, Order/Item snapshots, Station/cashier snapshots, stock deduction, Inventory Movements, shared O.R sequence, receipt preview, and printing.
- Admin/Accounting receive read-only MISC Order history; MISC creation exists only in POS checkout. History supports server-side pagination with selectable 10, 20, 50, or 100 rows per page.
- Cash MISC appears in Sale Remittance with a MISC label. Credit MISC requires a Customer and contributes to Credit Monitoring, Credit Limit usage, and immutable payments.
- Cashier Report renders every matching cashier in one continuous report without cashier pagination. Each cashier has a table with Item Code, Item Name, net Qty with Unit, historical Price, net Amount, and actual Product Total.
- Summary KPI columns, View actions, detail modals, Order lists, payment-method breakdowns, and MISC rows/totals were removed by stakeholder refinement.
- Admin/Accounting receive a Station-selectable report page; Cashier access remains within POS and server-scoped.
- Sales Report/export shows Product Sales and MISC separately, while Total Sales combines their final amounts after voids. Cash Sales and Gross/Net duplicate labels are removed; Credit / Utang remains visible.

## Formula and boundaries

Cash and Credit / Utang regular Sales both contribute to the cashier Product Total. Voids reduce Item quantity/amount and the Total. Order-level Senior discounts reduce the Total but are not allocated across Item rows, so the Total may be lower than the visible Item Amount sum. MISC is excluded from Cashier Report and Dashboard Product Sales, but is shown separately in Sales Report/export and contributes to Total Sales; its items still reduce Station inventory.

## Schema ownership

`orders.transaction_type` defaults to `SALE`; nullable `misc_reference_number`, `misc_payer_name`, and `misc_description` live directly in the existing Orders create migration. The standalone `misc_collections` table is removed from the clean development schema. No forward alter migration is used.

## Deferred

MISC void/reversal/refund, Cashier Report Excel/PDF/CSV export, formal report printing, charts, and comparative analytics.

## Verification

- Clean MySQL migration/reseed completed; all 21 migrations ran, the obsolete MISC table was absent, and development login accounts were restored.
- Latest full Laravel regression passed after the transaction-access and batch-void follow-ups: **201 tests / 1,714 assertions**.
- Pint, frontend TypeScript checking, and the Electron production build passed.
- Automated coverage verifies Order-owned MISC schema, required audit details, shared O.R numbering, stock deduction, Cash remittance labeling, Credit debt monitoring, separate Sales Report classification, Cashier Report exclusion/grouping, and Station snapshots.
- Graphify was refreshed after the implementation. Stakeholder manual logic testing passed; physical receipt-printer validation remains pending.

## Remaining hardware and release work

- Validate physical receipt-printer and cash-drawer behavior on the target hardware.
- Commit and push the completed Phase 10.24/10.25 working tree when explicitly requested.

Related: [[../../Rules]], [[../../Architecture]], [[../../Requirement]], [[../../PRD]], [[../../Database Schema]], [[../../HandOff]], [[../../references/accounting]], [[../../references/reporting]], and [[../../references/deferred]].
