# University HomeStay POS

One audit service records four employee-facing categories. O.7D adds administrative and authentication producers, plus material server-generated report data, through the existing Audit Log foundation. See [[phases/10.29O.7D-administrative-authentication-audit-logging/CONTEXT|Phase 10.29O.7D]].

O.7E reads historical Audit Log snapshots through one authorized query scope and one presentation contract. The Laravel list and detail return bounded safe values. The Excel writer uses the same projection from a consistent MySQL snapshot and audits successful generation. See [[phases/10.29O.7E-audit-logs-ui-read-export/CONTEXT|Phase 10.29O.7E]].

Operational audit recording uses the same transaction as Product, Price, Production, adjustment and Spoilage writes. See [[phases/10.29O.7C-operations-audit-logging/CONTEXT|Phase 10.29O.7C]].

Financial writers use the O.7A audit service inside the existing checkout, Credit payment, Void, Refund, handover and remittance transactions. Reports continue to read the business records. See [[phases/10.29O.7B-financial-transaction-audit-logging/CONTEXT|Phase 10.29O.7B]].

The Electron renderer has a standalone React Router application fallback for login and workspace routes. Sidebar presentation filters the existing route metadata and lives within the session-keyed workspace. Notification API responses are validated before rendering. See [[phases/10.29O.6H-application-stability-sidebar-refinement/CONTEXT|Phase 10.29O.6H]].

The Refund write boundary verifies a ten-minute signed preview inside the locked transaction. Current authorization applies before committed-request recovery, independently of preview lifetime. See [[phases/10.29O.6G.5-cash-refund-final-acceptance/CONTEXT|Phase 10.29O.6G.5]].

Admin and Manager share the seven-card Sales Overview. Refunds Today, Sales Before Refunds, and Senior Discounts use the existing Station-scoped dashboard snapshot.

The Accounting Dashboard derives confirmed monthly Cash Refunds from the existing two Cash funding aggregates. Pending Cash and historical obligations remain scoped. The sales workbook keeps payout reconciliation in a supporting sheet. See [[phases/10.29O.6G.4.1-financial-ui-simplification-lab-reset/CONTEXT|Phase 10.29O.6G.4.1]].

Credit Monitoring shares summary labels and historical visibility rules between renderer and Electron print. Sale Remittance presents server-calculated Cash after Voids, confirmed deductions, and remittable values. See [[phases/10.29O.6G.4-cash-only-refund-reporting-reconciliation/CONTEXT|Phase 10.29O.6G.4]].

The Refund details grid groups each label over its value. History routes pending payouts to the same authorized handover step.

The shared Refund UI separates recorded history from posting eligibility. The header groups the Refund actions on the right, and Cash totals use aligned label/value pairs below it, and Refund and Restock Qty reuse the shared accessible input error and shake behavior. Restock Qty reserves room for its inline error beside the fixed-width input.

Orders, POS O.R. History, and MISC share one Cash Refund workspace. It moves from signed review and recording to authorized handover in the same dialog. Electron fetches the currently authorized Refund before preparing its document. See [[phases/10.29O.6G.3-simplified-cash-refund-ui-receipt/CONTEXT|Phase 10.29O.6G.3]].

The active Refund backend accepts eligible unremitted Cash and Cash MISC and creates pending payouts funded from the original Order’s unremitted Cash. Posting validates remittance under the same Order lock used by Sale Remittance. Exact authorized replay runs before new-posting eligibility. Previous Accounting-funded and Credit records retain historical reconciliation and confirmation gates. See [[phases/10.29O.6G.4.2-unremitted-cash-refunds-cashier-report/CONTEXT|Phase 10.29O.6G.4.2]].

## Cash-only Refund revision

New Refunds will use the existing Refund ledger, Cash obligation, and separately confirmed handover. Persisted Credit adjustments, reports, and historical documents remain authoritative. O.6G.1 defines the architecture, and O.6G.2 enforces it in the backend. Use [[phases/10.29O.6G.1-cash-only-refund-architecture/CONTEXT|Phase 10.29O.6G.1]] for the workflow, compatibility, and reporting plan.

## Existing O.6A–F implementation

The Refund write boundary requires a server-signed settlement preview bound to the actor and Order. Current bearer sessions and Station assignment are checked under the mutation lock. See [[references/refund-security-verification]].

Refund financial reports share Station-scoped economic Refund and confirmation-date payout queries. Multi-query financial reports use consistent read snapshots. See [[phases/10.29O.6E-refund-financial-reporting-reconciliation/CONTEXT]] for each report basis.

O.6D adds shared Refund dialogs inside O.R. and MISC transaction details. A cancellable server preview uses the same calculation as posting. Electron accepts a Refund ID and fetches authorized Laravel detail before rendering. See [[phases/10.29O.6D-refund-ui-receipt-printing/CONTEXT]].

Refund records remain separate from the original Order and use a dedicated Manila-date sequence. `RefundPostingService` shares historical calculation, authorization, and idempotency across Cash, Credit, MISC, and eligible partially voided sales. A positive cash component creates a separate pending payout obligation. Positive restock uses the original Station stock balance and creates a linked `REFUND_RESTOCK` movement in the same transaction. Credit balances subtract receivable reductions and Sale Remittance subtracts applicable confirmed payouts. See [[references/refunds]].

## Phase 10.29O.6 — Stakeholder Feedback & Print Standardization

Daily Reading presents pre-discount amounts after applicable voids, Subtotal, the count and amount of stored Senior Discounts, and the unchanged net TOTAL. Daily Reading, Cashier Report, Credit Monitoring and POS receipts share a Manila timestamp and actual page numbering in Courier New. See [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]].


## Current Manager policy

[[phases/10.29O.4G-full-manager-operational-authority/CONTEXT|Phase 10.29O.4G]] supersedes the earlier O.4A–O.4F restrictions on Product creation, editing and approval, Production takeover and confirmation, global Customer Credit Limit editing, and local Production notifications. The earlier phase records describe their original behavior.


Phase 10.29O.4F reviews the shared Laravel role and Station boundaries across the Manager workspace. Manager-sensitive mutations recheck the active role and assigned Station under the User lock before operating on protected records. User Management rechecks target authority under the target lock. Station reassignment revokes existing tokens.

Phase 10.29O.4E uses the shared workspace routes for all 16 Manager modules. The Manager Dashboard reads an assigned-Station count from existing Production records. Daily Reading derives Manager and Costing scope from the authenticated Station and reuses the existing calculation and print IPC. The workspace remounts by authenticated account, role, and Station.

Phase 10.29O.4D grants Manager access to the shared Credit Payment write path. The transaction checks the Manager’s current authority under a shared User lock, takes the same Customer lock as Credit checkout, and then locks the recorded Order for validation and posting. The POS Customer lookup returns global available credit for checkout. Customer Management balances for Manager and Accounting use the authenticated Station.

Phase 10.29O.4C enables Manager access through the shared Product, Price, Production, and personal notification routes. Manager Price and Production writes reuse the existing transactions. Each new Manager operational mutation rechecks active role and assignment under a User row lock before applying Station and ownership checks.

## Manager authority target

Phase 10.29O.4A defines Manager as the administrator of its assigned Station with future, explicitly enabled Cashier, Accounting, Production, and Costing coverage. Admin retains system-wide authority. The six roles and authenticated Station binding continue to drive Laravel authorization. Phase O.4B enables subordinate administration through the shared User API and page, with role and Station checks before a mutation and under the row lock. Persisted role or password changes revoke tokens. The current route and UI permissions and the planned rollout are recorded in [[references/manager-authority]] and [[references/manager-authority-matrix]].

Phase 10.29O.2 uses one eligible Order population for Cashier Report item rows and cashier totals. It includes regular and MISC sales paid by Cash or Credit / Utang. It reads recorded Station and Cashier, immutable item snapshots, and void records. The shared page, F11, and authorized print output reuse the same response. See [[references/cashier-report]].

Phase 10.29O verified the final six-role release in the supported Laravel and Electron stack. The Electron backend address is build-time configuration: the renderer content security policy adds the HTTP(S) origin from `VITE_API_BASE_URL`; Laravel CORS allows the application's secure `pos://app` origin. Context isolation, sandboxing, and the typed preload bridge remain active. See [[phases/10.29O-end-to-end-verification/CONTEXT]] for actual readiness.

Phase 10.29N uses shared renderer workspace metadata for sidebar visibility and direct route guards. Laravel remains authoritative for role, Station and action access. The protected shell scopes component state to the authenticated user, role and Station, and the API client uses the originating token when handling a late 401.

Phase 10.29L reuses the Cashier Report API and view for Costing. Station scope is enforced before grouping historical Order Items or resolving Cashier options.

Phase 10.29K derives Accounting financial scope from the authenticated Station. Order-based history and payments use the persisted Order Station. Dashboard, report metadata and export rows, and Customer balance queries follow that boundary.

Daily Reading printing uses the report-specific `dailyReading:print` preload bridge. Electron Main validates and renders the authorized report snapshot in a sandboxed print window using the shared Windows dialog lifecycle.

Daily Reading uses a dedicated read-only endpoint and a single grouped query over Station/date Orders. It reuses the existing effective-amount expression and returns decimal strings.

Phase 10.29H reuses `operational_notifications` for recipient-specific Production events inside the existing transition transactions. Notification responses authorize the linked Production record before returning its content.

Phase 10.29G aligns Production, checkout, and spoilage around Station-first locking followed by ordered balance and Product locks. Production takes the exclusive Station lock for first-balance creation.

Phase 10.29F connects Production review to the existing Product and Station Price endpoints. Confirmation retains a separate, atomic stock-posting transaction.

Production users can create Products that are immediately eligible for drafts. Costing confirms the quantities after submission. The active Product requirement and the approval gate for legacy Pending Products still apply before stock is posted.
## Architecture

