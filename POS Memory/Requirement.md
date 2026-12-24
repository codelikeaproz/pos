

Record material administrative and authentication actions automatically. Present Audit Logs through the approved six-column table with four categories in O.7E. See [[phases/10.29O.7D-administrative-authentication-audit-logging/CONTEXT|Phase 10.29O.7D]].

Record authorized operational mutations atomically with bounded Product and quantity snapshots. See [[phases/10.29O.7C-operations-audit-logging/CONTEXT|Phase 10.29O.7C]].

Audit successful checkout, Credit payment, Void, Refund, cash handover and Sale Remittance operations atomically. Use one entry per committed operation and preserve authorized replay. See [[phases/10.29O.7B-financial-transaction-audit-logging/CONTEXT|Phase 10.29O.7B]].

The employee Accounting Dashboard uses six standard KPIs and shows pending Refunds contextually. Sales Adjustments shows three indicators and a compact Total Net Sales reconciliation. See [[phases/10.29O.6G.4.1-financial-ui-simplification-lab-reset/CONTEXT|Phase 10.29O.6G.4.1]].

The developer accepted the O.6G.3 Cash Refund workflow after manual testing. [[phases/10.29O.6G.4-cash-only-refund-reporting-reconciliation/CONTEXT|Phase 10.29O.6G.4]] preserves that workflow and simplifies Credit, remittance, and Cash Refund reporting.

Authorized employees can process eligible Cash Refunds in a single dialog, defer pending handover, resume it from history, and print the applicable document. Ordinary Credit sales without Refund history omit the workspace. See [[phases/10.29O.6G.3-simplified-cash-refund-ui-receipt/CONTEXT|Phase 10.29O.6G.3]].

The Cash-only backend is implemented in [[phases/10.29O.6G.2-cash-only-refund-backend/CONTEXT|Phase 10.29O.6G.2]]. New Credit preview and posting are denied, and legacy balances, records and documents continue to reconcile.
New Refunds require an eligible unremitted regular Cash or Cash MISC Order. Preserve historical Credit and Accounting-funded records, signed previews, existing Void eligibility, and separate cash handover. See [[phases/10.29O.6G.4.2-unremitted-cash-refunds-cashier-report/CONTEXT|Phase 10.29O.6G.4.2]].


Final Refund verification and remaining stakeholder and hardware requirements are in [[phases/10.29O.6F-refund-security-final-verification/CONTEXT]]. Default-disabled capability gates remain in effect.

Phase 10.29O.4F verifies the implemented Station authority, protected User records, historical actors, authorized reporting, and only the operational permissions approved in O.4A–O.4E. The verification matrix records evidence and separates implementation acceptance from full substitution and deployment readiness.

Phase 10.29O.4E requires the 16 Manager modules, eight Dashboard cards, and assigned-Station Daily Reading with date selection, Refresh and Print. Pending Production counts records awaiting confirmation regardless of Production Date. Active Cashiers counts enabled Cashier accounts.

Phase 10.29O.4D requires Managers to record partial and full payments for eligible regular Credit and Credit MISC at their assigned Station, under the same validation and transaction used by Accounting. Customer Management shows Station balances, while POS continues to use the global credit capacity.

Phase 10.29O.4G requires Managers to manage shared Product data, approve their own eligible requests, continue local drafts and confirm eligible local Production, including their own. Existing Product, Price, quantity and variance rules apply.

## Assigned-Station Manager authority

The Manager must ultimately be able to cover explicitly authorized Cashier, Accounting, Production, and Costing work at the assigned Station using the Manager’s own account. Admin retains system administration and protected account management. Phase 10.29O.4A establishes the model. O.4B delivers own-Station User Management for the four subordinate roles, protected account checks, and token revocation for role changes. See [[references/manager-authority]] for the phased requirements and decisions.

Phase 10.29O.2 includes all eligible regular and MISC Cash and Credit / Utang Order Items in the existing Cashier Report page, F11 dialog, and authorized print output. The five columns, historical grouping, amount calculations, role and Station scope, and Daily Reading categories continue to apply. See [[references/cashier-report]].

Phase 10.29O verifies the frozen release scope and records the operational acceptance gates in [[phases/10.29O-end-to-end-verification/CONTEXT]].

Phase 10.29L allows Costing to view Cashier Report for the authenticated Station and select an eligible Cashier in the existing Manila date filters.

Phase 10.29K requires Accounting financial totals, exports, payment writes, and remittance selections to stay within the authenticated Station. Customer identity and global checkout credit limits remain shared.

