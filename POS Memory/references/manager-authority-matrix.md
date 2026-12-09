# Manager Authority Implementation Matrix

## Current Manager policy

[[phases/10.29O.4G-full-manager-operational-authority/CONTEXT|Phase 10.29O.4G]] supersedes the earlier O.4A–O.4F restrictions on Product creation, editing and approval, Production takeover and confirmation, global Customer Credit Limit editing, and local Production notifications. The earlier phase records describe their original behavior.


Current endpoint review is Phase 10.29O.4F. See [[references/manager-authority-verification]] for the final evidence matrix. See [[references/manager-authority]] for the decision register. API paths are relative to `/api`. A = Admin, M = Manager, C = Cashier, AC = Accounting, P = Production, CO = Costing. The role columns reflect route middleware plus the qualifications in the scope column. GET implies read, including downloads. POST, PUT, and PATCH imply mutation unless a note says otherwise.

## Backend endpoint inventory

Controller names below refer to `backend/app/Http/Controllers/Api`. Tests refer to `backend/tests/Feature` classes without the `ApiTest` suffix unless otherwise noted. Existing coverage names indicate the closest suites. Later-phase checks describe the coverage required when that action is enabled.

| Operation and endpoint | Controller action | Current roles, scope and protected data | Target Manager access and status | Coverage and later requirement |
| --- | --- | --- | --- | --- |
| POST `/login` | AuthController.login | Public, throttled. Active account and valid credentials required. | EXISTING, own account | Auth, ManagerStationScope |
| POST `/logout` | AuthController.logout | Authenticated, own token | EXISTING | Auth |
| GET `/current-user` | AuthController.currentUser | Authenticated, own profile, includes assigned Station | EXISTING | Auth, ManagerStationScope |
| PATCH `/current-user` | AuthController.updateProfile | Own permitted profile fields and password; no role or Station assignment | EXISTING | Auth, ManagerStationScope |
| GET `/employee-options` | UserController.options | A all Stations and six roles; M own Station and four subordinate roles | VERIFIED in O.4B | ManagerUserManagement |
| GET `/users` | UserController.index | A global, M own four roles before filters and pagination | VERIFIED in O.4B | ManagerUserManagement; mixed-role search, pagination and bounded filters |
| POST `/users` | UserController.store | A global, M four roles at server-derived Station | VERIFIED in O.4B | ManagerUserManagement, UserManagement; invalid and prohibited assignments |
| GET `/users/{user}` | UserController.show | A global, M own-Station subordinate IDs | VERIFIED in O.4B | ManagerUserManagement; same-Station protected IDs and foreign IDs |
| PUT/PATCH `/users/{user}` | UserController.update | A global with final-Admin protection; M own subordinate, rechecked under lock. Station fixed; role, Station, or password change revokes tokens. | VERIFIED in O.4B | ManagerUserManagement, UserManagement; concurrent changes, role/Station tampering, password revocation |
| PATCH `/users/{user}/status` | UserController.updateStatus | A global with final-Admin protection; M own subordinate, rechecked under lock. Deactivation revokes tokens. | VERIFIED in O.4B | ManagerUserManagement; preserve histories and revoke tokens |
| GET `/stations`; GET `/stations/{station}`; POST `/stations`; PUT/PATCH `/stations/{station}`; DELETE `/stations/{station}` | StationController.index, show, store, update, destroy | A only, global master | NOT_IMPLEMENTED, Admin boundary retained | StationManagement; Manager denial |
| GET `/dashboard` | DashboardController.index | A global/filterable, M own Station. Pending Production for A and M. Active Cashier count for M. | O.4E | Dashboard, ManagerStationScope; test both activity cards and foreign filters |
| GET `/accounting-dashboard` | AccountingDashboardController.index | A global, AC own Station | NOT_IMPLEMENTED, no duplicate Manager Dashboard in target navigation | AccountingStationScope; continue Manager denial |
| GET `/items` | ItemController.index | A global; CO approved and same-Station pending; P active approved and eligible owned pending. Shortcut data scoped. M also views approved and same-Station pending Products, including counts and Unit suggestions. | O.4C | ProductApproval; check global catalog vs pending request privacy |
| GET `/items/{item}` | ItemController.show | Same visibility rules as list; applicable shortcut Station checked. M can directly view its approved or same-Station pending catalog. | O.4C | ProductApproval; direct foreign pending IDs |
| POST `/items` and `/production-product-requests` | ItemController.store | Manager creates approved Products from Product Management and pending requests through Production. | O.4G | ManagerProductionCostingApiTest |
| PUT/PATCH `/items/{item}` | ItemController.update | A global activation; CO authorized catalog fields and own shortcut; P eligible own records. Global mutations and shortcuts are unavailable to M. | POLICY_PENDING | ProductApproval, PosTransactionControls; test master fields vs Station shortcut |
| POST `/items/{item}/approve` | ItemController.approve | Manager approves eligible local requests including their own. | O.4G | ManagerProductionCostingApiTest |
| GET `/prices` | PriceController.index | A authorized Station filter, CO own Station. M also uses its assigned Station. | O.4C | PriceManagement; foreign filter isolation |
| GET `/price-item-options` | PriceController.options | Same Station policy; reads active approved Product options and current prices. M also uses its assigned Station. | O.4C | PriceManagement; Station and Product eligibility |
| POST `/prices` | PriceController.store | A explicit Station, CO authenticated Station. Active Product, positive price, duplicate protection. M writes only to its assigned Station. | O.4C | PriceManagement; protected Station, active-price consistency |
| POST `/prices/{price}/activate` | PriceController.activate | A global, CO own Station, past Orders keep price snapshots. M may activate eligible own-Station historical Prices. | O.4C | PriceManagement; foreign price denial and history |
| GET `/production-options` | ProductionController.options | A Station choices, P own Station and eligible Products. M uses assigned Station and eligible Products, including own Station pending requests it created. | O.4C | Production, ProductApproval |
| GET `/productions`; GET `/productions/{production}` | ProductionController.index, show | Manager sees Station drafts and history. Production users keep recorder scope. | O.4G | ManagerProductionCostingApiTest |
| POST `/productions` | ProductionController.store | A selects Station; P own Station. Server stores actual recorder. M creates drafts at its Station with its own actor ID. | O.4C | Production; actor and Station spoofing |
| PUT `/productions/{production}` | ProductionController.update | A or owning P on editable drafts; locks and validates Product lines. M may edit its own Station drafts. | O.4C. Takeover remains pending. | Production; reject unauthorized recorder edits |
| POST `/productions/{production}/submit` | ProductionController.submit | Manager submits local drafts. Revision and status checks protect submission and actor attribution is persisted. | O.4G | ManagerProductionCostingApiTest |
| POST `/productions/{production}/confirm` | ProductionController.confirm | Manager confirms eligible local submissions regardless of recorder. | O.4G | ProductionApiTest and ManagerProductionCostingApiTest |
| GET `/notifications`; PATCH `/notifications/read-all`; PATCH `/notifications/{notification}/read` | OperationalNotificationController.index, readAll, read | P/CO, recipient-owned with protected record visibility check. M also has recipient-owned notifications and scoped links. | O.4C | Production; recipient isolation and exact delivery |
| GET `/pos/items`; GET `/pos/shortcuts`; GET `/pos/station-inventory` | PosItemController.index, shortcuts, stationInventory | A/C/M, assigned Station. Item eligibility and selling price are server-derived. | EXISTING | PosItem, PosTransactionControls, PriceManagement |
| POST `/pos/checkout` | PosCheckoutController.store | A/C/M, authenticated Station and actor. Pricing, amount, global Credit capacity, stock and O.R. assigned server-side. Manager actor authority rechecked under lock. | VERIFIED, includes Manager attribution | PosCheckout, PosTransactionControls, ManagerStationScope |
| GET `/orders`; GET `/orders/{order}` | OrderController.index, show | A authorized filter, C own actor and Station, M own Station | EXISTING | ManagerStationScope, PosTransactionControls |
| POST `/orders/{order}/void`; POST `/orders/{order}/items/void`; POST `/orders/{order}/items/{orderItem}/void` | OrderVoidController.full, items, item | A/C/M; recorded Station, applicable cashier ownership, remittance, payments and order eligibility; original records retained | EXISTING | PosTransactionControls, ManagerStationScope |
| GET `/pos/or-transactions`; GET `/pos/or-transactions/{order}` | OrderController.posOrTransactions, posOrTransaction | A/C/M, POS Station and applicable actor scope, read-only O.R. | EXISTING | ManagerStationScope, PosTransactionControls |
| GET `/or-transactions`; GET `/or-transactions/{order}` | OrderController.orTransactions, orTransaction | A global and AC/M Station read; historical snapshot | EXISTING | ManagerStationScope, AccountingStationScope |
| GET `/misc-orders`; GET `/misc-orders/{order}` | OrderController.miscOrders, miscOrder | A global and AC/M Station; MISC-specific eligibility | EXISTING | AccountingStationScope, PosTransactionControls |
| GET `/station-items`; GET `/station-item-options` | StationItemController.index, options | A global/filterable, M own Station | EXISTING, Station Inventory remains read-only | StationItem, ManagerStationScope |
| GET `/station-items/{station_item}`; POST `/station-items`; PUT/PATCH `/station-items/{station_item}`; DELETE `/station-items/{station_item}` | StationItemController.show, store, update, destroy | A only, existing resource rules. Verify each action before any supported change. | NOT_IMPLEMENTED for Manager; no arbitrary stock write | StationItem; retain Manager denial |
| GET `/spoilage-options`; GET `/spoilages`; GET `/spoilages/{spoilage}` | SpoilageController.options, index, show | A authorized Station and M own Station | EXISTING | Spoilage |
| POST `/spoilages` | SpoilageController.store | A/M, Station, stock and actual actor validated | EXISTING | Spoilage |
| GET `/customers` | CustomerController.index | A/C/AC/M, shared identities. C gets active only. AC and M financial balances use their Station. | O.4D | AccountingStationScope, ManagerStationScope |
| GET `/pos/customers` | CustomerController.index | A/C/M, active Customer name, ID, global limit and available credit for the POS picker. | O.4D | AccountingStationScope and POS checkout |
| POST `/customers`; PUT `/customers/{customer}` | CustomerController.store, update | A/AC/M, global master identity. Manager may set the global Credit Limit on creation and update. | O.4G | AccountingStationScope, ManagerStationScope; two-Station master impact |
| PATCH `/customers/{customer}/status` | CustomerController.updateStatus | A/AC/M, global activation. AC/M require Station. | EXISTING; policy review in O.4D | AccountingStationScope, ManagerStationScope |
| GET `/credit-monitoring`; GET `/credit-orders/{order}` | CreditMonitoringController.index, show | A global, AC/M own-Station receivables and immutable payment history | EXISTING | AccountingStationScope, AccountingCredit |
| POST `/credit-orders/{order}/payments` | CreditPaymentController.store | A/AC/M, persisted Station, amount/overpayment checks, session actor | O.4D | AccountingCredit, AccountingStationScope; actor, scope, duplicate/overpayment behavior |
| GET `/sale-remittances`; POST `/sale-remittances` | SaleRemittanceController.index, store | A/AC/M; AC/M own Station, eligible Cash orders, remitter from session | EXISTING | AccountingStationScope, PosTransactionControls |
| GET `/reports/sales`; GET `/reports/sales/{order}`; GET `/reports/sales/export` | SalesReportController.index, show, export | A global/filterable, AC/M Station, persisted Orders and amounts | O.4E, including Manager Export Excel | AccountingStationScope, ManagerStationScope; match Excel and page filters |
| GET `/reports/cashiers` | CashierReportController.index | A explicit Station, C/AC/M/CO own Station. CO-only cashier filter. Historical actors from recorded Orders. | VERIFIED, Manager actor included | CashierReport, ManagerStationScope |
| GET `/daily-reading` | DailyReadingController.index | A selects Station, CO/M use their own Station. Existing Manila periods and categories. | O.4E | DailyReading; scope, totals, refresh and printing |
| GET `/daily-reading/stations` | DailyReadingController.stations | A only, global choices | NOT_IMPLEMENTED for Manager; use assigned Station context | DailyReading |