> Phase 10.29D (2026-12-03): Production is the active domain and API/UI route (`/api/productions`, `/productions`). The application uses `Production` and `ProductionItem`, `DRAFT → PENDING_CONFIRMATION → CONFIRMED | CONFIRMED_WITH_VARIANCE`, recorder ownership, same-Station Costing confirmation, and Admin global access. Manager has no Production access. To preserve IDs, foreign keys, historical `DEL-*` numbers, notifications, and ledger references, these models intentionally retain `item_deliveries`, `item_delivery_items`, and legacy physical columns as a compatibility storage layer. New records use `PRD-*`; new stock entries use `PRODUCTION` movements. Historical `DELIVERY` rows and old stored statuses remain readable. See [[references/production|Production Workflow]].

> Phase 10.29C.1 (updated 2026-12-03): This remains a development database, so Product approval columns and restrictive foreign keys are defined directly in `create_items_table`. The temporary forward reconciliation migration was removed and MySQL was rebuilt with `migrate:fresh --seed`. Physical MySQL metadata, all six role/Station assignments, Price constraints, clean installation, and transactional runtime behavior were verified.

> Phase 10.29C (2026-12-02): `items` remains a global Product master with independent `approval_status` and `is_active`. Production creates Pending requests with creator and request Station metadata; Costing can review and approve only its Station's Pending requests, while Admin has global approval authority. Approval records actor/time but creates no Price, inventory, or Production confirmation. POS and Price options require Approved + Active; checkout rechecks approval under its existing lock. Product deletion is unavailable; Admin controls activation.

> Phase 10.29B (2026-12-02): Product identity remains global, while selling-price authority is `prices.station_id + prices.item_id`. Admin manages any explicit Station; Costing is server-scoped to `users.station_id`; all other roles are denied Price Management. POS and checkout resolve exactly one active Price for the authenticated POS Station and never fall back across Stations. `order_items.unit_price` remains the immutable historical sale snapshot.

> Phase 10.29A (2026-12-02): `users.role` remains the sole authorization authority with active roles Admin, Manager, Cashier, Accounting, Production, and Costing. Admin is global; every other role derives operational scope from authenticated `users.station_id`, and `StationAccessService` rejects missing assignments with HTTP 409. Production replaces Delivery as the active user role while the historical Delivery domain and tables remain unchanged until Phase 10.29D. Accounting is now architecturally Station-scoped; deep query reconciliation is deferred to Phase 10.29K.

> Phase 10.28G (2026-11-26): Delivery workflow notifications remain recipient-owned rows in `operational_notifications`. Submission notifies each active Manager at the frozen target Station; receipt notifies the original sender inside the receipt transaction. Delivery history is scoped before search/filter/pagination: sender-owned for Delivery, non-Draft target-Station records for Manager, and global for Admin. See [[phases/10.28G-delivery-notifications-history/CONTEXT|Phase 10.28G]].

> Phase 10.28F (2026-11-25): Delivery variance is `quantity_received - quantity_sent`, calculated in integer hundredths. Receipt posts only positive actual received quantity to the frozen target Station and one positive DELIVERY movement per positive line; zero creates no stock row or movement. The target Station and existing balances are locked, and finalization remains atomic and exactly once. See [[phases/10.28F-delivery-variance-inventory/CONTEXT|Phase 10.28F]].

> Phase 10.28E (2026-11-25): Item Delivery follows `DRAFT → PENDING_RECEIPT → RECEIVED | RECEIVED_WITH_VARIANCE`. Locked submission revalidates the destination, nonempty lines, positive sent quantities, and active Items before freezing the Draft. Locked receipt confirmation atomically stores actual quantities, derives the final state, posts actual stock and matching DELIVERY movements, and notifies the sender. Final states are immutable and duplicate transitions cannot repeat side effects. See [[references/delivery|Delivery Workflow]].

### Phase 10.28B — Manager Cashier management (2026-11-24)

Phase 10.28D confirms Delivery as the global, non-Station-bound sender role on the existing `users` table. Delivery list/search/pagination and direct detail/update/submit access are constrained by `item_deliveries.delivered_by_id`. Operational Station and active Item lookup supports Draft preparation without granting master-data management. Receipt confirmation remains Admin or target-Station Manager only, so Draft/edit/submit cannot post inventory.

Manager User Management is one constrained view over `users`: only Cashiers whose persisted `station_id` matches the authenticated Manager are queryable or mutable. Search and pagination operate after that scope. Manager create/update forces Cashier role and the authenticated Manager Station; direct User IDs require both role and Station ownership. Admin retains the global form and policies. No separate Manager/Cashier model or permission layer exists.

### Phase 10.28A — Manager Station authorization foundation (2026-11-24)

Manager remains `users.role = manager` with exactly one assigned `users.station_id`; no Manager table or permission framework exists. `StationAccessService` derives Manager scope from the authenticated User for Station-owned queries and direct resources. Client Station parameters cannot broaden access, and Order detail/void paths now enforce the persisted Order Station before returning data or restoring inventory. Admin remains global; Cashier, Accounting, and Delivery behavior is unchanged.

### Phase 10.26A — Privilege retirement (current-state clarification, 2026-11-24)

`users.role` is the sole active authorization authority. Privilege and Privilege Assignment have no active navigation, pages, routes, APIs, resources, models, User relations, payload fields, selectors, or seed writes. The legacy `privileges` and `user_privilege` migrations remain physically present but inert; active application code never reads or writes them. Historical Privilege sections below describe retired behavior only.

### Phase 10.27 — Monthly End Inventory removal (2026-11-24)

Monthly End Inventory and its dependent reconciliation workflow are stakeholder-deferred and inactive. Their React routes/pages/services/types, Laravel routes/controllers/requests/resources/models/export path, and table-creation migration are removed. No operational role can count, finalize, reconcile, export, or freshly migrate a Monthly End report. Historical phase documentation remains design evidence only.

Operational inventory continues exclusively through Station Inventory and the existing SALE, VOID, DELIVERY, and SPOILAGE movements. Phase 10.27 adds no replacement count, adjustment, or reconciliation workflow. The Phase 10.22B, 10.22C, and Monthly End portion of 10.22D sections below are historical implementation records superseded by this decision.

### Phase 10.26 — Role + Station authorization and Delivery receiving (2026-11-24)

`users.role` authorizes Admin, Manager, Cashier, Accounting, and Delivery. `StationAccessService` applies Manager/Cashier Station scope; Privilege tables are legacy-only. Delivery Draft/submission stores sent snapshots but never stock. Target-Station Manager/Admin receipt locks the Delivery, stores actual quantities, derives variance, posts one actual-quantity DELIVERY movement, and closes it. Persistent notifications connect sender and receiver without granting authority.

### Phase 10.25 — MISC Payment and Cashier Report (2026-11-17)

MISC is an Order classification, not a second transaction aggregate. `orders.transaction_type = MISC` stores the Station/cashier snapshots inherited by every Order plus required `misc_reference_number` and `misc_payer_name`, plus optional `misc_description`. The existing atomic checkout owns Item snapshots, Senior discount, Cash or Credit, stock deduction, inventory movements, daily O.R allocation, and receipt data. Regular Sales reports filter `transaction_type = SALE`; MISC history reads the same immutable Order resources.

`CashierReportController` reads Order, Order Item, and void rows for a Manila period and one Station. Admin selects a Station. Other authorized roles derive Station from the authenticated account. The response groups Item quantities and line amounts after voids by historical actor, Item snapshot, Unit, and Unit Price. Each cashier Total includes Order-level discounts. Phase 10.29O.2 adds MISC item lines to the regular sales population.

React reuses `CashierReportView` in the Admin/Accounting page and the POS F11 modal. F8 opens an audit-details dialog without clearing the cart; applying it changes the current cart heading and checkout classification to MISC. Admin/Accounting receive a read-only MISC Orders page rather than a second creation path.

### Phase 10.24 — POS Transaction Controls and Legacy Workflow Refinement (2026-11-16)

Checkout remains the only sale writer. It now uses a fixed Non-VAT policy, stores independent Customer/Senior counts plus one optional Senior identity directly on `orders`, allocates O.R Numbers through `OfficialReceiptNumberService`, and keeps Item/stock writes atomic. Senior count is not bounded by Customer count; the calculated discount is capped at Subtotal. The legacy Tax Setting table and historical Order snapshots remain readable, but active Tax routes/UI and checkout configuration reads are removed.

`OrderVoidService` owns full and partial void transactions. It locks the Order, Order Items, existing void rows, and Station stock; appends `order_item_voids`; restores stock; and emits positive `VOID` Inventory Movements. The original Order, Item snapshots, and O.R are retained. Credit-payment, remittance, repeated/excessive, and partial Senior-discount voids are rejected.

`station_item_shortcuts` supports Station-scoped `shortcut*quantity` POS entry, bare-shortcut quantity-one entry, and the Alt+Z directory. The legacy `items.pos_shortcut` column remains available to the migration backfill. `orders.transaction_type` distinguishes regular sales from MISC Orders in the shared checkout and O.R sequence. Cash MISC appears in Sale Remittance, and Credit MISC participates in Customer debt and Credit Monitoring. Cashier Report includes MISC item lines, while Daily Reading and Sales Report keep MISC in their own category.

### Phase 10.23H — Security, Data Integrity, and Code Health (2026-10-26)

Inventory quantities now have one end-to-end two-decimal contract across validation, fixed-point calculations, model serialization, API resources, frontend inputs, reports, and tests. Values with a third fractional digit are rejected instead of being silently rounded by MySQL. Batch write endpoints cap submitted rows at 100. `items.reorder_point` remains active internally with default `10.00`; Product Management does not expose it, while backend Low Stock classification uses it across Stations.

Sanctum desktop tokens expire after 720 minutes. Any self-service or Admin password change revokes every token for the affected User and the frontend returns a self-updating User to Login. Final-Admin demotion/deletion is serialized with database row locks, and Users referenced by historical transactions or audit records return HTTP 409 instead of a foreign-key server error.

Sales Excel export streams Orders in bounded chunks while retaining eager-loaded display relationships and the existing full-filter totals. The Login slideshow does not auto-advance when reduced motion is requested, avoids automatic live-region announcements, and uses overlapping rendered images for a flicker-free opacity crossfade without redundant JavaScript preloading. These changes do not alter authorization roles, checkout authority, inventory movement semantics, report definitions, or hardware behavior.