Phase 10.29J prints the current authorized Daily Reading through the Windows printer dialog. Success means spooler submission. Printer failures and cancellation preserve the displayed report.

Phase 10.29I requires Daily Reading to count eligible Orders once, classify MISC before payment method, and use historical net amounts and the original Manila business date. The report is read-only and scoped to one Station.

Phase 10.29H gives Production and Costing persistent notices with links to their authorized Production history. The original recorder sees whether confirmation included variance and can review finalized quantities and notes.

Phase 10.29E lets Production users record and submit their own Station’s drafts, including their own Pending Products. Submission freezes reported data without posting inventory. Products must be active and approved before confirmation.
---
# University HomeStay POS

O.6C.4 verifies comprehensive Refund eligibility in isolation, including stored Senior Discounts, eligible MISC and partially voided Orders, and positive restock only when explicitly recorded. Historical Credit Payments and completed remittances remain intact. Operational funding, disbursing roles, handover evidence, reconciliation and returned Product disposition still require approval. Do not deploy interim Refund functionality to operational workstations. See [[references/refunds]].

## Phase 10.29O.6 — Stakeholder Feedback & Print Standardization

Part C of [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]] requires uppercase Item Codes and Item Names. The shared form uppercases both fields immediately and Laravel normalizes them before validation and on save. The `items:normalize` command updates existing Item master codes and names in place and stops if codes would collide. Historical snapshots and Product identity are preserved.

Daily Reading presents pre-discount amounts after applicable voids, Subtotal, the count and amount of stored Senior Discounts, and the unchanged net TOTAL. Daily Reading, Cashier Report, Credit Monitoring and POS receipts share a Manila timestamp and actual page numbering in Courier New. See [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]].


## Current Manager policy

[[phases/10.29O.4G-full-manager-operational-authority/CONTEXT|Phase 10.29O.4G]] supersedes the earlier O.4A–O.4F restrictions on Product creation, editing and approval, Production takeover and confirmation, global Customer Credit Limit editing, and local Production notifications. The earlier phase records describe their original behavior.


The POS provides Refresh Items so cashiers can reload Station availability and keep their current order.

> Phase 10.29D status (2026-12-03): Production supersedes Item Delivery as the active domain. Production Users record own-Station Drafts and submit reported quantities for same-Station Costing or global Admin confirmation. Active states are Draft, Pending Confirmation, Confirmed, and Confirmed with Variance. Only confirmed quantity may increase Station inventory. Manager is no longer a confirmer. Legacy physical Delivery storage, identifiers, notifications, and `DELIVERY` movements remain preserved for compatibility; all new records use Production APIs/terms, `PRD-*` numbers, and `PRODUCTION` movements.

> Phase 10.29B status (2026-12-02): approved selling prices are Station-specific. `Price.station_id + Price.item_id` is the active-price authority; Admin manages any explicit Station and Costing manages only its authenticated Station. POS/checkout reject Products without an active Price at the current Station, stale checks are Station-aware, and historical OrderItem price snapshots remain unchanged. Product Management no longer accepts a global initial price.

> Phase 10.29A status (2026-12-02): the canonical active roles are Admin, Manager, Cashier, Accounting, Production, and Costing. Admin alone is global; all other roles require authenticated Station scope. Delivery is retired as a User role but its domain tables and historical data remain intact. Production and Costing workflow features, Station-specific pricing, Product approval, Daily Reading, and full Accounting query reconciliation remain later phases.

> Phase 10.28G status (2026-11-26): Delivery notifications and history are hardened without a new subsystem. Notification ownership, unread counts, mark-read, workflow references, duplicate prevention, Manager Draft privacy, role-scoped history, and finalized sent/received/variance detail are verified. No schema change was required.

> Phase 10.28F status (2026-11-25): Delivery variance and inventory posting were audited and hardened. Server-derived SHORT/MATCH/OVER uses exact hundredths; target-Station stock and DELIVERY movements use physical quantity received. Zero receipt remains valid history with no fabricated stock or movement. No schema change was required.

> Phase 10.28E status (2026-11-25): Delivery send/receive is hardened around `DRAFT → PENDING_RECEIPT → RECEIVED | RECEIVED_WITH_VARIANCE`. Submission performs locked final validation and freezes the Draft; receipt posts actual received quantities and matching Inventory movements atomically and exactly once. Finalized records are immutable. No schema change was required.

