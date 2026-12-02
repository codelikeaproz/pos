# Phase 10.29B — Station-Specific Selling Price

## STATUS

Implemented in the working tree on 2026-12-02. No commit or push performed. Manual Electron walkthrough remains pending.

## GOAL

Replace global active Price authority with Station + Product authority while preserving global Product identity and immutable OrderItem snapshots.

## EXISTING IMPLEMENTATION FOUND

Prices were keyed only by Item. Price creation/activation deactivated every active Price for that Item, POS loaded `item.activePrice`, checkout grouped active Prices only by Item, and Product creation required a global initial price.

## BUSINESS REVISION

Inventory and approved selling price are Station-specific. Cost calculations remain outside the POS. No cost, margin, markup, approval, Production confirmation, or Daily Reading workflow was added.

## OLD PRICE MODEL

`Item -> active Price` globally.

## NEW PRICE MODEL

`Station + Item -> active Price`, with independent history per Station/Product.

## DATABASE MIGRATION

The original `create_prices_table` directly defines required `station_id`, its restrictive FK, and `(station_id, item_id, is_active)` lookup index. The original `create_items_table` defines nullable legacy `items.price` and `items.is_active`.

## EXISTING PRICE DATA DECISION

Development data was intentionally rebuilt after squashing the temporary forward migration into the original table migrations. No legacy global Price rows remain to map or clone.

## ACTIVE PRICE AUTHORITY

Creation and activation lock the target Station and Product, deactivate only the same Station/Product pair, and activate one target Price atomically.

## ADMIN PRICE ACCESS

Admin may list all Stations, filter by Station, and create/reactivate history for any explicit Station.

## COSTING PRICE ACCESS

Costing lists, creates, and activates only at the authenticated Station. The UI shows read-only Station context; server scope overrides manipulated payload/query Station and foreign Price IDs return 404.

## POS PRICE RESOLUTION

POS loads only active Prices matching its authenticated Station. A Product with stock but no own-Station active Price is not sellable and never borrows another Station's Price.

## STALE PRICE PROTECTION

Checkout resolves and locks active Prices by Station and Product. Own-Station changes return the existing stale-cart conflict; other-Station changes do not invalidate the cart.

## ORDER SNAPSHOTS

Successful checkout stores the actual Station Price in `order_items.unit_price` and subtotal. Historical Orders and reports remain snapshot-based.

## CREDIT / DISCOUNT REGRESSION

Credit limits, payments, Senior discount formula, MISC classification, stock movements, and report calculations are unchanged beyond the Station-specific price source.

## DATA AUDIT

The real development database was rebuilt from canonical migrations and seed data. The schema contains no unscoped Price rows; new Prices require both Station and Product.

## TEST RESULTS

Focused Price Management: 6 tests, 37 assertions passed. Full Laravel suite: 235 tests, 1,891 assertions passed. Pint, TypeScript, Electron production build, clean SQLite verification, Graphify refresh, and `git diff --check` passed. Real MySQL `migrate:fresh --seed` also passed after the migration squash.

## MANUAL VERIFICATION

Pending: two-Station Electron walkthrough for Admin, Costing, and POS.

## KNOWN GAPS

Application transactions enforce one active Price per Station/Product because the current database design has no partial unique index for active rows. Direct manual SQL can bypass application enforcement.

## NEXT PHASE

Phase 10.29C — Product Approval & Station Availability.
