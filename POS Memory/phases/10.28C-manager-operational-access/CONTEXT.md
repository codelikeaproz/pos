# Phase 10.28C — Manager Operational Access & UI Reconciliation

Status: Implemented; automated coverage passed, manual Electron walkthrough pending.

## Goal and final access matrix

Manager is a Station-scoped operational supervisor. `users.role` authorizes access and the authenticated `users.station_id` determines scope.

| Module | Manager access |
|---|---|
| Dashboard, POS, Station Inventory, Spoilage | Own Station; POS checkout and Spoilage use their approved stock workflows |
| Item Delivery | Own target Station history and receipt; no sender draft actions |
| Credit Monitoring | Own Station Order activity, read only |
| O.R Transactions, MISC Orders, Sale Remittance | Own Station; remittance may mark eligible own-Station Cash Orders |
| Sales Report, Cashier Report | Own Station; Sales Excel endpoint is server scoped |
| Customer Management | Global Customer master under approved operations; Credit Limit cannot be edited |
| Cashier Management | Own-Station Cashiers only, per Phase 10.28B |
| Product Management, Price, Stations, global User Management, Credit Payment recording, Monthly End, Inventory Reconciliation, Privileges, Audit Logs | No access |

## Existing implementation found

Routes already used fixed role middleware, most transactional queries already filtered by the Manager Station, delivery receipt checked target Station, and Customer updates discarded Manager Credit Limit changes. Cashier Management had already been hardened in Phase 10.28B.

## Changes made

- Reused `StationAccessService` for Station Inventory, Spoilage, Credit Monitoring, and Sale Remittance. A Manager without a Station receives 409 before list/options/write access; foreign direct resources return 404.
- O.R/MISC and Sales Report detail routes now use the same shared Station guard. Direct detail URLs return 409 for a Manager without a Station and 404 for a foreign-Station record.
- Manager navigation calls the staff entry Cashier Management and uses Inventory & Operations and Staff group titles.
- Manager Dashboard identifies its assigned Station. Station Inventory, Spoilage, and O.R Transactions no longer show an editable Station selector. Item Delivery identifies the assigned Station.
- The Manager Report Spoilage modal retains a disabled Station dropdown for visual consistency while remaining locked to the authenticated Manager's Station.
- The Accounting Dashboard frontend route is limited to Admin and Accounting, matching its backend role middleware.
- Sidebar list pages with combined search and filters now share the Sale Remittance alignment: search or the primary Period control remains on the left, secondary filters group at the right, and the row stacks responsively. This covers Transaction History, O.R Transactions, Credit Monitoring, Spoilage, Station Inventory, and Cashier Report without changing filter behavior.

## Cross-Station security and exports

Order, O.R, MISC, delivery, Spoilage, inventory, credit, remittance, reports, and Cashier management were reviewed against direct IDs and list filters. Search and pagination operate within the Station query. Sales export uses the same server-forced filters as the report; the Manager UI does not currently show its export action.

## Read-only restrictions and role regression

Manager Credit Monitoring presents payment history without recording controls; its payment endpoint accepts Admin/Accounting only. Customer Credit Limit is hidden and discarded server-side on Manager update. Product, Price, Station, and stock-edit routes remain Admin-only. Admin global selectors and Accounting access remain intact; Cashier and Delivery routes were not broadened.

## Verification

- Focused backend scope suite: 59 tests, 570 assertions passed.
- Final direct-detail regression: Manager Station Scope, O.R Transactions, and Sales Report passed with 16 tests and 186 assertions.
- Backend suite excluding Excel workbook reopen: 197 tests, 1,622 assertions passed.
- Frontend TypeScript and Electron production build passed.
- Pint applied to changed backend controllers; migration status shows all migrations ran. No migration required.
- Excel workbook response test cannot reopen its generated file in the managed Windows sandbox; content verification remains unconfirmed here.
- Manual Manager/Admin Electron walkthrough pending.

## Known gaps and next phase

No new business workflow was added. Dedicated Delivery role/workflow review follows. Monthly End and Privileges remain retired/deferred.