> Phase 10.28D status (2026-11-25): Delivery is the non-Station-bound sender role. It can prepare, edit, submit, search, and view only sender-owned Deliveries using narrow Station/Item lookups. It cannot receive, post stock directly, or access unrelated operational, financial, reporting, customer, or User modules. Admin remains global and Manager receiving remains target-Station scoped.

> Phase 10.28B status (2026-11-24): Manager User Management is Cashier-only and own-Station-only. List/search/pagination are server-scoped before results; create/update forces Cashier plus the authenticated Manager Station; direct foreign IDs and protected roles cannot be viewed, edited, deactivated, or reactivated. The Manager form shows read-only Role/Station context while Admin keeps global controls.

> Phase 10.28A status (2026-11-24): Manager is verified as the fixed Station-scoped operational role. Manager creation/role transition requires a valid Station, runtime scope comes from the authenticated User, and query manipulation or direct foreign Order IDs cannot cross Stations. Order voids now apply the same server-side Station authorization. No schema or permission framework was added; detailed Manager User Management and module reconciliation remain 10.28B/10.28C.

> Phase 10.26A current-state clarification (2026-11-24): Privilege and Privilege Assignment are fully retired from active application code. `users.role` is the sole authorization authority for the currently implemented Admin, Manager, Cashier, Accounting, and Delivery roles. Legacy Privilege tables remain inert for migration compatibility and are not read, written, seeded, or returned by active APIs.

> Phase 10.27 status (updated 2026-11-26): Monthly End Inventory and Inventory Reconciliation are removed from the active product and clean development schema. No role can access their screens or APIs, and fresh migration no longer creates their tables. Station Inventory plus SALE, VOID, DELIVERY, and SPOILAGE remain the operational inventory authority. Earlier 10.22B/10.22C and Monthly End export requirements are retained only as historical records.
## Requirements

> Phase 10.26 status (2026-11-24): active roles are Admin, Manager, Cashier, Accounting, and Delivery, using role plus Station scope without generic RBAC. Managers receive a fixed-Station operational experience and limited own-Station Cashier management. Delivery users create/edit Drafts and submit without stock impact; target-Station Managers/Admin record actual received quantities and post inventory once. Persistent notifications link both sides. Privilege UI/API behavior is removed while legacy tables remain inert.

> Historical Phase 10.25 status (2026-11-23): F8 preserves the item cart and adds required MISC Reference, Organization/Payer, and Description. MISC uses the normal checkout and item snapshots. The original Cashier Report covered regular product sales; Phase 10.29O.2 adds Cash and Credit MISC item lines. See [[phases/10.25-misc-cashier-report/CONTEXT]] for the original scope.

> Phase 10.24 status (2026-11-23): University HomeStay is permanently Non-VAT and active Tax Configuration is retired. Senior discount requires positive whole-number Customer/Senior counts with Seniors included in and limited to the total Customer count, captures exactly one Senior name and ID per discounted Order, caps discount at Subtotal, and emphasizes Initial Price, Discount, and Final Total in its preview. F7 provides checklist-based full/partial void controls with a required reason and atomic stock restoration; successful voids refresh Available Items immediately without reloading the app or clearing the cart. F6/O.R detail remains read-only. Cashier F6/F7 access is limited to that Cashier's own Station Orders; Admin POS retains the current-Station overview. Product Management may assign optional unique POS shortcuts used by `shortcut*quantity` and Alt+Z. Phase 10.25 supersedes the original standalone MISC implementation.

> Phase 10.23H.5 status (2026-10-26): Inventory quantities accept at most two decimal places; write batches are capped at 100 rows; every Product retains an internal two-decimal Reorder Point defaulting to `10.00`, and all stock views use it for Low Stock. Product Management does not expose or accept the threshold. Desktop tokens expire after 12 hours and all sessions for a User are revoked when that User's password changes. Final-Admin changes are serialized, User Management preserves all accounts through deactivation instead of deletion, large Sales exports are memory-bounded, and the optimized Login slideshow respects reduced motion.

> Phase 10.23UI status (2026-10-22): User Management records required Male/Female sex for each User and the shared navbar selects the matching supplied profile image. Its compact profile menu presents identity, System Role, informational Privileges, Station, editable My Profile, and Logout with consistent action sizing. Admin and Cashier users may update their own name, unique email, sex, and optional password with matching confirmation. My Profile cannot change System Role, Privileges, or Station. The non-POS navbar uses the HomeStay logo, fixed product name, and right-edge profile menu, while non-POS pages share a compact institutional footer. The navigation-only Admin sidebar groups existing modules into Main, Inventory & Products, Sales & Transactions, Reports, and Administration. `users.role` and current route/API guards remain authoritative.

