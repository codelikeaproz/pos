# Authentication and User Integrity Context

The O.4 Manager target is an assigned-Station administrator with separate operational capabilities. Admin and Manager remain protected roles for Manager staff tools. The staff routes enforce own-Station scope for Cashier, Accounting, Production, and Costing accounts. See [[references/manager-authority]].

Costing may read Cashier Report for its assigned Station. No additional financial routes are granted.
Costing opens Product Management (`/items`) after sign-in. The retired `/role-home` URL follows the standard role landing redirect. See [[references/role-workspaces]] for the active workspace matrix.

Non-Admin accounts without an assigned Station see an assignment message before any operational page mounts. Account controls remain available. A late HTTP 401 may invalidate only the Sanctum token sent by that request. Previous-token profile responses and downloads are discarded.

Accounting financial operations require the authenticated Station and return 409 when it is missing. Direct foreign financial records return 404. Global Customer profile permissions follow the existing role rules.

Daily Reading is restricted to Admin and Costing. Costing derives its Station from the authenticated account. Admin must select an explicit Station.

Production notifications are personal to the authenticated recipient. Linked Production details require current role, Station, and ownership access. Lost access masks protected notification content and removes its link.

Costing can review and confirm only its assigned Station’s submitted Production. Missing Station returns 409 and foreign Production IDs return 404. Admin retains global confirmation authority.

## Current role authority (Phase 10.29A)

- Authority is `users.role`; no Privilege or generic RBAC path is active.
- Active roles: Admin, Manager, Cashier, Accounting, Production, and Costing.
- Admin is global. Every other active role requires `users.station_id` and receives no global fallback when it is missing.
- Delivery is retired as an active User role. The development database and seed data use Production directly; no legacy role-transition migration remains.
- Production owns records at its authenticated Station. Same-Station Costing and global Admin may confirm. Managers may continue local drafts and confirm eligible Station submissions including their own. Cashier and Accounting have no Production authority.

## Stable invariants

- User Management requires matching password confirmation when creating an account or changing a password. Leave both password fields blank to edit a profile without changing its password.

- Laravel Sanctum protects authenticated API routes; `users.role` (`admin`, `manager`, `cashier`, `accounting`, `production`, `costing`) remains the hard authorization boundary.
- Accounting has explicit shared access only to Customer, Credit/payment, O.R, remittance, and Sales Report APIs; it does not inherit Admin, inventory, Product, User, Station, Tax, or POS access.
- Desktop personal access tokens expire after 720 minutes.
- Changing a password through My Profile or User Management revokes every token for the affected User. A persisted role change in User Management also revokes tokens. Other profile edits retain existing sessions.
- Inactive Users cannot log in. Deactivation revokes every token immediately and preserves the User row for audit history; reactivation restores login eligibility.
- Final-Admin demotion and deletion lock the current Admin rows in one transaction before the write.
- A User referenced by Orders, remittance, deliveries, spoilage, inventory movements, or Tax Settings is retained and deletion returns HTTP 409.
- Privilege and Privilege Assignment are retired. Legacy tables are inert and active authorization reads only `users.role` plus applicable Station scope.
- Frontend authentication validates API users against the shared active role list so every backend-supported role can complete login without duplicating a narrower role check.
- Production uses the same Sanctum lifecycle, requires a Station, and uses recorder ownership. Its Station is server-derived and cannot be broadened by request parameters.
- Manager must have one valid Station. Station-owned API scope is derived from the authenticated Manager's `station_id`; client parameters and direct resource IDs cannot broaden it. A Manager missing a Station is denied scoped runtime operations rather than assigned an arbitrary Station.
- Manager can manage Cashier, Accounting, Production, and Costing accounts at their Station. The server derives the Station and checks the subordinate target under lock for edits and status changes. See [[references/user-management]].