### Phase 10.23UI — Sidebar Profile and Navigation (2026-10-22)

The shared navbar profile trigger displays the authenticated User's sex-based local avatar, readable name, and System Role. Its focused dropdown reuses current-user state for email, System Role, Station, My Profile, and Logout. My Profile separates avatar/name/email identity from left-aligned metadata cards and exposes an Edit icon. Edit mode calls authenticated `PATCH /api/current-user` and may change only the signed-in User's name, email, sex, and optional confirmed password; role and Station are excluded from validation and updates. The User model's hashed cast stores a changed password securely, and the returned User replaces frontend auth state immediately. Outside click and Escape close only the dropdown. Profile actions share consistent text and icon sizing. The navigation-only Admin sidebar groups existing modules under Main, Inventory & Products, Sales & Transactions, Reports, and Administration while preserving every existing role check and route guard.

The shared non-POS header uses the local CMU HomeStay logo, fixed `University HomeStay POS` identity, and a right-edge profile menu instead of a dynamic page title or standalone Logout. A compact shared footer identifies `Copyright © 2026 Software Development Department. All Rights Reserved.` on non-POS pages. The POS route retains its dedicated operational footer and does not render the shared footer.

The fresh `users` schema stores required `sex` as `male` or `female`; User Management creates and edits it and the existing User resource supplies it to authentication and management views. It selects the supplied local profile artwork only and does not change authentication, `users.role`, API middleware, or Cashier routing.

User lifecycle is status-based rather than destructive. `users.is_active` defaults true; Admin User Management can deactivate or reactivate another account. Deactivation revokes all bearer tokens and inactive credentials receive the same generic login failure as invalid credentials. User rows and historical relationships remain intact. Self-deactivation and deactivation or demotion of the final active Admin return HTTP 409.

### Historical Phase 10.22D — Excel Report Export (2026-10-22; Monthly End portion inactive)

Laravel generates Admin-only, read-only `.xlsx` workbooks for Sales Report and finalized Monthly End Inventory/Reconciliation. The Sales screen and export share one validated filter and query path; export omits pagination and therefore contains every matching Order. Financial values come from persisted Order totals and discounts. Monthly End export uses frozen Item and count snapshots plus persisted reconciliation audit metadata, never current Item names or live stock.

`openspout/openspout` 4.28 generates real workbooks synchronously on PHP 8.2 without the unavailable GD extension. The renderer requests authenticated files through the existing bearer-token API client and browser Blob download, preserving Electron `contextIsolation`, disabled `nodeIntegration`, and sandboxing. No database schema, queue, public URL, PDF, CSV, or printer path was added.

### Historical Phase 10.22B — Monthly End Inventory (2026-10-21; inactive)

The Admin-only `/monthly-end-inventory` module records a Station inventory count for one month and year. Creating a report snapshots every assigned `station_items` row, including zero-stock, inactive, and unpriced Items, into `monthly_end_reports` and `monthly_end_report_items`. The snapshot freezes Item code, name, unit, and the current two-decimal system count so later inventory or Item changes do not rewrite history. One report is allowed per Station and period.

Draft reports accept nullable two-decimal Physical Counts; null means uncounted and zero is a completed count. Variance and Short, Match, Over, or Uncounted results are derived from the frozen System Count. Finalization requires every Item to be counted and records the responsible Admin and timestamp. Finalized reports are read-only.

 Creation, draft saving, and finalization never change `station_items.quantity` and never create `inventory_movements`. Reconciliation is implemented by Phase 10.22C and finalized-report Excel export by Phase 10.22D; formal printing remains deferred.

### Phase 10.22A — Sales Reports (2026-10-21)

The Admin-only `/sales-report` page and `GET /api/reports/sales` endpoint provide a dynamic, read-only report over persisted `orders`. Summary values and the paginated transaction table share the same Manila date period, Station, Payment Method, and search filters. Periods are Today, Yesterday, This Week (Monday through the current Manila date), This Month (month start through the current Manila date), and an inclusive Custom Range. The default is This Month.

`orders.total_amount` is the financial source for Total, Cash, and Credit / Utang sales; Order count supplies Transactions and persisted `orders.discount_amount` supplies Senior Discounts. The endpoint aggregates in SQL, paginates newest-first, and eager-loads only table relationships. `GET /api/reports/sales/{order}` reuses the existing historical Order detail resource and `order_items` snapshots. Current Item prices, Station inventory, and inventory movements never determine report revenue.

Both endpoints use Sanctum and Admin middleware. The report creates no tables and performs no writes to Orders, inventory, movements, remittance, Tax Configuration, or Credit state. Credit / Utang means recorded Credit sales, not an Accounting Office balance. Existing nullable tax snapshots and the Senior Discount pending-accounting-rule presentation are preserved.

### Phase 10.21 — Non-VAT / Tax Foundation (historical; superseded by Phase 10.24)

This section records the original Phase 10.21 design. Phase 10.24 is authoritative: Tax Configuration is inactive, checkout is permanently Non-VAT, and legacy settings/snapshots remain only for history.

University HomeStay currently operates as `NON_VAT`. A singleton `tax_settings` record holds the Admin-controlled status, future reference VAT rate, responsible User, and timestamps. The default is `NON_VAT` with `12.00`; the configured rate is never charged while Non-VAT. `VAT_REGISTERED` exists only as a reserved database enum value and cannot be activated through the API or UI.

Checkout locks and reads the authoritative Tax Setting inside the existing transaction. Completed Orders snapshot `tax_status_snapshot`, `vat_rate_snapshot`, and nullable `vat_exempt_sales`. Normal Non-VAT Orders snapshot final `total_amount` as VAT Exempt Sales (X); no VAT is added and Item prices, Senior Discount, Cash, Change, Credit, inventory, movements, remittance, and Dashboard calculations remain unchanged. Snapshot fields are nullable for imported or otherwise legacy Orders whose historical tax context cannot be reconstructed safely.

Senior-discounted Orders snapshot status and rate but leave `vat_exempt_sales` null until the stakeholder confirms whether the exempt-sales presentation uses the original subtotal, final amount due, or another accounting basis. Receipt and detail views show a pending-rule fallback for these Orders and an unavailable fallback for legacy Orders. HTML receipt preview, Electron physical printing, O.R details, and F6/F7 details consume persisted Order snapshots; React and Electron do not calculate tax.

The compact `/tax-configuration` screen and `GET/PUT /api/tax-settings` endpoints are Admin-only. Updates validate a 0–100 percentage with at most two decimals, reject `VAT_REGISTERED`, serialize against checkout through the same row lock, and record `updated_by_id`. Full VAT charging, extraction, product classification, zero-rated sales, mixed classifications, VAT reporting, and automatic VAT registration remain deferred.

### Phase 10.20A — Admin Dashboard and Cashier landing (2026-10-11)

Admin lands on `/dashboard`; End User with the Cashier privilege and an assigned Station lands directly on `/orders` after login. The Admin Dashboard is an operational monitoring screen only, protected by the Admin route guard and the Admin-only `GET /api/dashboard` endpoint. Cashier POS exit goes to `/cashier-home`; Admin POS exit returns to `/dashboard`. Cashier Home is a minimal Open POS fallback without Admin navigation or KPIs; Logout remains available in the shared header. A nonempty POS cart requires an exit confirmation.

The dashboard endpoint returns the current Asia/Manila day, available Stations, persisted Order totals, and a paginated Today’s Sales list. Its selected Station scope applies to all aggregates and rows. Today’s Sales/Cash/Credit/transaction count use completed Orders from the Manila day, while Unremitted Cash counts all unremitted Cash Orders regardless of date. Low Stock counts positive Station Item balances at or below each Item's reorder point; Out of Stock counts balances at or below zero. Order detail uses the existing read-only O.R snapshot endpoint. Stations have no active/inactive status in the current schema, so every existing Station appears in the selector. No checkout, remittance, or historical O.R behavior changes.

Phase 10.20A.1 keeps this behavior and refines the presentation: the navigation-only sidebar is 232px, the Today’s Sales table has a dashboard-specific 1100px minimum width with internal horizontal scrolling, and valid dashboard data remains visible during filter refreshes. The profile dropdown is structured into identity, metadata, and actions. Cashier Home is an intentionally centered minimal workspace and Cashier still enters POS directly.

Phase 10.20A.2 simplifies the Dashboard presentation without changing data behavior. KPI cards contain label, value, and supporting text only. Dashboard scope remains Station; Today’s Sales retains only Payment Method and Admin pagination. Detailed searching remains in O.R Transactions, while the Dashboard API may retain harmless search support for compatibility.

The shared header contains fixed product identity and Logout. Admin profile access remains in the sidebar dropdown and centered My Profile modal. Cashier Home is a centered compact card with consistently left-aligned, text-only content and a lightweight three-row identity section.

The Login surface uses a balanced 50/50 desktop split with a local three-image slideshow on the left and a centered card on the right capped near 480px. Electron locks the renderer zoom to 100% so View or Ctrl+/- zoom cannot shrink the desktop UI. `LoginSlideshow` cycles every five seconds, crossfades overlapping image layers over 800ms, fills the visual panel with centered cover placement, and exposes keyboard-accessible indicators. Manual selection resets the timer; reduced-motion preference stops automatic rotation and animation. Captions are not an automatic live region, and no duplicate JavaScript preload effect is used. At narrower widths the slideshow is hidden and the card returns to a single-column layout.

### Current module boundary — Consignee removal (2026-10-09)

Consignee Management and the User-backed Consignment Account workflow are no longer active modules. The current schema has no `consignees` table and no `users.consignee_id`; the Laravel API and Electron React router expose no Consignee or Consignment Account endpoints or pages. Older sections describing Phases 10.5 and 10.6 are retained only as historical records and are superseded by this section.

`users` remains the single authentication and staff identity model for roles, optional Station assignment, cashier activity, deliveries, spoilage, privileges, and remittances. `customers` remains a separate business identity used by Credit / Utang Orders. A future consignment workflow requires fresh business analysis and an explicit architecture decision; it must not be inferred from the removed implementation.

