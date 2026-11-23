# Phase 10.24 — POS Transaction Controls and Legacy Workflow Refinement

Status: **Complete and stakeholder-accepted after manual logic testing on 2026-11-23.** Physical printer/hardware validation remains separate.

## Delivered

- Permanent Non-VAT checkout; active Tax Configuration routes/UI retired while legacy rows/snapshots remain historical.
- One Senior name and ID per discounted Order, regardless of the entered `senior_count`. Customer/Senior counts are independent positive whole numbers, so Senior count may exceed Customer count and drives the formula; discount is capped at Subtotal. The UI uses the count/preview modal as step one and one Senior Name/ID form as step two.
- Admin/Cashier full and partial Item voids with reasons, locks, immutable audit rows, exact stock restoration, and `VOID` Inventory Movements.
- Void guards for Credit payments, Cash remittance, repeated/excessive quantities, and partial Senior-discounted Orders.
- Nullable unique Item `pos_shortcut`, Product form support, Enter-confirmed POS `shortcut*quantity`, bare-shortcut quantity-one entry, exact/sole-result keyboard entry, and Alt+Z directory. `1*3` adds quantity 3 of shortcut 1. The POS results table omits the pointer-oriented Add icon.
- Historical Phase 10.24 originally introduced separate Cash-only MISC collections. Phase 10.25 supersedes that implementation with item-based MISC Orders using normal checkout and stock deduction.
- Straightforward transaction totals: normal records show `Total` or `Amount`; voided records show `Original Total`, `Voided`, and `Final Total`; MISC remains separately identified.
- Partial Item voiding uses a checklist with editable quantities. One batch request validates and restores every selected Item atomically under a shared reason; full transaction void remains separate.
- Alt+Z displays Shortcut, Item Name, Item Code, Unit, Price, and Available in separate columns; the stock warning does not wrap inside its cell.
- Cashier F6/F7 history, detail, and void access are limited to Orders owned by the authenticated Cashier at the assigned Station. Admin POS access retains the whole current-Station view.
- F6 O.R details remain read-only; F7 alone presents full and checklist-based Item void controls. Compact rows align editable Void Qty inputs and the `Void Items` action under the quantity column.
- F6/F7 use a dedicated wide modal that retains the existing table text size, keeps values on one line without horizontal scrolling, and ellipsizes exceptional long values.
- Successful F7 voids refresh Available Items immediately so restored Station stock appears without reloading Electron. The unfinished cart, active search, and current page remain intact.
- The Senior Discount preview uses large aligned Initial Price and Discount rows, then separates and emphasizes Final Total. Formula, validation, and the second-step Senior identity form are unchanged.

## Schema ownership

Phase 10.24 uses the clean development migration history: Item/Order columns live in their original create migrations and void rows are created with Order Items. Phase 10.25 later removed the standalone MISC table and placed MISC classification/audit fields on Orders. No Phase 10.24/10.25 alter migration remains.

## Explicitly deferred

Refund payout, void reversal, MISC void/reversal, Credit-payment reversal, and Senior partial-void discount redistribution.

## Verification

- `php artisan migrate:fresh --seed --force` — pass
- Latest full Laravel regression — **201 tests, 1,714 assertions pass**
- `npm run typecheck` — pass
- `npm run build` — pass
- Laravel Pint — pass after formatting
- Stakeholder manual POS logic workflow — pass
- Physical printer/hardware workflow — pending

Related: [[../../Rules]], [[../../Architecture]], [[../../Requirement]], [[../../Database Schema]], [[../../HandOff]], [[../../references/checkout]], [[../../references/reporting]], [[../../references/printing]], [[../../references/deferred]].