> User lifecycle update (2026-10-26): User Management uses Active/Inactive status instead of deletion. Deactivation immediately revokes the User's tokens and blocks login while preserving sales, inventory, report, tax, remittance, and delivery history. Reactivation restores login eligibility. The signed-in User and final active Admin are protected.

> Historical Phase 10.22D status (2026-10-22): Sales Excel export remains active. The former Finalized Monthly End Inventory/Reconciliation export described here was removed from active runtime by Phase 10.27 and is stakeholder-deferred.

> Historical Phase 10.22B status (2026-10-21): This internally implemented Monthly End design is stakeholder-deferred and absent from active runtime under Phase 10.27. Its historical snapshot/count contract remains design evidence only.

> Phase 10.22A status (2026-10-21): Admin Sales Report provides This Month by default plus Today, Yesterday, Monday-based This Week, and inclusive Custom Range. Station, Payment Method, and Search apply consistently to SQL-derived summary values and the server-paginated transaction table. Total/Cash/Credit sales use persisted `orders.total_amount`; Transactions count Orders; Senior Discounts sum persisted `orders.discount_amount`. Historical detail reuses Order and Order Item snapshots. The module is read-only and creates no reporting table. Credit / Utang is recorded Credit sales, not an Accounting Office outstanding balance.

> Historical Phase 10.21 status (superseded by Phase 10.24): Tax Configuration originally stored an inactive reference rate. It is no longer active; current checkout is fixed Non-VAT and stores the final Amount Due as VAT Exempt Sales for both regular and Senior-discounted Orders.

> Current scope decision (2026-10-09): Consignee Management and Consignment Account Management have been removed because reconciliation found no current operational use. User Management remains required for authentication and operational accountability; Customers remain the supported Credit / Utang identity. Earlier Consignee and Consignment requirements below are retained as historical discovery notes only and are not active product scope. Reintroduction requires newly confirmed business requirements.

> Phase 10.19.1 status (2026-10-05): **Complete.** Ctrl+D applies the confirmed Senior Citizen formula `(Order Subtotal / Customers) × 20% × Seniors`. Laravel performs the authoritative integer-cent calculation and half-up discount rounding; React provides a recalculating preview. Orders preserve subtotal, discount, final total, and Customer/Senior counts. Cash, Credit, receipt preview, transaction details, remittance, monitoring, and inventory behavior are integrated without a generic discount system.

> Phase 10.19 status (2026-10-05), superseded in numbering by Phase 10.23A: O.R Transactions remain read-only completed POS Order history. `orders.order_number` is the internal Order Number and `orders.or_number` is the generated customer-facing O.R Number. Cash and Credit / Utang Orders are included. The Admin page supports search, Manila date filters, Station filtering, pagination, and snapshot-based details. POS F6 opens the same Station-scoped history without changing the unfinished Order.

> Phase 10.19 follow-up (2026-10-05), updated by Phase 10.23A: POS F7 Current Station Transactions includes a **Date Remitted** column, displaying the Manila remittance date/time when present and **Not Remitted** otherwise. O.R Transactions display separate **Order Number** and **O.R Number** columns; Phase 10.23A defines O.R assignment during checkout, `OR#YYYYMMDD######` formatting, uniqueness, and persistence.

> Phase 10.16 status (2026-10-01): **Complete.** Cash and Customer-linked Credit / Utang share one checkout. F3 opens the Cash Received text dialog; F4 opens Customer selection. The cashier stays on POS for F7 current-Station Transactions, F9 Qty, F10 New Order, and F12 read-only Station Inventory; Esc exits POS. Station-scoped AJAX Item search, exact-code entry, paginated Item results, streamlined icon controls, decimal quantity editing, and the receipt-style post-payment preview are implemented. Printer and Cash Drawer hardware remain deferred. See [[Architecture]], [[Rules]], and the dated implementation log in [[HandOff]]. Earlier feature lists below retain their original planning context.

> Schema clarification originating in Phase 10.11B: the initial table list below is historical planning scope. Consignment Account Management uses `users.station_id` and `users.consignee_id`, not a `consignments` table. The current schema also contains `station_items`, `prices`, and `inventory_movements`. POS Orders are separate from Item Deliveries, which were implemented in Phase 10.13.