### Phase 10.20D — AQ405A Cash Drawer Integration (2026-10-08)

The drawer is an AQ405A passive 12V RJ11 unit. It requires a compatible active USB-to-drawer trigger/controller between the Windows PC and its RJ11 cable; it must never be connected directly to a PC network port or driven through the EPSON LX-310. Normal closing is mechanical when the cashier pushes the drawer shut, and the physical key is outside the application workflow.

Cash drawer access is an Electron Main hardware concern exposed through a no-argument preload intent, `openCashDrawer()`. The renderer requests that intent once per authoritative completed Cash Order number. Credit / Utang, failed checkout, transaction viewing, receipt printing and reprinting, remittance, delivery, and spoilage never request drawer access. Drawer results are independent of the committed Order and receipt printing.

The USB trigger model, Windows representation, driver, and documented open command remain unknown. Electron therefore returns `not_configured` without touching USB, serial ports, shell commands, printers, or other devices. Controller-specific execution and an Admin-only manual Open Drawer action remain deferred until the controller is identified.

### Phase 10.20P.2 — Variable Receipt Feed Calibration (2026-10-08)

Physical print jobs retain the tested 32-column layout and use the selected printer driver's default paper form. The current LX-310 calibration uses a 67 mm print canvas, regular 10 pt Courier New, 1.25 line height, a 2 mm top margin, zero side/bottom margins, and no padding. Electron no longer overrides the driver with a calculated custom page size because the LX-310 ignored those dimensions.

Physical testing established that the LX-310 clips its first rendered line and advances to its configured form boundary after a Windows print job. The print document retains a leading calibration line so the institutional header remains visible. The header prints Central Mindanao University, University Homestay, Musuan Peak, Musuan, Maramag, Bukidnon, and TIN 621-400-000 on separate centered lines. Feed length is owned by the driver or printer configuration; raw ESC/P remains a separate follow-up if those settings cannot reduce the interval.

### Phase 10.20P.1 — Windows Printer Compatibility POC (2026-10-07)

The 58 mm HTML receipt remains the screen preview. Physical receipts use a separate black-only, monospaced, 32-column document with a 67 mm print canvas, generated from completed Order and Order Item snapshots. React sends structured data through a narrow preload bridge; Electron Main validates it, enumerates Windows printers, creates a sandboxed hidden BrowserWindow, and opens the native print dialog for explicit printer confirmation.

Printing starts only after checkout commits and cannot mutate or roll back the Order, payment, discount, stock, or Inventory Movements. Cash and Credit / Utang use persisted values; Credit omits Cash Received and Change; Senior Discount is not recalculated; O.R Number is omitted.

The POC uses Electron 44 `getPrintersAsync()` and `webContents.print()` with any printer exposed by Windows. EPSON LX-310 is the first intended physical test device, not a system requirement. Raw ESC/P, native printer packages, silent printing, database print state, Cash Drawer integration, and O.R generation remain deferred. Actual output depends on the selected Windows driver, paper, printable columns, margins, font metrics, feed behavior, printer capabilities, and peso-symbol support; until physical testing, output uses `PHP`.

### API-only backend cleanup (2026-10-07)

Laravel serves the API routes and the framework `/up` probe only. The Electron React application in `frontend/` is the sole UI and asset build, so the backend has no Blade welcome page, web route, Vite/Tailwind pipeline, or Node package manifest. The default queue connection is `sync`; no worker or queue persistence schema is part of a fresh database. `composer dev` starts only `php artisan serve`.

Consignee create and update intentionally share `StoreConsigneeRequest` while their input contract remains identical. Dead React placeholders, an unused Station assignment form, and the unused frontend health client/type are absent rather than retained for speculative reuse.

### Repository and POS viewport cleanup (2026-10-06)

The unused vendor master-data module has been removed completely. No table, migration, Eloquent model, request, resource, controller, API route, React type, service, feature component, page, route, navigation entry, icon mapping, test, or documentation contract remains. The empty development table and its migration ledger entry were removed after confirming it contained no records.

On desktop widths above 1150px, the POS page is constrained to the application viewport. The masthead and action footer remain fixed within the POS flex layout, while Available Items and Current Order use bounded internal scrolling. At responsive widths, the columns stack and the application returns to normal document scrolling.

### Quantity precision schema update (2026-10-06)

Phase 10.23H completes the earlier schema work from commit `d60b26d`: Station balances, Order Item quantities, Inventory Movement quantity changes, Delivery Item quantities, Spoilage Item quantities, and Monthly End counts use two decimals end to end. Laravel validation and frontend fixed-point parsing reject a third fractional digit. Phase 10.23H.5 retains that precision contract while restoring the Item reorder point directly in the original creation migration.

### Phase 10.19.4 semantic table status colors (2026-10-06)

Table statuses use the shared compact Badge tones and always retain visible text. Product and Price show Active in green and Inactive in red; inactive Price history records also use a subtle red full-row background. Sale Remittance shows Remitted in green and Not Remitted in amber; remitted records also use a subtle green row background while pending records retain the normal row background. Admin and POS inventory tables highlight the full row with a subtle red background when stock is low or out.

Station Inventory, the POS Available Items table, and the POS F12 inventory dialog share one stock presentation component. Zero or negative balances display Out of Stock in red; positive balances at or below the Item's reorder point display Low Stock in amber; balances above the threshold remain plain. The POS resources expose the shared Item rule as status metadata, while stock authority, availability, and checkout validation remain unchanged.

Paginated administration modules share a Rows per page selector with 10, 20, 50, and 100 choices and default to 10 in the UI. The backend validates page sizes centrally and caps selectable administrative requests at 100. POS Available Items, Customer selection, F6, F7, and F12 request a fixed 15 rows without showing a size selector so the operational layout stays compact.

### Phase 10.19.3 58 mm HTML receipt preview (2026-10-06)

The completed checkout response feeds a repository-owned HTML `PaymentReceipt`; checkout and receipt presentation remain separate. The receipt uses the persisted Order and Order Item snapshots returned after commit, so later Product names and active Prices cannot rewrite historical display.

The receipt targets a 58 mm-class thermal roll with a fixed 52 mm content width and compact 2.5 mm padding. Its height is content-driven: Item names wrap, Item rows remain two-line thermal layouts, and long Orders extend vertically inside a keyboard-focusable preview limited to 70vh. The modal title is Receipt Preview, its header X closes the dialog, and its only footer action is Print Receipt.

Print Receipt uses the renderer's standard `window.print()` dialog and receipt-specific print CSS. Print mode hides application chrome, keeps the receipt at 52 mm within a 58 mm print region, removes preview scrolling, and allows the full content to flow. `@page` uses automatic sizing because exact continuous-paper behavior remains dependent on the selected printer driver and roll configuration. No Node access, Electron printer IPC, Cash Drawer integration, or automatic printing is introduced.

### Phase 10.19.1 Senior Citizen discount (2026-10-05)

Senior Citizen discount is an Order-level adjustment inside the existing protected checkout. The authoritative formula is `(Order Subtotal / Number of Customers) × 20% × Number of Senior Citizens`. Laravel calculates the rational discount in integer cents and rounds half-up once to the nearest cent; for example, ₱100 / 3 customers / 1 Senior produces ₱6.67.

`orders.subtotal_amount` preserves the authoritative pre-discount total, `discount_amount` preserves the calculated discount, `total_amount` remains the final payable amount, and nullable `customer_count` / `senior_count` preserve the inputs. Order Item Price and subtotal snapshots remain pre-discount values. Cash validation and Change use the final total; Credit Monitoring, Sale Remittance, and O.R Transactions continue reading the persisted final `total_amount`.

The React calculation is preview-only and uses integer cents. Cart or Price changes recalculate the preview from the current subtotal and saved counts. Inventory deduction and SALE movement quantities remain based only on sold quantities.

### Phase 10.19 O.R Transactions, superseded by Phase 10.23A numbering (2026-10-05)

O.R Transactions are a read-only representation of completed POS Orders. They do not use a separate business header table: `orders` remains the transaction header, `orders.or_number` stores the customer-facing O.R Number, and `order_items` preserves historical Item snapshots. `official_receipt_sequences` owns only the locked daily counter used during atomic checkout.

The standalone Admin page and POS F6 dialog share the same Order resources and query rules. Both include Cash and Credit / Utang Orders, support Customer, Station, Cashier, and Order-number search, use inclusive Asia/Manila calendar-date boundaries, and paginate at 10 records. The Admin page may view all Stations or filter one Station. POS F6 always derives its Station scope from the authenticated User and rejects cross-Station detail access, including for an Admin operating POS.

O.R Transactions never create or alter Orders, inventory, Inventory Movements, payment data, Customer assignments, remittance state, or Credit settlement. Credit Monitoring owns Credit / Utang balances and immutable payments; Sale Remittance remains the Cash-only remittance workflow. Physical receipt printing follows the current Electron printing boundary and still requires final hardware validation.

### Phase 10.18.1 Product and inventory boundary cleanup (2026-10-05)

`items` is the product master and no longer stores a quantity. It defines Item identity, unit metadata, status, and the transitional initial-price field. Product creation and editing do not create a Station balance or Inventory Movement.

`station_items.quantity` is the only current stock balance, independently scoped by Station and Item. Item Delivery creates or increases that balance and writes positive DELIVERY movements. POS checkout decreases it with negative SALE movements. Spoilage decreases it with negative SPOILAGE movements. Station Inventory and F12 read this balance; they do not own a second stock value.

`inventory_movements` remains the audit ledger for recorded stock changes. The ADJUSTMENT type and backend compatibility remain available for the existing controlled adjustment path, while Product Management exposes no stock-entry or correction control. Current selling prices come from the active `prices.amount`; Order and Delivery detail rows preserve immutable transaction snapshots.

### Phase 10.18 Sale Remittance (2026-10-01)

Completed Cash Orders are the Sale Remittance source of truth. `orders.remitted_at` derives Not Remitted/Remitted status and nullable `orders.remitted_by_id` records the Admin who performed the irreversible administrative action. The list excludes Credit Orders and loads Customer, Station, Cashier, and remitting User without per-row requests.

