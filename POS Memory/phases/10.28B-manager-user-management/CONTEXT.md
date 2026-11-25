# Phase 10.28B — Manager User Management

Status: **Implemented and automatically verified. Manual Electron role walkthrough remains pending.**

## Goal

A Manager may manage Cashier accounts only when they belong to the authenticated Manager's assigned Station. Admin retains global User Management.

## Existing implementation found

- Manager routes already reused User Management behind fixed-role middleware.
- Manager lists already constrained the query to Cashiers at the Manager's `station_id`; search and pagination were applied after that constraint.
- Create and update already overwrote Manager-submitted `role` with Cashier and `station_id` with the Manager Station.
- Direct show, update, deactivate, and reactivate already returned 404 unless the target was an own-Station Cashier.
- Deactivation already revoked tokens and retained the User row and historical foreign-key references. User deletion remains unavailable.
- The Manager frontend hid the Role selector and limited Station options, but represented the Station as a disabled selector and used global User Management wording.

## Changes made

- `UserController` now reuses `StationAccessService` before Manager list, options, create, and every direct target operation. A legacy Manager without a Station receives HTTP 409 and cannot fall back to null-Station Cashiers.
- Added a focused security matrix covering scoped listing/search/pagination, manipulated create/update role and Station values, foreign Cashier and protected-role IDs, lifecycle actions, token revocation, history retention, missing-Station Managers, and other-role denial.
- Manager UI now says Cashier Management, uses Cashier-specific actions and search wording, and renders Role and assigned Station as read-only context instead of editable or disabled selectors. Admin UI retains its complete Role and Station controls.

## Manager list scope

The backend query is always `role = cashier AND station_id = authenticated_manager.station_id` before search, sorting, or pagination. Managers cannot enumerate Admin, Manager, Accounting, Delivery, or another Station's Cashiers.

## Create rule

Manager-created Users retain normal name, email, sex, and password validation. The server forces `role = cashier` and `station_id = authenticated_manager.station_id` after validation. Submitted Admin, Manager, Accounting, Delivery, or foreign Station values cannot change the result.

## Update rule

Managers may update supported identity fields and optionally replace the password for own-Station Cashiers. Password replacement retains the existing token-revocation rule. Role remains Cashier and Station remains the Manager Station regardless of submitted values.

## Deactivate/reactivate rule

Managers may change active status only for own-Station Cashiers. Deactivation revokes active tokens without deleting the User or rewriting historical records. Reactivation restores login eligibility. Foreign Cashiers and protected roles return 404.

## Cross-Station and role-escalation protection

Direct User IDs are checked for both Cashier role and persisted Station ownership. Manager requests cannot create or update Admin, Manager, Accounting, or Delivery accounts, transfer Cashiers, or manage the Manager's own account through User Management.

## Database decision

No migration or table is required. Existing `users.role`, `users.station_id`, `users.is_active`, tokens, and historical foreign keys are sufficient. No Manager/Cashier pivot or permission table was added.

## Test results

- Focused Manager/User/Auth backend coverage: **53 tests / 279 assertions passed**.
- Full backend coverage excluding the unchanged Excel-download test: **197 tests / 1,622 assertions passed**.
- The isolated Excel-download test reaches the existing file response but cannot read its generated workbook under the managed Windows sandbox; this is an environment-only verification limitation, not a Phase 10.28B failure.
- Pint, frontend TypeScript checking, Electron production build, migration status, and `git diff --check` passed.
- Graphify was refreshed after the implementation.

## Manual verification

Pending: Manager and Admin Electron walkthrough for list, create, edit, deactivate, and reactivate.

## Known gaps

- Phase 10.28C owns Manager operational module/sidebar and Station-display reconciliation outside User Management.
- Audit logs, generic RBAC, Delivery redesign, and restored Monthly End workflows remain out of scope.

## Next phase

**Phase 10.28C — Manager Operational Access & UI Reconciliation**

Related: [[../../Architecture]], [[../../Rules]], [[../../Requirement]], [[../../PRD]], [[../../Database Schema]], [[../../HandOff]], [[../../references/authentication]], and [[../10.28A-manager-station-scope/CONTEXT]].