## Frontend page inventory

Components are in `frontend/src/pages` unless otherwise noted. All role pages reuse the existing route and React component. Laravel remains authoritative for the actions.

| Route and component | Current roles and Manager UI | Target, controls and Station behavior | Phase |
| --- | --- | --- | --- |
| `/dashboard` DashboardPage.tsx | A/M, M sees Active Cashiers, Pending Production and assigned Station label | Four sales cards and four operational cards for M | O.4E |
| `/orders` OrdersPage.tsx | A/M/C; M uses current POS Station, edit quantity, Cash/Credit/MISC, F6/F7/F11, checkout, receipt | Retain current layout and shortcuts, role and actor remain Manager | Existing |
| `/accounting-dashboard` AccountingDashboardPage.tsx | A/AC; no M sidebar or route | Keep dedicated Dashboard; Manager uses own Dashboard | Existing |
| `/employees` EmployeesPage.tsx and `features/employees/EmployeeForm.tsx` | A/M share User Management; M has role/status filters, four roles and read-only Assigned Station | Implemented with shared table, form and dialogs | O.4B |
| `/stations` StationsPage.tsx | A only, create/edit/status controls | Keep system administration with A | Existing |
| /items · ItemsPage.tsx | A/P/CO/M. Manager sees shared catalog and own-Station requests. | Request pending Products and approve other Users’ requests. | O.4C |
| /prices · PricesPage.tsx | A/CO/M. Manager sees assigned Station. | Add Price and activate historical Prices for that Station. | O.4C |
| /productions · ProductionsPage.tsx | A/P/CO/M. Manager assigned Station. | Create, continue or submit local drafts and confirm eligible local submissions. | O.4G |
| /notifications · NotificationsPage.tsx | P/CO/M. Personal notifications and protected links. | Bell and notification history. | O.4C |
| `/station-inventory` StationInventoryPage.tsx | A/M, M own read-only inventory and no editable Station filter | Retain own-Station view | Existing |
| `/spoilages` SpoilagesPage.tsx | A/M, M report/detail include assigned Station context; selection and quantities reused | Retain server-derived Station and supported stock movement | Existing |
| `/or-transactions` OrTransactionsPage.tsx | A/AC/M, M Station read and detail; POS void actions stay in F7 | Retain scoped read | Existing |
| `/misc-collections` MiscCollectionsPage.tsx | A/AC/M, M reads own Station; POS F8 supplies MISC metadata | Retain scoped list/detail and checkout-led writes | Existing |
| `/credit-monitoring` CreditMonitoringPage.tsx | A/AC/M, M scoped list, detail, history and eligible payment action | Shared payment dialog with actual processor and Station scope | O.4D |
| `/sale-remittance` SaleRemittancesPage.tsx | A/AC/M, M own Station search/filter, mark eligible sales remitted | Retain existing shared workflow and scope | Existing |
| `/customer-management` CustomerManagementPage.tsx | A/AC/M, shared profiles and status; M Station outstanding and read-only global limit | POS picker keeps global available credit | O.4D |
| `/sales-report` SalesReportPage.tsx | A/AC/M, Station selector only A; M has detail and Excel export | Export uses own Station and existing filters | O.4E |
| `/cashier-report` CashierReportPage.tsx and `features/reports/CashierReportView.tsx` | A/AC/M/CO; M fixed Station, print action. F11 uses CashierReportDialog; C print hidden there. | Keep current summary, scope, regional formatting and print restrictions | Existing |
| `/daily-reading` DailyReadingPage.tsx | A/CO/M. A selects Station. CO and M use their fixed Station. | Shared date range, Refresh and Print | O.4E |
| `/transactions` TransactionsPage.tsx and `/cashier-home` CashierHomePage.tsx | Direct A/C historical page, C-only landing. M uses F7 and Dashboard. | Retain route boundaries | Existing |
| Own account menu/Profile | Every signed-in role; Manager can update own profile and password | Keep persisted role and Station read-only in profile | Existing |
