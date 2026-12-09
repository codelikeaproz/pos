# User Management

Admin and Manager use the existing `/employees` workspace. Admin retains global administration, all six roles and eligible Station assignments. Under Staff, Manager sees User Management with employee search, role and status filters, status sorting and 10/20/50/100 rows per page.

| Action | Manager authority |
| --- | --- |
| List and inspect | Cashier, Accounting, Production and Costing Users at the authenticated Manager’s Station, including inactive accounts. Scope precedes filters and pagination. |
| Create | Select a subordinate role. The API sets Station from the authenticated Manager and applies existing identity and password validation and activation defaults. |
| Edit and change role | Use the same User ID for profile updates and reassignment among the four roles. Assigned Station is read-only in the form and server-controlled. |
| Password and status | Use the existing password confirmation, hashing and activate/deactivate actions. Password or role changes and deactivation revoke existing tokens. Reactivation restores login eligibility. |
| Own account | Use My Profile. Admin and Manager accounts, including the acting Manager, are outside the staff operation scope. |

The existing `GET /api/employee-options` returns assignable roles and Station choices. `GET /api/users` supports role and status filters along with existing search, status sort and pagination. Create, edit, direct retrieval and status still use the existing User resource routes. Missing Manager Station returns HTTP 409, protected or foreign targets return HTTP 404, and protected role assignments or filters return HTTP 422. Edit requests authorize the target before validating sensitive fields and check the target again under the row lock. Status mutations also recheck under lock. Staff writes retain prior account IDs and their immutable activity. Reports use the recorded actor and Station. The Dashboard Active Cashiers count reflects current active Cashier accounts.

The shared page resets with the authenticated User, role and Station. Staff loads are cancellable, and obsolete session responses cannot repopulate a replacement workspace. User Administration offers individual status actions. See [[references/manager-authority-matrix]] for later workspace permissions.