Batch remittance validates IDs, sorts and locks Order rows inside one database transaction, recalculates the authoritative total from stored Order amounts, rejects stale or ineligible batches atomically, and changes only remittance metadata. It does not modify Order financial snapshots, Station inventory, or Inventory Movements. Sale Remittance is separate from Checkout and from external Credit settlement.

Dashboard snapshots reuse Order-level remittance eligibility. The pending Cash Refund notice consumes the distinct held Order count and the associated pending Cash payout amount from the reporting service. It presents the held amount as the remaining remittable value of those Orders and links to the existing Station-scoped O.R. payout queue. The Accounting Dashboard separately displays pending cash obligations outside current remittance.

### Historical Phase 10.17 Privilege and Privilege Assignment (2026-10-01; retired by Phase 10.26A)

`users.role` remains the authoritative application authorization boundary. Laravel's `admin` middleware and the React role routes continue to use only the existing `admin` and `end_user` role values.

`privileges` stores simple business classifications. `user_privilege` provides a many-to-many relationship, so a User can have several Privileges and one Privilege can classify several Users. Assignment synchronization runs atomically. These records do not grant routes, change sidebar visibility, or synchronize `users.role`; an End User assigned the business Privilege named `Admin` remains an End User for authorization.

Admin-only `/api/privileges` endpoints provide paginated search, create, and edit. Deletion is intentionally omitted to preserve assigned definitions. Admin-only `/api/privilege-assignments` endpoints list Users with assignments and replace one User's assignment set. User deletion cascades current pivot rows so existing User Management deletion remains valid, while Privilege deletion is restricted at the database boundary.

The confirmed sidebar entries Privilege Assignment and Privilege are enabled. Sale Remittance and O.R Transactions remain deferred.

### Phase 10.16.1 compact UI and Station Inventory summary (2026-10-01)

Shared Modal focus initializes only when a dialog opens. The component keeps the latest close callback in a ref, automatically focuses the first enabled body control unless a caller supplies `initialFocusRef`, and restores the prior control on close. Controlled field rerenders and AJAX option refreshes no longer refocus the dialog container or interrupt typing.

Inventory quantity storage and calculations use exact hundredths with `DECIMAL(12,2)`. Manual quantity entry in POS, Item Delivery, Spoilage, Station Inventory, and Monthly End accepts at most two decimal places; the backend rejects a third fractional digit. Display formatting may remove trailing zeroes without changing stored precision.

The Spoilage reporting dialog uses a compact two-table layout: Available Station Items with individual and master checkboxes on the left, and Selected Spoilage Items with editable quantities on the right. Station, Item search, selectable Manila Incident Date, and Remarks remain presentation over the existing Phase 10.14 transaction. The authenticated actor, snapshots, stock validation, locks, negative SPOILAGE movements, and rollback behavior remain authoritative.

Spoilage accepts an optional explicit Manila `incidentDate` for delayed reporting. The current UI always sends the selected date, defaults it to today, and disallows future dates. The API rejects future dates, persists a backdated incident at the selected Manila calendar day, and uses that date in `SPLYYYYMMDD######`; omitted dates remain compatible with server-time creation.

Station Inventory is a read-only stock monitoring module. Item Delivery is the supported workflow for introducing Item stock into a Station. Station Inventory provides Station selection, Search, pagination, View Spoilage, and the columns Description, Item Code, Qty, Sold, Spoilage, and Remaining Qty. View Spoilage routes to the existing Spoilage Management history scoped to the selected Station; it does not duplicate Spoilage logic. Station Inventory exposes no Assign, Edit, Remove, Delivery, Status, or Actions column. Existing backend inventory mutation capabilities remain implemented but are not part of this monitoring UI.

Item Delivery establishes a missing StationItem or increases an existing one, records a positive DELIVERY movement, and commits its header, snapshot details, balance update, and movement atomically. Its delivery form presents Station and Receiver followed by Item search, side-by-side Available Items and Selected Delivery Items tables, and editable two-decimal manual quantities before confirmation. Completed deliveries remain read-only and use compact detail viewing.

Price Management presents a compact read-only history table with Item Code, Item Name, Price, and Status; its Date and Action columns are not displayed. The Add Price workflow remains available and activates the newly added Price. The existing historical activation API is retained.

The shared Table, Button, Badge, Input, and Modal styling now follows a compact legacy-inspired desktop density while preserving the React/Electron component architecture, CMU green/yellow branding, keyboard focus indicators, and responsive overflow. Table headers use compact medium-weight text; all table body data is regular weight. Conventional row actions use compact Lucide icons with `aria-label`, title text, focus, disabled, and destructive states. Primary confirmation and form actions retain text. Read-only Customer and Credit tables intentionally have no invented actions.

Admin Station Inventory exposes Description, Item Code, Qty, Sold, Spoilage, and Remaining Qty. F12 exposes Item, Code, Unit, Sold, Spoilage, and Remaining. `station_items.quantity` remains the authoritative Remaining Qty. Sold and Spoilage are exact grouped absolute sums of recorded SALE and SPOILAGE movements without N+1 queries. Qty is a reconciled available/base quantity calculated in decimal SQL as `Remaining Qty + Sold + Spoilage`; therefore `Qty - Sold - Spoilage = Remaining Qty` even when DELIVERY, signed ADJUSTMENT, or a pre-ledger opening balance affected the authoritative balance. Qty is not `items.quantity`, is not a separately stored balance, and must not be interpreted as recorded deliveries alone.

Movement summaries cover only records written since inventory movement tracking began. Existing balances may therefore show zero Delivered, Sold, or Spoilage while still showing a nonzero authoritative Remaining Qty. No Orders were replayed and no historical movement rows were fabricated. F12 remains scoped to the authenticated User's Station, includes inactive and unpriced assignments, exposes no write action, and preserves the POS cart.

### Current POS layout and in-place cashier actions (2026-10-01)

The POS uses a full-width cashier layout with the existing green/yellow branding. The left column shows Available Items with inline, paginated AJAX search results and no food image. Its table shows Name, Item Code, Available stock with its unit (for example, `8 bottle`), Unit Price, and an icon-only Add action. Item names are regular weight. The current Order and payment panel remain on the right; Current Order has a separate Item Code column, regular-weight Item names, and icon-only pencil and trash actions for each cart line. The live Manila clock sits at the left of the bottom action strip. The shared application top bar and sidebar are hidden on POS and return when the cashier exits to Dashboard; the POS masthead supplies its own branding.

`GET /api/pos/items` keeps its authenticated Station scope, active-Item and single-active-Price rules, 10-row pagination, and name/code search. A blank search shows the first page. Exact Item code matches rank first within a search so Enter can add one unit from the first page; name matches are selected from the list. Zero-stock Items remain visible with a disabled plus icon and an out-of-stock tooltip, but cannot be added. Icon-only actions have item-specific accessible labels and tooltips. A search failure appears at the field without hiding the cart or payment area. Adding an Item clears the search for the next entry. F12 remains the separate read-only inventory dialog, including inactive and unpriced assigned stock. Change Quantity selects the existing value on open, accepts ordinary text editing and Backspace, and uses one-unit up/down controls while retaining at most two fractional digits. Enter submits through the same validation as Update. POS noninteger quantities preserve hundredths while whole numbers display as `2`. POS dialogs use their header X to cancel or close, without duplicate footer actions.

The payment panel has plain-text Cash and Credit / Utang controls. F3 selects Cash and focuses Pay when available. Pay prompts for Cash Received when the tender is missing or below the order total. The cash dialog shows Order Total and live Change. Confirming sufficient tender focuses Pay with Cash Received and Change shown read-only in the panel. F4 opens Customer selection when required and focuses Pay once the Customer is selected. Cash and Credit use the same checkout API and server safeguards. See [[references/pos-keyboard]].

The footer exposes only working actions: F7 opens a read-only current-Station transaction dialog with Order details, F9 edits a cart line's quantity (using a line picker for multiple items), F10 starts a new Order, F12 opens read-only current-Station inventory, and Esc exits POS. New Order and Exit POS confirm before discarding an unpaid cart. F7 and F12 leave the cart intact. Discount, O.R Transactions, and F8 Credit Transactions remain deferred and are not shown as working buttons.

F7 reuses `GET /api/orders` with search, date filters, and pagination, then `GET /api/orders/{order}` for read-only detail. Admin POS sends its current `station_id` filter; Cashier Order requests are scoped to the signed-in Station by the server. F12 reads all assigned stock, including inactive or unpriced Items, through authenticated `GET /api/pos/station-inventory`; the server derives the Station from the User, supports search and 10-row pagination, and returns 409 for an unassigned User. The sellable `GET /api/pos/items` list retains its separate active-Item and single-active-Price rules. The inventory dialog exposes no stock editing.

### Phase 10.16 POS Credit / Utang checkout

The existing POS checkout accepts Cash or Credit / Utang through the same transaction. Cash requires `cashReceived` and permits a Walk-in Order with `customer_id = null`; the server computes change. Credit requires an existing `customerId`, stores `payment_method = credit` and the Customer FK, and leaves `cash_received` and `change_amount` null. Both cash columns are nullable in the original Orders creation migration; existing Cash Orders retain their values. There is no second checkout engine or Credit table.

Both methods lock StationItem and Item rows, resolve the single active Price, compare the displayed Price, calculate authoritative totals, create Order and OrderItem snapshots, deduct Station stock, and write negative SALE movements atomically. Stale Price returns 409 before writes; insufficient stock also prevents writes. A paginated, searchable Customer selector reuses authenticated `GET /api/customers`; Customer creation and Credit Monitoring remain Admin-only. Completed Credit Orders appear in Credit Monitoring directly from Orders. Its Total Amount is recorded Credit sales, not an outstanding balance. Customer Balance and settlement belong to the separate Accounting Office system and are not calculated or stored here.

After successful checkout, POS displays a receipt-style confirmation using the returned immutable Order summary. It shows CMU HomeStay and Station, transaction number, each Item name, quantity multiplied by snapshot Unit Price, line price, Total Price, and the purchase thank-you message. Credit receipts also identify the selected Customer. This is an on-screen receipt preview; printer hardware integration remains deferred.

