# Phase 10.28A — Manager Role & Station Scope Foundation

Status: **Implemented and automatically verified. Manual Electron role walkthrough remains pending.**

## Goal

Keep Manager as the fixed `users.role = manager` operational supervisor for exactly one assigned Station. The authenticated Manager's `users.station_id` is authoritative; a client Station parameter or foreign resource ID must never broaden that scope.

## Current implementation found

- `UserRole::Manager`, the nullable `users.station_id` foreign key, User relation, factory/seeder account, normal Sanctum login, current-user Station payload, frontend role union, route guards, navigation, and Manager landing already existed.
- `StoreUserRequest` and `UpdateUserRequest` already required an existing Station for Manager and Cashier. Accounting and Delivery clear stale Station assignments. The development database contains no Manager with a null Station.
- `StationAccessService` already centralized Manager/Cashier Station resolution. Dashboard, POS listings/checkout, Station Inventory, Spoilage, Delivery receipt/history, Credit history, O.R/MISC, remittance, Sales Report, and Cashier Report already applied Manager Station scope. Existing Manager User Management is preserved for Phase 10.28B review.
- Manager-facing Station selectors already receive only the assigned Station or are hidden/fixed on Dashboard, Sales Report, and Cashier Report. Full module presentation reconciliation remains Phase 10.28C.

## Changes made

- `OrderController` now uses `StationAccessService` for Manager/Cashier list resolution and direct Order detail authorization.
- A Manager without a Station now receives HTTP 409 instead of falling through to an unscoped Order/O.R list.
- `OrderVoidService` now authorizes the Order's Station through `StationAccessService` before any full or partial void mutation.
- Added focused Manager authentication, Station validation, manipulated query, direct foreign Order ID, cross-Station void, missing-Station runtime, and Admin regression coverage.

## Manager role rule

Manager is one fixed system role, stored as lowercase `manager` in `users.role`. It uses the normal User model, Sanctum login, token lifecycle, active status, and current-user resource. No Manager table, permission table, Privilege logic, or generic RBAC was added.

## Station requirement

`users.station_id` remains nullable because Admin, Accounting, and Delivery do not require it. Creating a Manager or changing another role to Manager requires a valid existing Station. Runtime Station-owned operations deny a legacy Manager whose Station is missing; the system never assigns an arbitrary Station.

## Server-side scope and IDOR protection

For Station-owned resources, Manager scope comes from the authenticated User. Manager-supplied `station_id` is ignored in favor of that assignment. Direct Order IDs and void operations verify the resource's persisted `station_id`; foreign-Station resources return 404. Admin remains global, Cashier keeps its stricter own-Station/own-transaction behavior, Accounting remains financial/global, and Delivery behavior is unchanged.

## Database decision

No migration or new table was needed. The existing `users.role`, nullable `users.station_id`, and Station foreign key support the rule. Migration status is fully applied. A read-only development-data audit found zero Managers with a null Station.

## Test results

- Focused Manager and affected-module suite: **66 tests / 587 assertions**.
- Full Laravel suite: **185 tests / 1,565 assertions**.
- Pint, frontend TypeScript, Electron production build, migration status, and `git diff --check` passed.
- Graphify was refreshed after implementation.

## Manual verification

Pending: Electron login/UI walkthrough for Admin, Manager, Cashier, Accounting, and Delivery, plus a live HTTP cross-Station attempt. Automated API coverage verifies the corresponding authorization rules; manual checks are not claimed as complete.

## Known gaps

- Phase 10.28B completed the detailed Manager-to-Cashier User Management policy, missing-Station protection, security matrix, and Cashier-specific UX.
- Phase 10.28C owns the complete Manager module/sidebar permission and Station-display reconciliation.
- Delivery redesign, audit logs, configurable RBAC, and restored Monthly End workflows are out of scope.

## Next phase

**Phase 10.28B — Manager User Management**

Related: [[../../Architecture]], [[../../Rules]], [[../../Requirement]], [[../../PRD]], [[../../Database Schema]], [[../../HandOff]], [[../../references/authentication]], and [[../../references/deferred]].
