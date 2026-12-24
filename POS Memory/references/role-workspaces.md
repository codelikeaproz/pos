# Role workspaces

System → Logs opens the role-authorized Audit Logs page. Preserve the existing collapsible sidebar, keyboard behavior, active-route expansion and reduced-motion support. See [[audit-logs|Audit Logs]] for the page and dialog design.

On Windows, the Electron title bar puts File, Edit, View, and Window beside the app icon, which shows “POS System” on hover. The menus use Electron's native menu roles and the title bar retains the native window controls.

“University Point of Sale System” is the display name on Login, the welcome slideshow, Cashier Home, the green workspace header, and the Electron window title. The Windows title bar icon shows the shorter “POS System” tooltip.

The login welcome heading scales to fit one line in the slideshow caption. The Electron layout was verified at 1024, 1366, and 1920 px.

[[phases/10.29O.6H-application-stability-sidebar-refinement/CONTEXT|Phase 10.29O.6H]] defines the sidebar hierarchy. Dashboard and POS remain standalone. Operations, Transactions, Reports, and Management show only the children already authorized by the route metadata. Authorized direct routes and header notification access are preserved.

Expanded groups show a single vertical line beside indented links. Every visible sidebar module and group uses a distinct Jiggicon within the authorized workspace. Jiggicons animate on pointer hover and keyboard focus, respect reduced motion, and have sound disabled. Each link is announced by its label. Group chevrons indicate open or closed state.

`frontend/src/lib/sidebarIcons.ts` maps sidebar navigation to animated Jiggicons. `frontend/src/lib/uiIcons.ts` exports shared Lucide icons for actions and other interface controls, including controls rendered with shadcn components.

System uses the local licensed `shield-checkmark` Jiggicon, and Logs uses `document-log`. Both animate on hover with sound disabled. Production builds and development checkouts without the local licensed files use Lucide ShieldCheck and ClipboardList, respectively.

Local development can use licensed designs such as Money Bag for Sales, Tag Money for Price, Broom Sparkle for Spoilage, and Online Store for Station Management. Local previews use Settings for Management, Money Bag for Sales, Document Arrow Swap for Transactions, Cash Register for Cashier, Payment (plain card) for Credit Monitoring, Building Bank for Sale Remittance, and Box Multiple Search for Station Inventory. A grouped bar chart represents Reports, a cash box represents MISC Orders, and contact and team icons represent Customer and User Management. Public and production builds use distinct animated free Jiggicons, including a briefcase for Operations, a key for Management, and Saved for MISC Orders. Licensed source belongs only in the ignored `frontend/src/components/jiggicons/local/` folder.

The renderer and the setup command share `frontend/src/lib/sidebarIconNames.json`, which lists the exact licensed icon IDs. On each licensed development machine, install the frontend dependencies, sign in to Jiggicons locally, sync the sidebar set, then start or restart the development renderer:

```powershell
npm ci
npx jiggicons login
npm run icons:sidebar
npm run dev
```

Run these commands from `frontend/`. Sign-in is needed once per machine. Rerun `npm run icons:sidebar` after pulling a changed icon mapping. The command fills in missing local files and keeps existing local icon files. Production builds use the free fallback icons.

If Spoilage shows a plain broom or Production shows the generic food icon, those are the fallbacks for `broom-sparkle` and `food-add`. On a licensed development machine, run `npx jiggicons add broom-sparkle food-add --dir src/components/jiggicons/local --variants outline` from `frontend/`, then restart `npm run dev`.

## Current Manager policy

[[phases/10.29O.4G-full-manager-operational-authority/CONTEXT|Phase 10.29O.4G]] supersedes the earlier O.4A–O.4F restrictions on Product creation, editing and approval, Production takeover and confirmation, global Customer Credit Limit editing, and local Production notifications. The earlier phase records describe their original behavior.


The frontend uses one role list per workspace route for direct access and sidebar visibility. A module may have a valid direct route without a sidebar entry. Laravel's `users.role`, route middleware, and record/Station checks remain authoritative for every API action.

