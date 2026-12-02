# Graph Report - pos  (2026-12-02)

## Corpus Check
- 337 files · ~168,901 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 69 file(s) not represented in the graph (top: .css 45, (none) 18, .ico 3)

## Summary
- 2643 nodes · 6511 edges · 168 communities (99 shown, 69 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 184 edges (avg confidence: 0.92)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `48d08ae6`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Validation\Rule
- OrdersPage.tsx
- OrdersPage.tsx
- composer.json
- User
- Illuminate\Database\Eloquent\Relations\BelongsTo
- Development Handoff
- SaleRemittancesPage.tsx
- Rules.md
- ItemDeliveryController.php
- package.json
- AuthApiTest
- SchemaReconciliationTest
- Illuminate\Http\JsonResponse
- UserManagementApiTest
- LoadingState
- PRD.md
- CashierReportController.php
- CustomerController.php
- Phase 10.28B — Manager User Management
- PosCheckoutApiTest
- SpoilageController.php
- Item
- ItemManagementApiTest
- getUserFacingApiMessage
- Controller
- getUserFacingApiMessage
- StationController.php
- StationItemController.php
- index.tsx
- compilerOptions
- Order
- PriceManagementApiTest
- PricesPage
- Development Rules
- POS Memory Context.md
- Architecture
- HandOff.md
- 2026_09_27_060000_create_order_items_table.php
- PosTransactionControlsApiTest
- Phase 10.29B — Station-Specific Selling Price
- Requirement.md
- SalesReportController.php
- Phase 10.22B — Monthly End Inventory
- Illuminate\Database\Schema\Blueprint
- UserRole
- Phase 10.23H.5 — Reorder Point Activation and Low-Stock Threshold
- StationAccessService
- compilerOptions
- CustomerCreditMonitoringApiTest
- OrderItem
- Phase 10.29A — Role & Station-Scope Architecture Revision
- Phase 10.28E — Delivery Send & Receiving Workflow
- ItemsPage.tsx
- .admin
- AppHeader.tsx
- University HomeStay POS
- Customer
- Phase 10.28G — Delivery Notifications & History
- OrderHistoryApiTest
- Phase 10.26 — Operational Roles, Station-Scoped Management & Delivery Receiving
- PosItemApiTest
- ReportExportService
- StationManagementApiTest
- Phase 10.22D — Excel Report Export
- AppServiceProvider.php
- bootstrap/app.php
- Phase 10.26A — Remove Privilege and Privilege Assignment
- 2026_09_30_000000_create_prices_table.php
- 2026_09_25_162514_create_personal_access_tokens_table.php
- ItemDeliveryApiTest
- Phase 10.28F — Delivery Variance & Inventory Posting Review
- StationItemApiTest
- Phase 10.27 — Monthly End Inventory and Reconciliation Removal
- ItemDeliveriesPage.tsx
- navigation.ts
- EmployeesPage.tsx
- 18. Current Phase
- 9.2 Role-Aware Application Navigation (Phase 9)
- Deferred Work Register
- App.tsx
- University HomeStay POS
- University HomeStay POS Context Router
- preload.ts
- .users
- vite-env.d.ts
- Illuminate\Http\Resources\Json\JsonResource
- Phase 10.21 — Non-VAT / Tax Foundation
- Phase 10.22A — Sales Report
- apiRequest
- 2026_09_27_020000_create_items_table.php
- 2026_09_27_045000_create_customers_table.php
- StationInventoryPage.tsx
- Phase 10.23UI — Sidebar Profile and Navigation
- Illuminate\Support\Facades\Schema
- Phase 10.24 — POS Transaction Controls and Legacy Workflow Refinement
- StoreItemDeliveryRequest
- VoidOrderRequest
- 10.23H-security-data-integrity/CONTEXT.md
- devDependencies
- tsconfig.json
- ManagerUserManagementApiTest
- AGENTS.md
- 2026_10_26_000000_create_official_receipt_sequences_table.php
- Phase 10.23A — Accounting Role, Customer Normalization, Credit Payments, and O.R Number
- Modal
- Phase 10.22C — Inventory Reconciliation
- LoginSlideshow.tsx
- printing.ts
- auth.ts
- main.ts
- SaleRemittanceApiTest
- CashierReportView.tsx
- StoreCreditPaymentRequest
- Phase 10.28C — Manager Operational Access & UI Reconciliation
- 2026_09_30_040000_create_spoilages_table.php
- assets.d.ts
- scripts
- Desktop UX and Product Management polish (2026-11-10)
- Illuminate\Foundation\Http\FormRequest
- AccountingCreditApiTest
- 2026_09_30_010000_create_inventory_movements_table.php
- Phase 10.28A — Manager Role & Station Scope Foundation
- Illuminate\Database\Seeder
- ManagerStationScopeApiTest
- SpoilageApiTest
- pricing.md
- OrTransactionApiTest
- StoreSpoilageRequest
- 2026_10_26_010000_create_credit_payments_table.php
- Panel.tsx
- StoreCustomerRequest
- StoreUserRequest
- StoreSaleRemittanceRequest
- Reporting Context
- CashierReportApiTest
- ItemController.php
- HealthEndpointTest
- dependencies
- TaxStatus
- StoreStationItemRequest
- Architecture.md
- ReceiveItemDeliveryRequest
- 2026_09_30_030000_create_item_delivery_items_table.php
- 10.23UI.1-user-deactivation/CONTEXT.md
- 2026_09_30_050000_create_spoilage_items_table.php
- Phase 10.25 — MISC Payment and Cashier Report
- Inventory Context
- Phase 10.28D — Delivery Role & Access Boundary
- Illuminate\Database\Migrations\Migration
- 14. URL / API Naming
- 2026_11_24_010000_create_operational_notifications_table.php
- Phase 10.19 status — Complete (2026-10-05)
- Controller
- DeliveryRoleAccessApiTest
- 2026_09_27_040000_create_station_items_table.php

## God Nodes (most connected - your core abstractions)
1. `User` - 85 edges
2. `getUserFacingApiMessage()` - 82 edges
3. `Order` - 75 edges
4. `Button` - 69 edges
5. `Station` - 68 edges
6. `TestCase` - 64 edges
7. `apiRequest()` - 60 edges
8. `Alert()` - 57 edges
9. `Item` - 56 edges
10. `Modal()` - 55 edges

## Surprising Connections (you probably didn't know these)
- `9.6 Item Management (Phase 10.4)` --references--> `ItemResource`  [INFERRED]
  POS Memory/Architecture.md → backend/app/Http/Resources/ItemResource.php
- `Phase 10.26 — Role + Station authorization and Delivery receiving (2026-11-24)` --references--> `StationAccessService`  [INFERRED]
  POS Memory/Architecture.md → backend/app/Services/StationAccessService.php
- `Phase 10.28A — Manager Station authorization foundation (2026-11-24)` --references--> `StationAccessService`  [INFERRED]
  POS Memory/Architecture.md → backend/app/Services/StationAccessService.php
- `Phase 10.28A Handoff — Manager Station scope foundation 2026-11-24` --references--> `StationAccessService`  [INFERRED]
  POS Memory/HandOff.md → backend/app/Services/StationAccessService.php
- `Phase 10.28C Handoff — Manager operational access 2026-11-25` --references--> `StationAccessService`  [INFERRED]
  POS Memory/HandOff.md → backend/app/Services/StationAccessService.php

## Import Cycles
- None detected.

## Communities (168 total, 69 thin omitted)

### Community 1 - "OrdersPage.tsx"
Cohesion: 0.10
Nodes (33): Modal(), ModalProps, useToast(), SidebarProfileMenuProps, Button, ButtonProps, ButtonVariant, Input (+25 more)

### Community 2 - "OrdersPage.tsx"
Cohesion: 0.07
Nodes (55): Props, StockQuantity(), CurrentOrderTable(), PaymentReceipt(), PosItemSearch(), add(), addFromSearch(), onSearchKeyDown() (+47 more)

### Community 3 - "composer.json"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, dev-master, config (+38 more)

### Community 4 - "User"
Cohesion: 0.10
Nodes (5): Station, StationItem, User, TaxSettingApiTest, TestCase

### Community 5 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.05
Nodes (14): TaxStatus, NonVat, VatRegistered, {closure#1}(), CreditPayment, InventoryMovement, ItemDeliveryItem, OperationalNotification (+6 more)

### Community 6 - "Development Handoff"
Cohesion: 0.06
Nodes (33): Current development status (2026-10-07), Development log — 2026-09-30 (Phase 10.16 and POS follow-up), Development log — 2026-10-01 (POS F3/F4 payment controls), Phase 10.11B current-state note, Phase 10.12 current-state note, Phase 10.13 current-state note, Phase 10.14.1 current-state note, Phase 10.14 current-state note (+25 more)

### Community 7 - "SaleRemittancesPage.tsx"
Cohesion: 0.24
Nodes (11): StatusSort, StatusSortHeader(), cents(), EMPTY, money, SaleRemittancesPage(), submit(), loadSaleRemittances() (+3 more)

### Community 8 - "Rules.md"
Cohesion: 0.07
Nodes (26): 10. PHP Variable Naming, 11. React Component Naming, 12. React Function Naming, 13. React Variable Naming, 15. Page Naming, 16. Eloquent Rules, 18 Order Processing Rule, 19. Validation (+18 more)

### Community 9 - "ItemDeliveryController.php"
Cohesion: 0.08
Nodes (8): {closure#10}(), {closure#12}(), {closure#15}(), {closure#17}(), ItemDelivery, DeliveryNotificationsHistoryApiTest, DeliveryVarianceInventoryApiTest, DeliveryWorkflowApiTest

### Community 10 - "package.json"
Cohesion: 0.14
Nodes (12): description, main, name, private, version, electron-vite, @types/node, @types/react (+4 more)

### Community 13 - "Illuminate\Http\JsonResponse"
Cohesion: 0.12
Nodes (7): AuthController, PosItemController, {closure#5}(), {closure#6}(), UserController, UserResource, Changes made

### Community 15 - "LoadingState"
Cohesion: 0.15
Nodes (18): AlertProps, toneIcons, EMPTY, iconSizeStatus, blank(), CustomerManagementPage(), open(), save() (+10 more)

### Community 16 - "PRD.md"
Cohesion: 0.06
Nodes (31): 10. Consignee Requirements, 11. Consignment Requirements, 12. Orders / POS Requirements, 13. Payment Flow, 14. Hardware Requirements, 15. Initial Release Boundary, 16. Future Expansion, 1. Product Overview (+23 more)

### Community 17 - "CashierReportController.php"
Cohesion: 0.09
Nodes (4): CashierReportController, {closure#3}(), {closure#4}(), Phase 10.25 — MISC Payment and Cashier Report (2026-11-17)

### Community 18 - "CustomerController.php"
Cohesion: 0.18
Nodes (4): {closure#4}(), {closure#5}(), CustomerController, CustomerResource

### Community 19 - "Phase 10.28B — Manager User Management"
Cohesion: 0.15
Nodes (13): Create rule, Cross-Station and role-escalation protection, Database decision, Deactivate/reactivate rule, Existing implementation found, Goal, Known gaps, Manager list scope (+5 more)

### Community 21 - "SpoilageController.php"
Cohesion: 0.07
Nodes (6): {closure#1}(), PosCheckoutController, SpoilageController, SpoilageResource, OfficialReceiptNumberService, {closure#1}()

### Community 24 - "getUserFacingApiMessage"
Cohesion: 0.09
Nodes (58): Alert(), LoadingState(), AdminPageSize, Pagination(), Props, SearchField(), OrderDetailView(), CustomerSelector() (+50 more)

### Community 25 - "Controller"
Cohesion: 0.10
Nodes (4): CreditMonitoringController, {closure#1}(), CreditPaymentController, CreditMonitoringResource

### Community 26 - "getUserFacingApiMessage"
Cohesion: 0.15
Nodes (21): deliveryStatusLabel(), ItemDeliveriesPage(), confirmReceipt(), saveDraft(), submitDraft(), view(), receivedPreview(), validReceived() (+13 more)

### Community 28 - "StationItemController.php"
Cohesion: 0.15
Nodes (3): {closure#6}(), StationItemController, StationItemResource

### Community 29 - "index.tsx"
Cohesion: 0.19
Nodes (12): useAuth(), LoginPage(), PosRoute(), ProtectedRoute(), RoleRoute(), CashierHomePage(), CashierReportPage(), RoleHomePage() (+4 more)

### Community 30 - "compilerOptions"
Cohesion: 0.11
Nodes (17): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, isolatedModules, jsx, lib, module (+9 more)

### Community 31 - "Order"
Cohesion: 0.09
Nodes (6): OrderVoidController, {closure#11}(), {closure#12}(), {closure#13}(), OrderDetailResource, Order

### Community 33 - "PricesPage"
Cohesion: 0.18
Nodes (16): EMPTY, EMPTY_OPTIONS, money, PricesPage(), activate(), save(), activatePrice(), addPrice() (+8 more)

### Community 34 - "Development Rules"
Cohesion: 0.05
Nodes (43): API-only backend, 🎨 Brand Design System & Components, Cash drawer integration POC, Common Icon Mapping, Current POS interaction rules (2026-10-01), Developer context architecture, Development Rules, Historical Phase 10.17 Privilege rules (retired by Phase 10.26A) (+35 more)

### Community 35 - "POS Memory Context.md"
Cohesion: 0.16
Nodes (7): Phase 10.24 Schema, Obsidian + Graphify + ICM, POS Memory Context Router, Accounting Context, Credit Payments Context, Customer Context, Delivery Workflow Reference

### Community 36 - "Architecture"
Cohesion: 0.06
Nodes (34): API-only backend cleanup (2026-10-07), Architecture, Current POS layout and in-place cashier actions (2026-10-01), Historical Phase 10.17 Privilege and Privilege Assignment (2026-10-01; retired by Phase 10.26A), Historical Phase 10.22B — Monthly End Inventory (2026-10-21; inactive), Historical Phase 10.22D — Excel Report Export (2026-10-22; Monthly End portion inactive), Phase 10.11B current schema, Phase 10.12 current pricing architecture (+26 more)

### Community 37 - "HandOff.md"
Cohesion: 0.08
Nodes (25): 10. Consignment Screen Observed, 11. POS Screen Observed, 12. Hardware Scope, 13. Architecture Decision, 14. Database Direction, 15. Naming Decision, 16. Current Scope, 17. Future Idea — Customer Food Menu (+17 more)

### Community 40 - "Phase 10.29B — Station-Specific Selling Price"
Cohesion: 0.09
Nodes (21): ACTIVE PRICE AUTHORITY, ADMIN PRICE ACCESS, BUSINESS REVISION, COSTING PRICE ACCESS, CREDIT / DISCOUNT REGRESSION, DATA AUDIT, DATABASE MIGRATION, EXISTING IMPLEMENTATION FOUND (+13 more)

### Community 41 - "Requirement.md"
Cohesion: 0.08
Nodes (24): 10. Authentication Requirements, 11. POS Requirements, 12. Transaction Requirements, 13. Error Handling, 14. Hardware Compatibility, 15. Testing Requirements, 16. Deployment Requirements, 17. Environment Configuration (+16 more)

### Community 43 - "Phase 10.22B — Monthly End Inventory"
Cohesion: 0.25
Nodes (8): Deferred / out of scope, Goal, Inputs, Invariants, Phase 10.22B — Monthly End Inventory, Process and outputs, UI Improvements (2026-11-09), Verification

### Community 44 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.16
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 45 - "UserRole"
Cohesion: 0.10
Nodes (8): UserRole, Accounting, Admin, Costing, EndUser, Manager, Production, RoleStationArchitectureApiTest

### Community 46 - "Phase 10.23H.5 — Reorder Point Activation and Low-Stock Threshold"
Cohesion: 0.40
Nodes (4): Boundaries, Implemented, Phase 10.23H.5 — Reorder Point Activation and Low-Stock Threshold, Verification

### Community 47 - "StationAccessService"
Cohesion: 0.07
Nodes (7): DashboardController, ItemDeliveryController, PriceController, SaleRemittanceController, PriceResource, StationAccessService, Changes made

### Community 48 - "compilerOptions"
Cohesion: 0.15
Nodes (12): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, module, moduleResolution, noEmit, resolveJsonModule (+4 more)

### Community 50 - "OrderItem"
Cohesion: 0.21
Nodes (8): OrderItem, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), OrderVoidService, Phase 10.24 — POS Transaction Controls and Legacy Workflow Refinement (2026-11-16)

### Community 51 - "Phase 10.29A — Role & Station-Scope Architecture Revision"
Cohesion: 0.10
Nodes (19): ACCOUNTING STATION-SCOPE CHANGE, BUSINESS REVISION, COSTING ROLE, DATABASE / MIGRATION DECISION, DELIVERY ROLE RETIREMENT, GOAL, KNOWN GAPS, LEGACY DELIVERY DATA DECISION (+11 more)

### Community 52 - "Phase 10.28E — Delivery Send & Receiving Workflow"
Cohesion: 0.13
Nodes (15): Canonical state machine, Concurrency and transaction safety, Database decision, Draft workflow, Existing implementation found, Goal, Inventory effect, Known gaps and next phase (+7 more)

### Community 53 - "ItemsPage.tsx"
Cohesion: 0.16
Nodes (19): ItemFieldErrors, ItemForm(), Props, EMPTY_LIST, fieldErrorsFrom(), FormDialog, ItemsPage(), changeStatus() (+11 more)

### Community 54 - ".admin"
Cohesion: 0.24
Nodes (10): UserFactory, Phase 10.23A — Accounting and Credit Architecture, Database Schema — legacy field notes, Historical Monthly End structures (removed from clean schema), Historical Phase 10.22C reconciliation additions, Phase 10.23A Schema, Authentication and User Integrity Context, Current role authority (Phase 10.29A) (+2 more)

### Community 55 - "AppHeader.tsx"
Cohesion: 0.15
Nodes (14): AppHeader(), openDelivery(), deliveryStatusLabel(), EMPTY_NOTIFICATIONS, SidebarProfileMenu(), saveProfile(), deliveryStatusLabel(), EMPTY (+6 more)

### Community 56 - "University HomeStay POS"
Cohesion: 0.08
Nodes (24): Current continuation baseline (2026-11-16), Delivery global-scope User Management follow-up 2026-11-25, Development Handoff, Mascot application branding (2026-10-27), Monthly End Inventory UI Improvements (2026-11-09), Phase 10.23A — Accounting/Credit UI and payment-time corrections (2026-10-27), Phase 10.23H.5 — Reorder Point Activation and Low-Stock Threshold (2026-10-26), Phase 10.25 Handoff — 2026-11-17 (+16 more)

### Community 57 - "Customer"
Cohesion: 0.12
Nodes (4): Customer, DashboardApiTest, ReportExcelExportApiTest, SalesReportApiTest

### Community 58 - "Phase 10.28G — Delivery Notifications & History"
Cohesion: 0.12
Nodes (16): Cancelled cleanup, Database decision, Delivery history, Existing implementation found, Finalized detail, Goal, Known gaps, Manual verification (+8 more)

### Community 61 - "Phase 10.26 — Operational Roles, Station-Scoped Management & Delivery Receiving"
Cohesion: 0.22
Nodes (9): Authorization and roles, Compatibility and schema, Deferred, Delivery receiving, Delivery UI refinements — 2026-11-24, Manager, Notifications, Phase 10.26 — Operational Roles, Station-Scoped Management & Delivery Receiving (+1 more)

### Community 66 - "Phase 10.22D — Excel Report Export"
Cohesion: 0.33
Nodes (6): Goal, Inputs, Invariants, Outputs, Phase 10.22D — Excel Report Export, Verification

### Community 68 - "bootstrap/app.php"
Cohesion: 0.17
Nodes (4): EnsureUserHasRole, {closure#1}(), {closure#2}(), {closure#3}()

### Community 69 - "Phase 10.26A — Remove Privilege and Privilege Assignment"
Cohesion: 0.22
Nodes (8): Current roles, Goal, Legacy database decision, Next, Phase 10.26A — Remove Privilege and Privilege Assignment, Removed API and authorization dependencies, Removed UI, Verification

### Community 73 - "Phase 10.28F — Delivery Variance & Inventory Posting Review"
Cohesion: 0.12
Nodes (17): Atomicity and duplicate protection, Database decision, Existing implementation found, Goal, Historical integrity, Inventory posting, Known gaps, Manual verification (+9 more)

### Community 75 - "Phase 10.27 — Monthly End Inventory and Reconciliation Removal"
Cohesion: 0.18
Nodes (10): Business decision, Current inventory authority, Database decision and preserved history, Documentation, Manual verification, Phase 10.27 — Monthly End Inventory and Reconciliation Removal, Remaining risks, Removed active surfaces (+2 more)

### Community 76 - "ItemDeliveriesPage.tsx"
Cohesion: 0.08
Nodes (47): LoadingStateProps, ToastContext, ToastContextValue, ToastItem, ToastTone, toneIcons, Badge(), BadgeProps (+39 more)

### Community 77 - "navigation.ts"
Cohesion: 0.15
Nodes (11): AppSidebar(), AppShell(), iconSizeNav, getNavGroupsForRole(), NavGroupKey, navGroupLabels, navGroupOrder, NavItem (+3 more)

### Community 78 - "EmployeesPage.tsx"
Cohesion: 0.11
Nodes (27): Select, SelectOption, SelectProps, EmployeeFieldErrors, EmployeeForm(), EmployeeFormProps, ROLES, EmployeesPage() (+19 more)

### Community 79 - "18. Current Phase"
Cohesion: 0.09
Nodes (29): EnsureUserIsAdmin, 18. Current Phase, Architecture simplification — 2026-09-26, Deferred feature register carried forward, Development credentials (local only — never use in production), Environment decisions (still in force), Phase 10.10 — Transaction History, Phase 10.1 deliverables (+21 more)

### Community 80 - "9.2 Role-Aware Application Navigation (Phase 9)"
Cohesion: 0.20
Nodes (10): 9.10 Orders / POS Foundation (Phase 10.8), 9.11 Payment and Order Finalization (Phase 10.9), 9.12 Transaction History (Phase 10.10), 9.2 Role-Aware Application Navigation (Phase 9), 9.3 Employee Management (Phase 10.1), 9.4 Station Management (Phase 10.2), 9.6 Item Management (Phase 10.4), 9.7 Consignee Management (Phase 10.5) (+2 more)

### Community 81 - "Deferred Work Register"
Cohesion: 0.15
Nodes (13): Accounting, After Phase 10.29A, Customer extensions, Deferred Work Register, Hardware, Inventory, Inventory Reconciliation, Monthly End Inventory (+5 more)

### Community 82 - "App.tsx"
Cohesion: 0.32
Nodes (5): App(), router, ToastProvider(), appRoutes, react-dom

### Community 83 - "University HomeStay POS"
Cohesion: 0.25
Nodes (7): AI Context Architecture, Backend, Communication, Frontend, Layout, Stack notes, University HomeStay POS

### Community 84 - "University HomeStay POS Context Router"
Cohesion: 0.29
Nodes (6): Authority, Core sources, Documentation workflow, Graphify use, Task routing, University HomeStay POS Context Router

### Community 86 - "preload.ts"
Cohesion: 0.25
Nodes (11): AppInfo, CashDrawerResult, APP_GET_INFO, AppIpcChannel, CASH_DRAWER_OPEN, PRINTERS_GET, RECEIPT_PRINT, PrintResult (+3 more)

### Community 87 - ".users"
Cohesion: 0.20
Nodes (9): 9.1 Authentication (Phase 8), Current module boundary — Consignee removal (2026-10-09), Phase 10.23UI — Sidebar Profile and Navigation (2026-10-22), Phase 10.28B — Manager Cashier management (2026-11-24), Consignee and Consignment Account removal (2026-10-09), 17. Money Rules, Checkout finalization rules, Current module boundary — Consignee removal (+1 more)

### Community 88 - "vite-env.d.ts"
Cohesion: 0.38
Nodes (5): AppInfo, ElectronAPI, ImportMeta, ImportMetaEnv, Window

### Community 89 - "Illuminate\Http\Resources\Json\JsonResource"
Cohesion: 0.08
Nodes (7): OrderController, ItemDeliveryResource, OrderHistoryResource, OrderResource, PosItemResource, PosStationInventoryResource, SaleRemittanceResource

### Community 90 - "Phase 10.21 — Non-VAT / Tax Foundation"
Cohesion: 0.29
Nodes (7): Deferred / out of scope, Goal, Inputs, Invariants and process, Outputs, Phase 10.21 — Non-VAT / Tax Foundation, Verification

### Community 91 - "Phase 10.22A — Sales Report"
Cohesion: 0.29
Nodes (7): Deferred / out of scope, Goal, Inputs, Invariants and process, Outputs, Phase 10.22A — Sales Report, Verification

### Community 92 - "apiRequest"
Cohesion: 0.09
Nodes (36): StationFieldErrors, StationForm(), StationFormProps, StationTable(), StationTableProps, money, EMPTY_LIST, fieldErrorsFrom() (+28 more)

### Community 95 - "StationInventoryPage.tsx"
Cohesion: 0.20
Nodes (11): EMPTY_LIST, EMPTY_OPTIONS, assignItemToStation(), loadStationInventory(), PageResponse, removeItemFromStation(), updateStationQuantity(), InventoryItemOption (+3 more)

### Community 96 - "Phase 10.23UI — Sidebar Profile and Navigation"
Cohesion: 0.33
Nodes (5): Goal, Inputs, Invariants, Outputs, Phase 10.23UI — Sidebar Profile and Navigation

### Community 99 - "Phase 10.24 — POS Transaction Controls and Legacy Workflow Refinement"
Cohesion: 0.40
Nodes (5): Delivered, Explicitly deferred, Phase 10.24 — POS Transaction Controls and Legacy Workflow Refinement, Schema ownership, Verification

### Community 101 - "VoidOrderRequest"
Cohesion: 0.22
Nodes (3): VoidOrderItemRequest, VoidOrderItemsRequest, VoidOrderRequest

### Community 102 - "10.23H-security-data-integrity/CONTEXT.md"
Cohesion: 0.20
Nodes (8): Phase 10.23H — Security, Data Integrity, and Code Health, Preserved boundaries, Read next, Scope completed, Verification, Checkout Context, Read, Stable invariants

### Community 104 - "devDependencies"
Cohesion: 0.22
Nodes (9): devDependencies, electron, electron-vite, @types/node, @types/react, @types/react-dom, typescript, vite (+1 more)

### Community 115 - "Phase 10.23A — Accounting Role, Customer Normalization, Credit Payments, and O.R Number"
Cohesion: 0.17
Nodes (11): Credit payments, Customer schema and Credit Limit, Deferred, Goal, Invariants, O.R and Order formats, Phase 10.23A — Accounting Role, Customer Normalization, Credit Payments, and O.R Number, Phase summary (+3 more)

### Community 116 - "Modal"
Cohesion: 0.17
Nodes (19): CartLine, EMPTY, NO_OPTIONS, SpoilagesPage(), confirm(), openForm(), submitForm(), view() (+11 more)

### Community 117 - "Phase 10.22C — Inventory Reconciliation"
Cohesion: 0.33
Nodes (6): Critical invariants, Goal, Inputs, Out of scope, Phase 10.22C — Inventory Reconciliation, Verification

### Community 118 - "LoginSlideshow.tsx"
Cohesion: 0.18
Nodes (5): LoginSlide, LoginSlideshow(), SLIDES, Phase 10.20A — Admin Dashboard and Cashier landing (2026-10-11), Phase 10.23UI — Sidebar Profile and Navigation (2026-10-22)

### Community 119 - "printing.ts"
Cohesion: 0.20
Nodes (16): center(), decimal(), escapeHtml(), formatPrintReceipt(), line(), money(), parseReceipt(), printText() (+8 more)

### Community 120 - "auth.ts"
Cohesion: 0.17
Nodes (24): AlertTone, AuthContext, AuthContextValue, AuthNotice, AuthProvider(), bootstrap(), ApiError, extractLoginErrorMessage() (+16 more)

### Community 121 - "main.ts"
Cohesion: 0.20
Nodes (5): registerAppIpc(), openCashDrawer(), registerCashDrawerIpc(), Phase 10.20D — AQ405A Cash Drawer Integration (2026-10-08), Phase 10.20D AQ405A Cash Drawer Integration — Architecture complete, controller execution deferred (2026-10-08)

### Community 123 - "CashierReportView.tsx"
Cohesion: 0.23
Nodes (11): CashierTables(), EMPTY_FILTERS, itemColumns, formatManilaDate(), CashierReportFilters, loadCashierReport(), parameters(), CashierReportData (+3 more)

### Community 125 - "Phase 10.28C — Manager Operational Access & UI Reconciliation"
Cohesion: 0.22
Nodes (8): Changes made, Cross-Station security and exports, Existing implementation found, Goal and final access matrix, Known gaps and next phase, Phase 10.28C — Manager Operational Access & UI Reconciliation, Read-only restrictions and role regression, Verification

### Community 127 - "assets.d.ts"
Cohesion: 0.40
Nodes (4): *.css, *.jpg, *.png, *.webp

### Community 128 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, postinstall, preview, typecheck

### Community 129 - "Desktop UX and Product Management polish (2026-11-10)"
Cohesion: 0.33
Nodes (6): Admin pagination, Desktop UX and Product Management polish (2026-11-10), Graphify / ICM, Login and Electron readability, Product Management units, Shared footer

### Community 130 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.14
Nodes (4): LoginRequest, StorePriceRequest, StoreStationRequest, UpdateStationItemRequest

### Community 133 - "Phase 10.28A — Manager Role & Station Scope Foundation"
Cohesion: 0.20
Nodes (10): Database decision, Goal, Known gaps, Manager role rule, Manual verification, Next phase, Phase 10.28A — Manager Role & Station Scope Foundation, Server-side scope and IDOR protection (+2 more)

### Community 139 - "StoreSpoilageRequest"
Cohesion: 0.14
Nodes (3): CheckoutOrderRequest, StoreSpoilageRequest, BatchLimitValidationTest

### Community 143 - "StoreUserRequest"
Cohesion: 0.22
Nodes (3): StoreUserRequest, UpdateUserRequest, Current implementation found

### Community 145 - "Reporting Context"
Cohesion: 0.67
Nodes (3): Read, Reporting Context, Stable invariants

### Community 147 - "ItemController.php"
Cohesion: 0.16
Nodes (6): ItemController, StoreItemRequest, UpdateItemRequest, ItemResource, Phase 10.4 deliverables, 14.1 API layer conventions

### Community 149 - "dependencies"
Cohesion: 0.40
Nodes (5): dependencies, lucide-react, react, react-dom, react-router-dom

### Community 152 - "Architecture.md"
Cohesion: 0.08
Nodes (23): 10. Future Architecture, 11. Architecture Principle, 1. Project Overview, 2. Technology Architecture, 3.1 Electron, 3.2 React + TypeScript, 3.3 Laravel, 3.4 MySQL (+15 more)

### Community 158 - "Phase 10.25 — MISC Payment and Cashier Report"
Cohesion: 0.29
Nodes (7): Deferred, Delivered, Formula and boundaries, Phase 10.25 — MISC Payment and Cashier Report, Remaining hardware and release work, Schema ownership, Verification

### Community 159 - "Inventory Context"
Cohesion: 0.67
Nodes (3): Inventory Context, Read, Stable invariants

### Community 160 - "Phase 10.28D — Delivery Role & Access Boundary"
Cohesion: 0.17
Nodes (12): Delivery role definition and Station decision, Existing implementation found, Final access matrix, Goal, Known gaps and next phase, Manual verification, Operational lookups, Phase 10.28D — Delivery Role & Access Boundary (+4 more)

### Community 162 - "14. URL / API Naming"
Cohesion: 0.67
Nodes (3): 14.2 Success response conventions, 14.3 Error response conventions, 14. URL / API Naming

### Community 165 - "Controller"
Cohesion: 0.12
Nodes (6): AccountingDashboardController, HealthController, OperationalNotificationController, {closure#1}(), TaxSettingController, Controller

## Knowledge Gaps
- **13 isolated node(s):** `NonVat`, `VatRegistered`, `Admin`, `Manager`, `EndUser` (+8 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 1162 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **69 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `18. Current Phase` connect `18. Current Phase` to `getUserFacingApiMessage`, `HandOff.md`?**
  _High betweenness centrality (0.143) - this node is a cross-community bridge._
- **Are the 2 inferred relationships involving `User` (e.g. with `9.3 Employee Management (Phase 10.1)` and `Phase 10.1 deliverables`) actually correct?**
  _`User` has 2 INFERRED edges - model-reasoned connections that need verification._
- **What connects `NonVat`, `VatRegistered`, `Admin` to the rest of the system?**
  _13 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `OrdersPage.tsx` be split into smaller, more focused modules?**
  _Cohesion score 0.10102843315184513 - nodes in this community are weakly interconnected._
- **Why does `Phase 10.25 — MISC Payment and Cashier Report (2026-11-17)` connect `CashierReportController.php` to `OrdersPage.tsx`, `Architecture`?**
  _High betweenness centrality (0.128) - this node is a cross-community bridge._
- **Should `OrdersPage.tsx` be split into smaller, more focused modules?**
  _Cohesion score 0.07459505541346974 - nodes in this community are weakly interconnected._
- **Why does `CashierReportView()` connect `OrdersPage.tsx` to `getUserFacingApiMessage`, `CashierReportController.php`, `CashierReportView.tsx`, `index.tsx`?**
  _High betweenness centrality (0.127) - this node is a cross-community bridge._