> Technical, functional, hardware, software, and environment requirements.

### Project Documentation

- [[Architecture]]
- [[PRD]]
- [[Rules]]
- [[HandOff]]

---

# 1. Technology Stack

| Layer | Technology | Baseline |
|---|---|---|
| Desktop | Electron | 44.x |
| Frontend | React | 19.x |
| Language | TypeScript | Current stable compatible version |
| Backend | Laravel | 12.x |
| Backend Language | PHP | 8.2+ (this machine: 8.2.12) |
| Database | MySQL | 8.4 LTS |
| Runtime | Node.js | 24.x LTS |
| Package Manager | npm | Compatible with Node.js |
| API | Laravel HTTP API | REST-style |
| ORM | Eloquent | Laravel 12 |
| Desktop Build | electron-builder | Compatible stable version |
| OS | Windows | 64-bit |

Laravel 12 is the locked backend baseline for this project (Laravel 13 is available on Packagist but is **not** used). PHP 8.2+ is required for Laravel 12; this machine uses PHP 8.2.12.

Electron 44 was released August 25, 2026 and includes Node.js 24.18.1. Electron officially supports the latest three stable major versions, so the project should pin and test a specific Electron version rather than continuously pulling arbitrary versions. :contentReference[oaicite:1]{index=1}

Node.js 24.x is an LTS line as of September 2026. :contentReference[oaicite:2]{index=2}

MySQL 8.4 is an LTS release intended for environments that prioritize stability and longer support. :contentReference[oaicite:3]{index=3}

---

# 2. Version Policy

Do not automatically upgrade major framework versions during active development.

### Locked development decisions (Phase 1 — 2026-09-25)

| Concern | Decision | Notes |
|---|---|---|
| Backend framework | **Laravel 12** | Locked; Laravel 13 not used for this POS project |
| PHP | **8.2.12** installed (8.2+ OK for L12) | XAMPP PHP; see PATH note below |
| Database (local) | **XAMPP MariaDB 10.4.32** | Accepted for local development only |
| Database (target) | **MySQL 8.4 LTS** | Production / long-term target remains unchanged |
| Node.js | **v22.14.0** (current machine) | Acceptable for Phase 2; revisit 24.x if Electron pin requires it |

Related handoff notes: [[HandOff]]

Patch updates may be applied after testing.

Major version upgrades require:

1. Review release notes
2. Test the application
3. Test database compatibility
4. Test hardware
5. Test production build


# 3. Development Environment

Recommended:

Windows 10/11 64-bit
VS Code
Git
Node.js 24 LTS (or current machine LTS-compatible version per version policy)
npm
PHP 8.2+
Composer
Laravel 12
MySQL 8.4 (local: MariaDB 10.4 via XAMPP accepted)

Verified on this machine after Phase 1 remediation:

- Node.js `v22.14.0`
- npm `11.11.0`
- PHP `8.2.12` from XAMPP; as verified 2026-09-28, this is the primary PHP on PATH
- Composer `2.8.6`; as verified 2026-09-26, it uses the first PHP on PATH (`8.2.12`)
- Git `2.46.0.windows.1`
- MariaDB `10.4.32` at `C:\xampp\mysql\bin` (on User PATH; root connection verified)

The application itself will run through Electron.

Laravel 12 application tests run under the PATH-selected PHP 8.2.12, which has the SQLite driver required by the in-memory test database.

End users do not need Node.js installed separately to run the packaged Electron application because Electron bundles its own Node.js runtime


# 4. Backend Requirements

Laravel must provide:

- Authentication API
- User management
- Station management
- Item management
- Consignee management
- Consignment management
- Order management
- Payment processing
- Transaction recording
- Validation
- Error handling

---

# 5. Frontend Requirements

React must provide:

- Login
- Dashboard
- Employee page
- Item page
- Station page
- Order/POS page
- Consignee page
- Consignment page
- Transaction interface

---

# 6. Desktop Requirements

Electron must provide:

- Windows application window
- Application startup
- Secure preload bridge
- API communication
- Hardware integration
- Production packaging

Target output:
UniversityHomeStayPOS.exe


# 7. Hardware Requirements

Initial hardware:

Computer
Receipt Printer
Cash Drawer


The printer should be selected before finalizing the hardware implementation.

The chosen printer must be tested for:

- USB/network connection
- Windows compatibility
- Receipt printing
- Paper cutting
- Cash drawer kick
- Driver behavior

---

# 8. Database Requirements

