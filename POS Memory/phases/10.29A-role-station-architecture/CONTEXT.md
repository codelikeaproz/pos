# Phase 10.29A — Role & Station-Scope Architecture Revision

## STATUS

Implemented in the working tree on 2026-12-02. Not committed or pushed. Development schema was rebuilt successfully with active roles directly in seed data.

## GOAL

Establish `users.role` as the fixed authorization authority for Admin, Manager, Cashier, Accounting, Production, and Costing, with Admin global and every other role bound to authenticated `users.station_id`.

## BUSINESS REVISION

The former Delivery operational user is now Production. Costing is a new Station-scoped role. Costing calculations remain outside the POS; the POS will store only approved selling prices in a later phase.

## OLD ROLE MODEL

Admin, Manager, Cashier, Accounting, and Delivery. Accounting and Delivery were treated as global, while StationAccessService scoped only Manager and Cashier.

## NEW ROLE MODEL

| Role | Scope | Current responsibility |
|---|---|---|
| Admin | Global | Full administration and global operational access |
| Manager | Assigned Station | Station supervision and own-Station Cashier management |
| Cashier | Assigned Station | POS sales |
| Accounting | Assigned Station | Existing Accounting surface; deep query reconciliation deferred |
| Production | Assigned Station | Transitional access to the existing Delivery workflow |
| Costing | Assigned Station | Role foundation only; operational modules deferred |

## DELIVERY ROLE RETIREMENT

`delivery` is removed from active enum, validation, frontend role types, role choices, guards, routing, labels, factories, and seed data. Existing Delivery domain tables, models, endpoint names, record snapshots, foreign keys, movement types, and notifications remain unchanged. This is a role transition, not the Phase 10.29D domain refactor.

## PRODUCTION ROLE

Production replaces Delivery in authentication, routing, profile labels, User Management, factories, seed data, and the transitional Item Delivery access boundary. Production requires a Station. A missing Station produces HTTP 409 when shared Station authority is used.

## COSTING ROLE

Costing is a typed, authenticated, Station-required role supported by User Management, current-user payloads, profile labels, route guards, seed data, and a truthful foundation page. No costing calculations or operational workflows were added.

## ACCOUNTING STATION-SCOPE CHANGE

Accounting now requires a Station and is treated as Station-scoped by the shared StationAccessService. Full controller/query reconciliation is intentionally deferred to Phase 10.29K.

## STATION AUTHORITY

Admin may pass or select global Station context. Every non-Admin role derives effective Station from the authenticated User; a requested Station cannot broaden shared Station scope. Missing non-Admin Station assignment never becomes global access.

## USER MANAGEMENT RULES

Admin can assign Admin, Manager, Cashier, Accounting, Production, and Costing. Every non-Admin role requires a valid Station on create and update. Manager requests remain forced to Cashier and the authenticated Manager's Station. Final-active-Admin and deactivation protections remain intact.

## DATABASE / MIGRATION DECISION

`users.role` is already a string, so no role-schema alteration is required. Because this is development, the temporary legacy Delivery-to-Production data migration was removed and the database was rebuilt from active Production/Costing seed data.

## LEGACY DELIVERY DATA DECISION

No Delivery-domain table, sender/receiver relationship, inventory movement type, or notification reference was renamed. Development Users were recreated from canonical seed data with required Station assignments.

## SECURITY

Shared Station authority scopes Manager, Cashier, Accounting, Production, and Costing. Production sender ownership, Manager Cashier-only management, cross-Station protections, and final Admin protection remain tested. Retired `delivery` is rejected by active role validation.

## TEST RESULTS

- Focused backend: 94 tests, 617 assertions passed.
- Full backend: 237 tests, 1,967 assertions passed.
- Pint passed.
- Frontend TypeScript passed.
- Electron production build passed.
- Clean in-memory `migrate:fresh --seed` passed.
- Real MySQL `migrate:fresh --seed` passed after squashing the temporary migration.
- `git diff --check` passed and no active source role branch still references `delivery`.

## MANUAL VERIFICATION

Pending. No browser or Electron walkthrough was performed during implementation.

## KNOWN GAPS

- Deep Accounting query scoping is deferred to Phase 10.29K.
- Production workflow, Product approval, Daily Reading, and Delivery-domain renaming are outside this phase. Station-specific selling price is completed in Phase 10.29B.

## NEXT PHASE

Phase 10.29B — Station-Specific Selling Price.