### Phase 10.15 Customer and Credit Monitoring architecture

`customers` is distinct from Consignees: a Customer purchases on credit, while a Consignee participates in the separate consignment account workflow. Customer stores only name and address. `orders.customer_id` is nullable for cash/Walk-in Orders and restricts deletion when linked; a credit Order requires a Customer through the Order model invariant. Existing cash checkout remains unchanged. No credit checkout UI or endpoint exists yet.

Credit Monitoring reads existing `orders` with `payment_method = credit`, joined to Customer, Station, and Cashier. The UI displays MOP as Utang. Age is calculated from the Order date to today's date in Asia/Manila calendar days; it is not stored. Date filters use inclusive Manila dates. Total Amount sums all matching recorded credit sale totals in integer cents before pagination. This is a transaction total, not an outstanding balance. The Customer Balance column displays unavailable because Accounting Office settlement data is not represented in the POS database. The separate Accounting Office system owns settlement/payment; this POS has no settlement action or guessed integration. Orders use the compact `ORDYYYYMMDD######` identifier, with no separate O.R number.

The confirmed sidebar order remains unchanged; Customer Management and Credit Monitoring are now enabled Admin modules. Credit Monitoring is read-only. Existing inventory, Price, Delivery, Spoilage, and cash checkout paths are unchanged.

### Phase 10.14.1 confirmed legacy-facing sidebar

Admin navigation follows this exact visible order: Dashboard, POS, Product Management, Station Inventory, Credit Monitoring, O.R Transactions, Stations, Privilege Assignment, Customer Management, Privilege, Price, Sale Remittance, Item Delivery, User Management. It uses the existing green/yellow brand tokens and Lucide icons. The top area reserves space for the unavailable original logo and displays authenticated Username and User Privilege. Technical `end_user` displays as Cashier; database role values are unchanged.

Product Management maps to the Item domain (`/items`); Stations to Station (`/stations`); Price to Price (`/prices`); User Management to User (`/employees`). Credit Monitoring, O.R Transactions, Privilege Assignment, Customer Management, Privilege, and Sale Remittance are visible but disabled as Coming Soon. Cashier navigation contains only Dashboard and POS. Spoilage, Transaction History, Consignee Management, and Consignment Account remain implemented and routable outside the confirmed sidebar. No schema or business logic changed in this UI phase.

### Phase 10.14 current Spoilage architecture

`spoilages` headers belong to a Station and authenticated recording User; `spoilage_items` hold multiple Item lines with code, name, and unit snapshots. The Spoilage number is separate from POS Order and Item Delivery references. Spoilage is read-only after completion.

The Admin selects Items from that Station's `station_items` with positive stock, including inactive Items that still physically remain. No active Price is needed. Submission locks StationItem rows by Item ID, then Item rows, matching checkout and Delivery. It rechecks current stock, returning 409 with current availability when any requested deduction exceeds the locked balance. One transaction writes the header and details, decreases authoritative `station_items.quantity`, and records negative `SPOILAGE` movements referenced to detail IDs. `items.quantity` stays transitional and is not updated. Historical details remain readable after Item edits or deactivation.

### Phase 10.13 current Item Delivery architecture

Admin Item Delivery uses `item_deliveries` headers and `item_delivery_items` details. Each header belongs to a destination Station, the authenticated User who delivered, and an End User receiver assigned to that Station. Details identify Items by ID and keep item code, name, and unit snapshots for readable history after Item edits. `delivery_number` is independent of POS `orders.order_number`; Delivery is not a POS Order.

Submission locks the Station row to serialize first-time assignments, then existing StationItem rows and Item rows in the same order as checkout. One transaction creates the header and details, increases `station_items.quantity`, and writes positive `DELIVERY` movements linked to delivery detail IDs. The unique `(station_id, item_id)` constraint is the final protection against duplicate balances. Delivery does not update transitional `items.quantity`, does not require a Price, and has no edit or delete API. Active Items only can be delivered; past details remain readable when an Item is later deactivated.

### Phase 10.12 current pricing architecture

`items` has many historical `prices`; one active Price is the current selling price. Admin Price Management lists history, creates a replacement active Price, and reactivates an older record. Both changes lock the parent Item row and switch active flags in one `DB::transaction()`. Same-amount creation is rejected. There is no normal Price delete route. Application locking enforces the one-active rule for supported write paths; direct database writes can bypass it.

The POS inventory endpoint includes an Item only when it is active, belongs to the authenticated Station's `station_items`, and has exactly one active Price. Checkout locks StationItem and Item rows, resolves active Price records, compares their amounts with each cart line's `expectedUnitPrice`, and returns HTTP 409 with `currentPrices` if a displayed price changed. The frontend keeps the cart, updates displayed prices, refreshes POS data, and requires Pay again. Successful checkout snapshots the active amount into `order_items.unit_price` and writes stock and SALE movements atomically.

`items.price` remains a transitional legacy column for initial Item creation and historical backfill; Price Management changes do not synchronize it. It is not used to price new sales. Existing Item editing shows the active Price read-only. `items` has no quantity column; `station_items.quantity` is authoritative stock. Earlier sections below describe their historical phase state.

### Phase 10.11B current schema

The repository's current migrations and code supersede older phase descriptions below. `items.is_active` defaults to true; inactive Items retain station assignments and historical Orders but are excluded from new POS listings and checkout.

`prices` stores Item price history. Existing Items receive one active Price from `items.price` during migration. Item Management price changes create a new active record while deactivating the previous record under an Item row lock. The price resolver rejects zero or multiple active records. **Checkout and POS item responses still use transitional `items.price`** pending reconciliation of all write paths. `order_items.unit_price` remains the sale snapshot. Direct model or SQL edits to `items.price` can diverge from `prices` and must be eliminated before checkout switches.

`station_items.quantity` remains the authoritative current balance. `items.quantity` is transitional global quantity and is not synchronized. From Phase 10.11B onward, checkout records negative SALE movements linked to Order Items, and Admin balance edits record signed ADJUSTMENT movements in the same transaction as balance updates. Historical Orders are not backfilled into movements. Initial StationItem assignments and removals without movements are outside this ledger boundary; an assignment with movement history cannot be deleted.

Future Item Delivery is separate from POS Orders and should use an explicit `delivery_number`. Once its business rules are confirmed, completion should atomically create delivery records, lock or safely create station balances, add stock, and write positive DELIVERY movements. This workflow is not implemented.

> System architecture and technical structure of the University HomeStay POS and Inventory System.

### Project Documentation

- [[PRD]]
- [[Rules]]
- [[Requirement]]
- [[HandOff]]

---
## Related Documentation

- Product requirements → [[PRD]]
- Development conventions → [[Rules]]
- Technical requirements → [[Requirement]]
- Development handoff → [[HandOff]]



# 1. Project Overview

The University HomeStay POS and Inventory System is a Windows desktop application intended to modernize the existing University HomeStay POS system.

## Repository layout

```
POS/
├── frontend/     # Electron + React + TypeScript + Vite
├── backend/      # Laravel 12 API (University HomeStay POS API)
├── POS Memory/   # Obsidian documentation (not runtime code)
├── README.md
└── .gitignore
```

Runtime paths:

```
React Renderer
      │
      ├──────── IPC ────────→ Electron Main
      │                            │
      │                            └── Hardware (printer / cash drawer later)
      │
      │ HTTP
      ▼
Laravel 12 API
      │
      ▼
MySQL / MariaDB
```

- **HTTP API** — application data, authentication (later), business rules, inventory, orders, users
- **Electron IPC** — printer, cash drawer, native Windows integration, desktop-specific functionality

Do not mix IPC with Laravel API responsibilities. Do not use IPC as the Laravel communication mechanism.

Frontend API base URL (Vite, non-secret):

```
VITE_API_BASE_URL=http://127.0.0.1:8000
```

Configured in `frontend/.env` / `frontend/.env.example`. Centralized client: `frontend/src/services/apiClient.ts`. The application health endpoint is `GET /api/health`.

Renderer origins are intentionally explicit:

- Development: `http://localhost:5173` or `http://127.0.0.1:5173`
- Packaged Electron application: `pos://app`

The packaged application registers `pos` as a standard, secure Electron protocol and serves the built renderer from `pos://app/index.html`. Laravel CORS allows that exact origin. Do not switch the packaged renderer back to `file://` or allow the broad `null` origin; doing so either breaks API requests or grants access to unrelated local-file pages.

The existing system currently provides:

- Login
- Dashboard
- Employee management
- Item management
- Station management
- Order/POS processing
- Consignee management
- Consignment management
- Transaction processing
- Cash payment and change calculation

The new implementation will preserve the existing workflow while replacing the current Visual Basic desktop implementation with a more maintainable architecture.

The initial system will focus only on the desktop POS.

Customer-facing mobile applications and public food menus are considered future extensions and are not part of the initial implementation.

---

# 2. Technology Architecture


┌──────────────────────────────────────────────────────┐
│                 WINDOWS COMPUTER                     │
│                                                      │
│  ┌────────────────────────────────────────────────┐  │
│  │              ELECTRON DESKTOP                  │  │
│  │                                                │  │
│  │  React + TypeScript                            │  │
│  │  ├── Login                                     │  │
│  │  ├── Dashboard                                 │  │
│  │  ├── Employee                                  │  │
│  │  ├── Items                                     │  │
│  │  ├── Station                                   │  │
│  │  ├── Orders / POS                              │  │
│  │  ├── Consignee                                 │  │
│  │  ├── Consignment                               │  │
│  │                                                │  │
│  │              HTTP / API                        │  │
│  └──────────────────────┬─────────────────────────┘  │
│                         │                            │
│                         ▼                            │
│  ┌────────────────────────────────────────────────┐  │
│  │                 LARAVEL API                    │  │
│  │                                                │  │
│  │  Authentication                                │  │
│  │  Validation                                    │  │
│  │  Business Logic                                │  │
│  │  Eloquent ORM                                  │  │
│  │  API Resources                                 │  │
│  │  Database Access                               │  │
│  └──────────────────────┬─────────────────────────┘  │
│                         │                            │
│                         ▼                            │
│                  ┌──────────────┐                    │
│                  │    MySQL     │                    │
│                  └──────────────┘                    │
│                                                      │
│  Hardware:                                           │
│  ├── Receipt Printer                                 │
│  └── Cash Drawer                                     │
└──────────────────────────────────────────────────────┘