Initial tables:
users
stations
items
consignees
orders
order_items
consignments

Potential additional tables may be introduced only when the workflow requires them.

# 9. Database Naming Requirements

Tables:

```
snake_case + plural
```

Examples:

```
order_items
```

Columns:

```
snake_case
```

Examples:

```
station_id
item_code
contact_number
total_amount
```

Models:

```
PascalCase + singular
```

Examples:

```
Order
OrderItem
```

PHP methods:

```
camelCase
```

Examples:

```
calculateTotal()
processPayment()
```

PHP variables:

```
camelCase
```

Examples:

```
$totalAmount
$cashReceived
```

React components:

```
PascalCase
```

Examples:

```
OrderCart.tsx
PaymentPanel.tsx
```

React functions:

```
camelCase
```

Examples:

```
handlePayment()
calculateChange()
```


# 10. Authentication Requirements

The system must support:

Login
Logout
Session/token management
Password hashing
Authenticated API requests


Initial user categories:
Administrator
End User

Authorization rules should be implemented according to actual business requirements

# 11. POS Requirements

The POS must support:

Search Item
Add Item
Change Quantity
Remove/adjust item
Calculate Subtotal
Calculate Total
Select Payment Method
Enter Cash
Calculate Change
Complete Payment
Save Transaction
Print Receipt
Open Cash Drawer

# 12. Transaction Requirements

Every completed order should have a unique transaction identifier.

Example:
Transaction Number:
20260924163733313

Transaction data should include at minimum:

order
user
station
items
quantities
prices
total
payment method
cash received
change
date/time

Exact fields may be refined during database design.

# 13. Error Handling

The application must provide understandable errors.

Examples:

```
Unable to connect to server.
Unable to save order.
Insufficient cash.
Printer unavailable.
Unable to print receipt.
Cash drawer unavailable.
```

Do not expose technical stack traces to normal users.

# 14. Hardware Compatibility

Native Electron modules may require rebuilding against the Electron runtime. If a hardware dependency uses native Node modules, the team must account for Electron-compatible rebuilding and Windows architecture compatibility.

Hardware must be tested on the actual target Windows computer.


# 15. Testing Requirements

Each module should be tested independently.

Minimum testing:

```
Login
Employee CRUD
Item CRUD
Station CRUD
Consignee CRUD
Consignment workflow
Order creation
Quantity changes
Payment
Change calculation
Transaction saving
Receipt printing
Cash drawer
```

---

# 16. Deployment Requirements

Production build must:

- Package Electron
- Include frontend assets
- Configure API URL
- Configure production environment
- Include required hardware dependencies
- Be tested on a clean Windows machine

---

# 17. Environment Configuration

Do not hard-code production URLs or secrets.

Example:

```
APP_API_URL=
```

Development:

```
http://localhost:8000
```

Production:

```
https://example-api.example.com
```

Actual production URL will be defined later.

# 18. Version Verification

Before development begins, record the actual installed versions:

```
node -v
npm -v
php -v
composer --version
php artisan --version
mysql --version
```

Also record:

```
npx electron --version
```

The project documentation should use the versions actually tested by the team.

---

# 19. Definition of Done

A feature is considered complete when:

- UI is implemented
- API is implemented
- Validation works
- Database operation works
- Error handling works
- Main workflow is tested
- Code follows naming conventions
- Documentation is updated
- Changes are committed to Git
> Historical Phase 10.22C status (2026-10-21): The former Monthly End-based reconciliation implementation is stakeholder-deferred and absent from active runtime under Phase 10.27. This section is historical design evidence only.
# Phase 10.23A Requirements

- Support Accounting as a system role with its own Dashboard and limited financial/customer navigation.
- Normalize Customers into employee number, atomic names, sex, birth date, address, Credit Limit, and active status.
- Support partial Credit payments, read-only payment history, derived balances/status, and concurrent overpayment protection.
- Enforce Customer available credit during atomic Credit checkout.
- Generate and display a separate automatic O.R Number on previews, physical receipts, transaction history, and Credit Monitoring.

## Audit Logs workspace

- Provide Admin global and Manager assigned-Station access to read-only audit lists, details, filter options, and Excel. Enforce the boundary on the server for every endpoint.
- Use Manila date ranges, stable server pagination, historical actor and Station snapshots, and a workbook with the complete authorized filtered records and their relevant recorded values.
- Record successful Audit Logs Excel generation as an audit event. Preserve audit immutability and restrict responses to approved historical fields.
