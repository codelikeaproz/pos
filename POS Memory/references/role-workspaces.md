# Role workspaces

The frontend uses one role list per workspace route for direct access and sidebar visibility. A module may have a valid direct route without a sidebar entry. Laravel's `users.role`, route middleware, and record/Station checks remain authoritative for every API action.

| Role | Landing | Effective Station |
| --- | --- | --- |
| Admin | Dashboard `/dashboard` | Global administration; explicit Station where required; assigned Station for POS |
| Manager | Dashboard `/dashboard` | Assigned Station |
| Cashier | Cashier Home `/cashier-home` | Assigned Station; opens POS from Home |
| Accounting | Accounting Dashboard `/accounting-dashboard` | Assigned Station for financial operations; shared Customer profiles and credit limits |
| Production | Production `/productions` | Assigned Station and own Production records |
| Costing | Product Management `/items` | Assigned Station; Production opens at Pending Confirmation |

## Module and action inventory

API paths below are relative to `/api`. “A” is Admin, “M” Manager, “C” Cashier, “AC” Accounting, “P” Production, and “CO” Costing.

| Module and frontend route | API and allowed roles | Scope and actions | Navigation |
| --- | --- | --- | --- |
| Dashboard `/dashboard` | `/dashboard` A, M | Read net sales, unremitted Cash, stock alerts and history. A selects a Station or All Stations and sees Pending Production. M uses its assigned Station and sees enabled Cashier accounts | A, M |
| Cashier Home `/cashier-home` | C, links to POS | Assigned Station, profile and entry to POS | Sign-in landing |
| POS `/orders` | `/pos/items`, `/pos/shortcuts`, `/pos/station-inventory`, `/pos/checkout`, `/orders`, `/pos/or-transactions` A, M, C | Price, stock, checkout, history and eligible F7 void; F6 read-only; print sale receipt; F11 reports; [[references/pos-keyboard]] | A, M sidebar; C from Home |
| Accounting Dashboard `/accounting-dashboard` | `/accounting-dashboard` A, AC | Read financial metrics; AC scope derives from account | AC sidebar; A direct |
| Product Management `/items` | `/items`, `/items/{item}/approve` A, CO, P with action checks | A global create/edit/approve/activate; CO assigned-Station catalog and pending review, create/edit/approve with existing field restrictions; P adds products and edits eligible pending requests | A, CO; P as Product Requests |
| Price `/prices` | `/prices`, `/price-item-options`, `/prices/{price}/activate` A, CO | Read history, create and activate under Station scope | A, CO |
| Production `/productions` | `/productions`, `/production-options`, individual draft/submit/confirm routes A, P, CO with action checks | A records and confirms; P creates, edits and submits own drafts; CO reads submitted Station records and confirms, including variance | A, P, CO |
| Notifications `/notifications` | `/notifications` and read actions P, CO | Recipient-only list and read state; related Production detail checks current authority | Header and direct route |
| Station Inventory `/station-inventory` | `/station-items`, `/station-item-options` A, M | List and options; Manager read-only; Admin-only resource writes have independent API controls | A, M |
| Spoilage `/spoilages` | `/spoilages`, `/spoilage-options` A, M | List, detail, and record authorized Station spoilage | A, M |
| O.R Transactions `/or-transactions` | `/or-transactions` list and detail A, AC, M | Read historical sales within role scope | A, AC, M |
| Transaction History `/transactions` | `/orders` list and detail A, C via this standalone route | Read-only; C Station/cashier scope | Direct route; POS uses F7 |
| MISC Orders `/misc-collections` | `/misc-orders` list and detail A, AC, M | Read historical MISC; creation through authorized POS checkout | A, AC, M |
| Credit Monitoring `/credit-monitoring` | `/credit-monitoring`, `/credit-orders/{order}` A, AC, M; `/credit-orders/{order}/payments` A, AC | Read balances/history; A and AC may record permitted payments | A, AC, M |
| Customer Management `/customer-management` | `/customers` and status A, AC, M; POS lookup also C | Shared profiles; AC sees Station financial balances. Manager UI omits credit limit controls and the API ignores Manager limit edits on existing customers | A, AC, M |
| Sale Remittance `/sale-remittance` | `/sale-remittances` A, AC, M | Review and remit eligible Cash Orders within scope | A, AC, M |
| Sales Report `/sales-report` | `/reports/sales`, detail and Excel export A, AC, M | Read historical results and export within role scope. The established UI shows Export Excel for A and AC | A, AC, M |
| Cashier Report `/cashier-report` | `/reports/cashiers` A, AC, M, CO, C | Read-only item-based regular and MISC sales; Admin selects Station; CO has cashier filter; F11 hides report print for C | A, AC, M, CO; C via F11 |
| Daily Reading `/daily-reading` | `/daily-reading` A, CO; `/daily-reading/stations` A | Read and print one Station and Manila reporting period | A, CO |
| Stations `/stations` | `/stations` A | Global Station administration under existing CRUD rules | A |
| Users `/employees` | `/users`, `/employee-options`, `/users/{user}/status` A, M | A manages allowed accounts; M manages assigned-Station Cashiers only | A as User Management; M as Cashier Management |
| Profile and logout | `/current-user`, `/logout` all authenticated roles | Own profile/password and session | Account menu; Cashier Home/POS use established flow |

Delivery storage, historical `DEL-*` references and the `DELIVERY` movement type are compatibility records. Delivery, Privilege Assignment, and Monthly End have no active workspace routes.