# 3. Application Layers

## 3.1 Electron

Electron provides the Windows desktop application container.

Responsibilities:

- Launch the desktop application
- Display the React application
- Provide controlled access to local Windows functionality
- Handle printer/cash-drawer integration when required
- Package the application as a Windows executable

Electron should not contain the main business rules of the POS.

## 3.2 React + TypeScript

React is responsible for the user interface.

Responsibilities:

- Login interface
- Dashboard
- Forms
- Tables
- POS interface
- Search
- Order cart
- Payment interface
- Validation feedback
- Loading and error states

React should communicate with Laravel through API requests.

The React renderer should not directly connect to MySQL.

---

## 3.3 Laravel

Laravel is the main backend.

Responsibilities:

- Authentication
- Authorization
- Request validation
- Business rules
- Database operations
- Transaction processing
- Inventory-related operations
- API responses

Laravel will use Eloquent ORM for database interaction.

---

## 3.4 MySQL

MySQL stores persistent application data.

Initial entities:

- Users
- Stations
- Items
- Consignees
- Orders
- Order Items
- Consignments

The exact structure of `consignments` must be confirmed after the existing business process is clarified.

# 4. Initial Application Flow

Login
  ↓
Dashboard
  ↓
┌───────────────────────────────────────────┐
│ Employee                                  │
│ Items                                     │
│ Station                                   │
│ Orders                                    │
│ Consignee                                 │
│ Consignment                               │
└───────────────────────────────────────────┘

# 5. POS Order Flow

Login
  ↓
Orders / POS
  ↓
Search Item
  ↓
Select Item
  ↓
Add Item to Order
  ↓
Change Quantity
  ↓
Calculate Subtotal
  ↓
Calculate Total
  ↓
Select Payment Method
  ↓
Enter Cash
  ↓
Calculate Change
  ↓
Pay
  ↓
Save Transaction
  ↓
Print Receipt
  ↓
Open Cash Drawer


# 6. Hardware Architecture

   The initial hardware scope is intentionally small.

Required:
Computer
Receipt Printer
Cash Drawer


The cash drawer is expected to be connected through the receipt printer when the selected hardware supports drawer-kick functionality.

Hardware integration should be isolated from the business logic.

Example:

POS Payment
    ↓
Payment Service
    ↓
Printer Service
    ├── Print Receipt
    └── Open Cash Drawer


# 7. Database Structure

users
stations
items
consignees
orders
order_items
consignments

Relationships currently identified:
Station
   │
   └── Users

User
   │
   └── Orders

Order
   │
   └── Order Items
          │
          └── Item

Potential future relationships involving consignees and consignments must be confirmed against the existing business workflow before implementation.


# 8. Laravel Eloquent Models

User
Station
Item
Consignee
Order
OrderItem
Consignment

Laravel table naming:

users
stations
items
consignees
orders
order_items
consignments

"Use Laravel's Eloquent conventions wherever possible."


# 9. Desktop Application Boundary

The desktop application is the primary client.

```
React Renderer
  ├─ IPC → Electron Main → Hardware (later)
  └─ HTTP → Laravel 12 API → MySQL
```

Laravel API request flow:

```
Route
  ↓
Middleware
  ↓
Form Request (when validation is needed)
  ↓
Controller
  ↓
Eloquent
  ↓
Database
```

This is the default flow. Controllers may use Eloquent directly for normal CRUD. Add a service only when a real operation spans multiple steps, models, or reusable business rules. Do not add a Repository layer over Eloquent.

Do not allow:

```
React
  ↓
MySQL
```

The renderer must not contain database credentials.

Canonical API health check: `GET /api/health` (application availability). Framework probe `/up` remains separate for ops.

# 9.1 Authentication (Phase 8)

```
Electron React
      ↓
Login Page
      ↓
Laravel 12 API
      ↓
Sanctum (personal access tokens)
      ↓
users table
      ↓
Authenticated User (currentUser)
      ↓
Admin (admin) / End User (end_user)
      ↓
Dashboard
```

Endpoints:

- `POST /api/login` — public
- `GET /api/current-user` — authenticated (do **not** use `/api/me`)
- `POST /api/logout` — authenticated (revokes only the token used for the current session)

Authentication state is centralized in the frontend auth provider and token service. An HTTP 401 from an authenticated API request clears the local token and current user, changes the application to the unauthenticated state, and returns protected routes to Login with a readable session-ended message. A startup network failure preserves the saved token while reporting that the session could not be checked. If the backend is unreachable during logout, the local session is still cleared and Login displays a warning that server-side revocation could not be confirmed.

Roles on `users.role`:

- `admin` — Admin
- `end_user` — End User

Both roles share the same `users` table. No separate employee auth table.

Advanced authentication (OTP, 2FA, password reset, email verification, social login) is intentionally postponed.

# 9.2 Role-Aware Application Navigation (Phase 9)

```
Login
  ↓
Current User
  ↓
Role
  ├── Admin
  │     ├── Dashboard
  │     ├── Employee
  │     ├── Items
  │     ├── Station
  │     ├── Orders / POS
  │     ├── Consignee
  │     ├── Consignment
  │
  └── End User
        ├── Dashboard
        └── Orders / POS
```

The canonical authenticated landing route is `/dashboard`. The sidebar, Dashboard quick access, and frontend routes use the authenticated `currentUser.role`. End Users who manually request an Admin-only frontend route are redirected to `/dashboard`.

Role-aware frontend navigation is a UX boundary, not backend authorization. Laravel must enforce permissions on protected business APIs when those endpoints are implemented. Phase 9 does not introduce permission tables, a complex RBAC package, business CRUD, or Dashboard statistics APIs.

## 9.3 Employee Management (Phase 10.1)

Employee Management reuses the authentication domain. An employee is a `User`; there is no separate Employee model or `employees` table.

```
Employee Management UI
        ↓
/api/users
        ↓
auth:sanctum
        ↓
EnsureUserIsAdmin middleware
        ↓
StoreUserRequest / UpdateUserRequest
        ↓
UserController
        ↓
UserResource
        ↓
User Eloquent Model
        ↓
users table
```

Canonical authenticated endpoints:

- `GET /api/users` — paginated list with optional name/email `search`
- `POST /api/users` — create an Admin or End User
- `GET /api/users/{user}` — retrieve one user
- `PUT /api/users/{user}` — update identity, role, and optionally password
- `PATCH /api/users/{user}/status` — deactivate or reactivate another user

All `/api/users` routes require Sanctum authentication followed by the simple `EnsureUserIsAdmin` middleware. The middleware permits only the existing `admin` role. Unauthenticated requests receive HTTP 401 and authenticated End Users receive HTTP 403. No permission tables, complex RBAC package, Gate, or per-resource Policy is needed for the current two-role system.

Employee search is asynchronous: the renderer waits 350 ms after typing, requests `GET /api/users?search=...`, and displays the paginated Eloquent results. The input uses an inline X to clear the query; separate Search and Clear buttons are not used.

Passwords are accepted only as write-only input, are hashed by the `User` model, and are never emitted by `UserResource`. Omitting the password during update keeps the stored hash. The backend rejects self-deactivation and rejects deactivating or demoting the final active Admin with HTTP 409. These protections are authoritative even though the frontend also disables the signed-in User's status action.

Phase 10.1 does not add a migration, package, service layer, repository layer, station assignment, other Master Data CRUD, POS behavior, hardware integration, or advanced authentication.

Phase 10.6 subsequently activated the existing nullable `users.station_id` relationship for Employee Management. Employee list responses expose only the Station ID/name pair, the UI displays the Station name, and Add/Edit Employee uses a complete Station dropdown while allowing `No Station` for accounts such as the primary Admin.

## 9.4 Station Management (Phase 10.2)

Station Management introduces the first independent Master Data model. A Station is a POS location or business station; it does not yet own employees, orders, inventory, or hardware configuration.

```
Station Management UI
        ↓
/api/stations
        ↓
auth:sanctum
        ↓
EnsureUserIsAdmin middleware (`admin` alias)
        ↓
StoreStationRequest / UpdateStationRequest
        ↓
Api\StationController
        ↓
StationResource
        ↓
Station Eloquent Model
        ↓
stations table
        ↓
MySQL
```

Canonical endpoints are `GET/POST /api/stations` and `GET/PUT/PATCH/DELETE /api/stations/{station}`. They retain the established 401 unauthenticated and 403 authenticated End User behavior.

The `stations` table contains only `id`, unique `name`, required `location`, nullable `description`, and timestamps. Station CRUD uses Eloquent directly without a Service, Repository, Policy, Gate, raw SQL, or unnecessary transaction wrapper.

Station search waits 350 ms, queries name, location, and description through `GET /api/stations?search=...`, cancels superseded requests, resets pagination to page 1, and returns name-sorted pages of 10 records. The inline X restores the unfiltered list; zero matches are a valid empty state.

Phase 10.2 does not add employee assignment, order/inventory relationships, hardware fields, other Master Data CRUD, POS behavior, or advanced authentication.

## 9.6 Item Management (Phase 10.4)

Item Management defines the products and food that can exist in the POS, including the original system's initial quantity and unit fields. It does not perform sales or implement inventory movement behavior.

```text
Item Management
      ↓
/api/items
      ↓
auth:sanctum
      ↓
EnsureUserIsAdmin (`admin` alias)
      ↓
Api\ItemController
      ↓
Item / Eloquent
      ↓
items
      ↓
MySQL
```

The current `items` table stores `id`, unique required `item_code`, required `name`, readable `units_backup`, legacy unit code `unit`, `reorder_point DECIMAL(12,2) NOT NULL DEFAULT 10.00`, fixed-precision `price DECIMAL(10,2)`, active state, and timestamps. Stock quantity remains in Station Inventory.

