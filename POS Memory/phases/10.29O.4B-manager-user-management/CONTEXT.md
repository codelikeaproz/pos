# Phase 10.29O.4B — Manager User Management

## Status and baseline

Implemented over Phase O.4A with its existing uncommitted work preserved. O.4A recorded 263 passing SQLite Feature tests and 2,525 assertions plus 15 frontend/Electron tests. It established the four-role allowlist and Staff record lock checks while the Manager workspace still handled Cashiers only.

## User listing, creation and editing

Manager can administer Cashier, Accounting, Production and Costing accounts at the authenticated Manager’s Station. Listing applies the role and Station boundary before search, role/status filters, Status sorting, pagination and totals. Staff list and dialogs share the existing Admin code. Manager sees User Management under Staff, with a read-only Assigned Station and four role options from `/api/employee-options`. Admin retains the six roles, global table and editable Station controls.

The existing `/employees`, `/api/users`, `/api/employee-options` and status routes remain the entry points. Create and update both enforce the authenticated Manager’s Station. Admin/Manager role attempts return 422. Protected or foreign account IDs return 404 and missing Manager Station returns 409. The list/status/edit logic continues using the authenticated role and Station.

## Sessions, locking and history

Profile fields, password validation, activation and deactivation follow the existing workflow. Role changes now revoke tokens in the same transaction as the update, as password changes and deactivation already do. Admin global scope and final-active-Admin protection remain in the shared implementation. Manager target role and Station are rechecked under lock before writing. My Profile remains available to Managers for their own profiles.

A role reassignment changes the existing User’s role and preserves historical Order, Station and actor attribution. Cashier Report retains past sales after reassignment. Active Cashiers reflects the current enabled Cashier role. User Management continues to use individual status actions and the existing database schema.

## Verification

The isolated Electron walkthrough confirmed Manager and Admin access, Manager Station isolation and the four role options, read-only Station, creation of all four roles, edit and role reassignment, old-token invalidation, filters and deactivate/reactivate. Admin still saw both Stations, an editable Station selector and six roles. The existing session-keyed workspace and token-aware asynchronous loading prevent earlier request results from crossing a session change.

Verification covers protected-role rejection, both Stations, missing assignment, foreign targets, credential handling, token revocation, history, final Admin constraints and the inherited financial flows.

| Check | Result |
| --- | --- |
| SQLite Feature suite | 266 passed, 2,647 assertions |
| Focused User Management, Manager Station and authentication on SQLite and MariaDB | 69 passed, 514 assertions on each engine |
| Independent MariaDB races | 2 passed. With a separate Admin transaction holding the User record, the Manager SELECT FOR UPDATE waited. After the promotion or transfer committed, the Manager mutation returned 404 and the Admin change persisted. |
| Frontend and Electron | 15 tests passed, TypeScript and standard production build passed |
| PHP Pint and whitespace check | Passed |
| Graphify | 3,061 nodes, 7,463 edges, 161 communities |

The broader MariaDB backdated Spoilage failure from O.4A remains separately documented. Financial concurrency results belong to the earlier verification phase. The desktop walkthrough used a temporary profile and a disposable database.

## Next phase

Phase **10.29O.4C — Manager Production and Costing Operations** follows review of O.4B and its open Product and Production policies. Phase 10.30 BIR is still on hold. See [[references/manager-authority]].
