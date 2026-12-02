# Phase 10.29C.1 — MySQL Schema & Station Assignment Reconciliation

## Status

Implemented and revised under the development migration policy on 2026-12-03. The temporary forward reconciliation migration was removed, and development MySQL was rebuilt using the consolidated migration set. No commit or push performed.

## Goal

Make the physical development MySQL schema, canonical migrations, seeded roles, and Station assignments agree with Phases 10.29A–C without changing business behavior.

## Schema drift and evidence

The mismatch reported at the end of Phase 10.29C was no longer reproducible when reconciliation began. Physical inspection already showed the five approval columns, three restrictive approval foreign keys, required Station Price structure, and complete Station assignments. The database contained only canonical development data and no Orders, inventory, or movement history.

The first reconciliation used a guarded forward migration. Before commit, the stakeholder confirmed the database remains disposable development data and selected the established project policy: keep a table's current definition in its original creation migration and rebuild development MySQL. The temporary forward migration was therefore removed.

## Final schema ownership

`2026_09_27_020000_create_items_table` directly defines:

- `approval_status VARCHAR(16) NOT NULL DEFAULT APPROVED`
- nullable `created_by_id` → Users, restrictive delete
- nullable `requested_by_station_id` → Stations, restrictive delete
- nullable `approved_by_id` → Users, restrictive delete
- nullable `approved_at TIMESTAMP`

`create_prices_table` continues to define required `station_id`, restrictive Station and Product foreign keys, and the `(station_id, item_id, is_active)` lookup index.

## Development data decision

The pre-rebuild database held six seeded Users, one Station, one Product, one Price, and no Station Inventory, Orders, Order Items, or Inventory Movements. The user explicitly authorized `php artisan migrate:fresh --seed`. No operational history required preservation or export.

## Station assignments

The canonical seeder creates one Admin plus Station-assigned Manager, Cashier, Accounting, Production, and Costing users at Main Gate. Admin remains global. No Station assignment was guessed or manually fabricated.

## Verification

MySQL `migrate:fresh --seed` rebuilt the database from the consolidated migrations. Post-rebuild verification confirmed the physical approval columns and foreign keys, Station Price constraints and index, six seeded roles, zero Delivery users, and zero non-Admin users without a Station. The full Laravel suite passed with 241 tests and 1,943 assertions. Pint, frontend TypeScript, Electron production build, migration status, Graphify refresh, and `git diff --check` passed.

## Scope

No Product approval, Price, POS, Credit, discount, MISC, Manager, Production workflow, Daily Reading, or Accounting behavior changed. No package was added.

## Next

Phase 10.29D — Delivery-to-Production Domain Refactor. Daily Reading and deep Accounting Station reconciliation remain deferred.