The boundaries are explicit: Item stores Product identity, unit metadata, Price history, active state, and the shared reorder point. Station Inventory owns station-specific quantity and compares it with the Item threshold for presentation. Active inventory writes continue through checkout, Delivery receiving, Spoilage, Void restoration, and approved Station Inventory operations. The former Monthly End reconciliation workflow is stakeholder-deferred.

Item currently has no Consignee, Consignment, Station, Inventory, Order, or user relationship. Management routes are Admin-only; future End User read access for ordering must be introduced deliberately with the Orders/POS requirements.

The module follows Controller-to-Eloquent CRUD with Form Requests, a safe `ItemResource`, 350 ms cancellable live item-code/name/unit-name search, and 10-record pagination. Item Management keeps Item Code, Item Name, Unit, Price, and active state. The visible Unit edits `units_backup`; the legacy `unit` code and backend reorder point remain internal compatibility fields. Product create/update rejects submitted reorder points. Unit suggestions combine fixed default labels with distinct saved `units_backup` values from index meta `used_units` via the native Electron `<datalist>`; there is still no units table.

## 9.7 Consignee Management (Phase 10.5)

Consignee is independent Master Data for a person, organization, or entity that may later participate in a consignment workflow.

```text
Consignee Management
        ↓
/api/consignees
        ↓
auth:sanctum
        ↓
EnsureUserIsAdmin (`admin` alias)
        ↓
Api\ConsigneeController
        ↓
Consignee / Eloquent
        ↓
consignees
        ↓
MySQL
```

The `consignees` table contains `id`, required `name`, nullable string `contact_number`, nullable `email`, nullable text `address`, and timestamps. Names, contact numbers, and emails are not made unique without a confirmed business requirement.

The API provides Admin-only CRUD, name/contact-number/email live search, name ordering, and 10-record pagination. The Consignee-to-Consignment and Consignee-to-Item relationships remain deferred to Phase 10.6. Deletion is currently allowed after confirmation and must be revisited once historical Consignment records depend on Consignee.

## 9.8 Consignment Account Management (Phase 10.6)

The legacy “Consignment” screen means an authenticated account associated with a Station and Consignee. It does not represent a traditional goods-consignment transaction.

```text
Consignment Account Management → /api/consignment-accounts
        → auth:sanctum → EnsureUserIsAdmin
        → Api\ConsignmentAccountController
        → User / Eloquent → Station + Consignee → MySQL
```

The existing `users` table is reused with nullable `station_id` and `consignee_id` columns in its base schema. Because `users` is created before the referenced tables, the existing Station and Consignee migrations attach their restrictive foreign keys after creating those tables. Accounts with a non-null `consignee_id` belong to this workflow and retain the existing `end_user` role. Credentials remain solely in `users`; passwords are hashed and never exposed. Assigned Stations and Consignees cannot be deleted. No `consignments`, `consignment_items`, duplicate account table, or separate Phase 10.6 relationship migration exists.

## 9.9 Station Inventory Foundation (Phase 10.7)

Legacy `station_items` evidence confirms that quantities belong to a Station and Item combination.

```text
Station 1:N StationItem N:1 Item
```

`station_items` contains `id`, restrictive `station_id` and `item_id` foreign keys, fixed-precision `quantity DECIMAL(12,2)`, timestamps, and a database-level unique constraint across `(station_id, item_id)`. `StationItem` is a real Eloquent model because quantity is meaningful business state, not an anonymous pivot.

`station_items.quantity` is the source of truth for station-specific inventory. Existing `items.quantity` remains a transitional global quantity for backward compatibility and is not synchronized automatically. A future controlled cleanup must decide whether to remove or redefine it.

Admin Station Inventory management supports Station filtering, item-code/name/unit search, 10-record pagination, explicit assignment, two-decimal quantity editing, Item-threshold Low Stock status for positive balances, and safe removal of only the assignment. End User POS reads follow User → assigned Station → Station Inventory. Automatic alerts and replenishment remain deferred.

Legacy Item `units` values are identifiers rather than quantities, while `unitsbackup` preserves the readable label. The clean schema retains these meanings as `items.unit` and `items.units_backup`. Legacy `expiry_notification` remains deferred until Receiving or batch inventory records an actual expiration date.

## 9.10 Orders / POS Foundation (Phase 10.8)

The POS inventory path is authenticated and Station-scoped:

```text
Authenticated User
        ↓
users.station_id
        ↓
Station
        ↓
StationItem
        ↓
Item
        ↓
GET /api/pos/items
        ↓
React in-memory Cart
```

`GET /api/pos/items` uses `auth:sanctum` without Admin-only middleware because both Admin and End User roles may operate the POS. The backend derives the Station only from the authenticated User and ignores arbitrary Station query parameters. An account without a Station receives HTTP `409`; it never falls back to all Items or another Station.

`station_items.quantity` is the exclusive POS availability source. Transitional `items.quantity` is not queried for POS availability. Zero-stock assignments remain visible but cannot be added. `items.price` is the temporary POS selling-price source until the legacy Price workflow is understood, and the readable POS unit comes from `items.units_backup`.

The Phase 10.8 cart exists only in React state. Add, edit, remove, search, and New Order actions perform no database writes and do not reserve or deduct stock. Line subtotals use price cents multiplied by quantity thousandths with half-up cent rounding; the displayed total is the sum of rounded line subtotals. Refreshing or restarting may clear the cart.

Phase 10.9 must distrust all frontend prices and totals. Finalization must re-resolve the authenticated User's Station, re-fetch Items and Station inventory, validate quantities, calculate authoritative prices/subtotals/total, generate the permanent order number server-side, and create the Order, Order Items, and inventory deductions in one database transaction.

## 9.11 Payment and Order Finalization (Phase 10.9)

```
React Cart
    ↓ POST /api/pos/checkout
auth:sanctum
    ↓
Authenticated User → Assigned Station
    ↓
DB::transaction()
    ↓
lockForUpdate() StationItem rows
    ↓
authoritative Item price + stock revalidation
    ↓
Order + OrderItem snapshots
    ↓
station_items.quantity deduction
```

Checkout accepts only Item IDs, quantities, `paymentMethod = cash`, and Cash received. Laravel resolves the Cashier and Station from the authenticated User, calculates each rounded line subtotal and total from current Item prices, generates `ORDYYYYMMDD######` after the Order receives its database ID, calculates Change, and returns a safe receipt-ready summary.

`station_items.quantity` is the authoritative stock and is locked and deducted atomically. `items.quantity` remains transitional legacy data and is never modified by checkout. Completed Orders and their snapshot rows are immutable in this phase; Transaction History, voids, refunds, stock reversal, Customer, Remit, receipt printing, and Cash Drawer integration remain deferred.

## 9.12 Transaction History (Phase 10.10)

```
Transaction History → GET /api/orders → role/Station scope → Order + Station + Cashier
Order Details       → GET /api/orders/{order} → role/Station scope → OrderItem snapshots
```

Admins may view all Stations and optionally filter by Station. End Users are always restricted server-side to their assigned Station, and accounts without a Station receive the established HTTP `409` response. Search covers Order Number, Cashier name, and Station name; From/To dates provide basic filtering; results are paginated ten per page newest-first.

History is read-only. Order creation remains exclusively `POST /api/pos/checkout`; there is no generic Order store, update, or delete route. Details use stored Order Item code, name, unit, price, quantity, and subtotal snapshots rather than current Item master values.


# 10. Future Architecture

Future customer-facing applications are intentionally excluded from the initial scope.

Possible future architecture:

                    Laravel API
                         │
             ┌───────────┴───────────┐
             │                       │
        Electron POS           Customer Web/App
                                     │
                               Food Menu



This can be added later without replacing the Laravel backend.



# 11. Architecture Principle

Frontend presentation follows shared tokens in `frontend/src/styles/tokens.css` and small reusable controls in `frontend/src/components/ui`. Page-specific business behavior stays in feature/page code; only repeated presentation patterns are shared. The Electron UI keeps its green/yellow identity, with blue used for supporting surfaces and focus states.

The shared quantity formatter removes trailing decimal zeroes in tables, availability messages, Order Details, and quantity edit controls. The underlying API values and fixed-point calculations continue using three-decimal precision, so the formatting change does not alter inventory or checkout values.

The first objective is not to create a completely new POS.

The first objective is:

Modernize and reproduce the existing University HomeStay POS workflow using a maintainable technology stack.

New features should only be added after the existing workflow is stable and verified.
### Historical Phase 10.22C — Inventory Reconciliation (2026-10-21; stakeholder-deferred)

Finalized Monthly End report items are the sole source for reconciliation. One Admin batch endpoint locks the report, selected report items, and matching `station_items` in stable order, validates the full selection, then applies each persisted signed variance to current live stock inside one transaction. Each result creates an `ADJUSTMENT` `inventory_movement` linked by `reference_type = monthly_end_report_item` and `reference_id`, while the report item records the actor, timestamp, and movement foreign key. Any invalid item rolls back the full batch.
# Phase 10.23A — Accounting and Credit Architecture

- `users.role` has three hard authorization values: `admin`, `cashier`, and `accounting`; business Privileges never expand system-role access.
- Accounting reuses the existing Customer, O.R Transaction, Sale Remittance, and Sales Report modules through explicit `admin|accounting` middleware and has a separate aggregate Dashboard.
- Customers store atomic names, optional employee/sex/birth data, one address, an active lifecycle, and a `DECIMAL(12,2)` Credit Limit defaulting to 500.00.
- Credit settlement is normalized as immutable `credit_payments` linked to the original Credit Order and recording User. Status, total paid, outstanding, and available credit are derived.
- Checkout locks the Customer before its server-authoritative Credit Limit check. The same transaction creates the Order, allocates a daily O.R counter, writes stock/movements, and commits atomically.
- Order numbers remain internal and dash-free (`ORDYYYYMMDD######`). O.R Numbers are separate, daily, and customer-facing (`OR#YYYYMMDD######`).