This workspace list shows current access. The planned Manager capabilities and existing endpoint boundaries are recorded in [[references/manager-authority-matrix]]. See [[references/manager-authority-verification]] for O.4F evidence.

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
| Dashboard `/dashboard` | `/dashboard` A, M | Read net sales, unremitted Cash, stock alerts and history. A selects a Station or All Stations and sees Pending Production. M sees its Station, enabled Cashier accounts and Pending Production | A, M |
| Cashier Home `/cashier-home` | C, links to POS | Assigned Station, profile and entry to POS | Sign-in landing |
| POS `/orders` | `/pos/items`, `/pos/shortcuts`, `/pos/station-inventory`, `/pos/checkout`, `/orders`, `/pos/or-transactions` A, M, C | Price, stock, checkout, history and eligible F7 void; F6 read-only; print sale receipt; F11 reports; [[references/pos-keyboard]] | A, M sidebar; C from Home |
| Accounting Dashboard `/accounting-dashboard` | `/accounting-dashboard` A, AC | Read financial metrics; AC scope derives from account | AC sidebar; A direct |
| Product Management `/items` | `/items`, `/items/{item}/approve` A, CO, P, M with action checks | A global create/edit/approve/activate; CO existing catalog and approval authority; P adds Products and edits eligible own records; M reads approved and own-Station pending Products, requests Products and approves other Users’ own-Station requests | A, CO, M; P as Product Requests |
| Price `/prices` | `/prices`, `/price-item-options`, `/prices/{price}/activate` A, CO, M | Read history, create and activate under Station scope | A, CO, M |
| Production `/productions` | `/productions`, `/production-options`, draft, submit and confirm endpoints with action checks | Manager creates or takes over local drafts, submits and confirms eligible local records including their own. | A, P, CO, M |
| Notifications `/notifications` | `/notifications` and read actions P, CO, M | Recipient-only list and read state; related Production detail checks current authority | Header and direct route |
| Station Inventory `/station-inventory` | `/station-items`, `/station-item-options` A, M | List and options; Manager read-only; Admin-only resource writes have independent API controls | A, M |
| Spoilage `/spoilages` | `/spoilages`, `/spoilage-options` A, M | List, detail, and record authorized Station spoilage | A, M |
| O.R Transactions `/or-transactions` | `/or-transactions` list and detail A, AC, M | Read historical sales within role scope | A, AC, M |
| Transaction History `/transactions` | `/orders` list and detail A, C via this standalone route | Read-only; C Station/cashier scope | Direct route; POS uses F7 |
| MISC Orders `/misc-collections` | `/misc-orders` list and detail A, AC, M | Read historical MISC; creation through authorized POS checkout | A, AC, M |
| Credit Monitoring `/credit-monitoring` | `/credit-monitoring`, `/credit-orders/{order}` A, AC, M; `/credit-orders/{order}/payments` A, AC, M | Read balances/history and record eligible payments within role scope | A, AC, M |
| Customer Management `/customer-management` | `/customers` and status A, AC, M; `/pos/customers` A, C, M | Shared profiles. AC and M see Station outstanding. Manager limit edits are rejected. POS sees global available credit. | A, AC, M |
| Sale Remittance `/sale-remittance` | `/sale-remittances` A, AC, M | Review and remit eligible Cash Orders within scope | A, AC, M |
| Sales Report `/sales-report` | `/reports/sales`, detail and Excel export A, AC, M | Read historical results and export within role scope. The UI shows Export Excel for A, AC and M | A, AC, M |
| Cashier Report `/cashier-report` | `/reports/cashiers` A, AC, M, CO, C | Read-only item-based regular and MISC sales; Admin selects Station; CO has cashier filter; F11 hides report print for C | A, AC, M, CO; C via F11 |
| Daily Reading `/daily-reading` | `/daily-reading` A, AC, CO, M. Station options stay A only. | Read and print one Station and Manila reporting period. AC, CO and M use their assigned Station. | A, AC, CO, M |
| Stations `/stations` | `/stations` A | Global Station administration under existing CRUD rules | A |
| Users `/employees` | `/users`, `/employee-options`, `/users/{user}/status` A, M | A global staff administration; M manages Cashier, Accounting, Production, and Costing at the assigned Station | User Management for A and M |
| Profile and logout | `/current-user`, `/logout` all authenticated roles | Own profile/password and session | Account menu; Cashier Home/POS use established flow |

Delivery storage, historical `DEL-*` references and the `DELIVERY` movement type are compatibility records. Delivery, Privilege Assignment, and Monthly End have no active workspace routes.

## Phase 10.29O.6

Daily Reading presents pre-discount amounts after applicable voids, Subtotal, the count and amount of stored Senior Discounts, and the unchanged net TOTAL. Daily Reading, Cashier Report, Credit Monitoring and POS receipts share a Manila timestamp and actual page numbering in Courier New. See [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]].
