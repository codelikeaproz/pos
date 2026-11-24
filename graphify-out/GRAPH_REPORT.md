# Graph Report - pos  (2026-11-24)

## Corpus Check
- 330 files · ~157,090 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 69 file(s) not represented in the graph (top: .css 45, (none) 18, .ico 3)

## Summary
- 2472 nodes · 6214 edges · 161 communities (92 shown, 69 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 113 edges (avg confidence: 0.92)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `aa5cf246`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- SpoilageController.php
- TestCase
- OrdersPage.tsx
- composer.json
- Station
- Illuminate\Database\Eloquent\Relations\BelongsTo
- Development Handoff
- SaleRemittancesPage.tsx
- Rules.md
- CustomerController.php
- package.json
- AuthApiTest
- SchemaReconciliationTest
- Illuminate\Http\Request
- UserManagementApiTest
- Alert
- PRD.md
- CashierReportController.php
- StationManagementApiTest
- preload.ts
- PosCheckoutApiTest
- AuthContext.tsx
- MonthlyEndInventoryPage.tsx
- Illuminate\Validation\Rule
- main.ts
- SalesReportController.php
- getUserFacingApiMessage
- Controller
- StationItemController.php
- Panel.tsx
- compilerOptions
- ItemController.php
- PriceManagementApiTest
- StationsPage.tsx
- Development Rules
- UserFactory.php
- Architecture
- HandOff.md
- 2026_09_27_060000_create_order_items_table.php
- ItemDeliveryController.php
- useAuth
- Requirement.md
- EmployeeForm.tsx
- MonthlyEndReportApiTest
- Illuminate\Database\Schema\Blueprint
- CashierReportApiTest
- Phase 10.23H.5 — Reorder Point Activation and Low-Stock Threshold
- MonthlyEndReportController.php
- compilerOptions
- CustomerCreditMonitoringApiTest
- cashierReportService.ts
- Customer
- apiClient.ts
- StoreCustomerRequest
- .admin
- OrTransactionApiTest
- University HomeStay POS
- StoreUserRequest
- EnsureUserIsAdmin
- SalesReportPage.tsx
- devDependencies
- StoreSpoilageRequest
- ItemDeliveryApiTest
- PosItemApiTest
- UserRole
- PriceController.php
- Phase 10.22D — Excel Report Export
- AppServiceProvider.php
- bootstrap/app.php
- StoreStationItemRequest
- 2026_09_30_000000_create_prices_table.php
- Illuminate\Support\Facades\Schema
- .prices
- scripts
- StationItemApiTest
- dependencies
- MonthlyEndInventoryPage.tsx
- LoginSlideshow.tsx
- BatchLimitValidationTest.php
- 9.2 Role-Aware Application Navigation (Phase 9)
- Deferred Work Register
- 🧩 Icon System
- University HomeStay POS
- University HomeStay POS Context Router
- 0001_01_01_000001_create_cache_table.php
- Illuminate\Foundation\Http\FormRequest
- 2026_10_21_010000_create_monthly_end_reports_tables.php
- Illuminate\Http\Resources\Json\JsonResource
- Phase 10.21 — Non-VAT / Tax Foundation
- Phase 10.22A — Sales Report
- NotificationsPage.tsx
- 2026_09_27_020000_create_items_table.php
- 2026_09_27_045000_create_customers_table.php
- 2026_09_25_162514_create_personal_access_tokens_table.php
- AppSidebar.tsx
- Illuminate\Database\Migrations\Migration
- 2026_09_30_020000_create_item_deliveries_table.php
- ReconcileMonthlyEndItemsRequest
- MonthlyEndReportResource
- OrderItem
- SaleRemittanceApiTest
- StoreMonthlyEndReportRequest
- tsconfig.json
- Architecture.md
- AGENTS.md
- 2026_10_26_000000_create_official_receipt_sequences_table.php
- Phase 10.23A — Accounting Role, Customer Normalization, Credit Payments, and O.R Number
- SpoilagesPage.tsx
- Phase 10.22C — Inventory Reconciliation
- ItemsPage.tsx
- printing.ts
- 10.23H-security-data-integrity/CONTEXT.md
- OrdersPage
- AccountingCreditApiTest
- StationController.php
- OrderDetailResource
- Phase 10.23UI — Sidebar Profile and Navigation
- 2026_09_30_040000_create_spoilages_table.php
- assets.d.ts
- MonthlyEndReconciliationApiTest
- StorePriceRequest
- Phase 8 — Simple Authentication / Login Foundation
- OrderVoidActions.tsx
- POS Memory Context.md
- printing.md
- Illuminate\Database\Seeder
- Order
- SpoilageApiTest
- CreditMonitoringPage
- UpdateMonthlyEndCountsRequest
- UpdateStationRequest
- 2026_10_26_010000_create_credit_payments_table.php
- 18. Current Phase
- Reporting Context
- Desktop UX and Product Management polish (2026-11-10)
- User.php
- StoreCreditPaymentRequest
- Phase 10.24 — POS Transaction Controls and Legacy Workflow Refinement
- Illuminate\Support\Facades\DB
- PricesPage.tsx
- Inventory Context
- UpdateTaxSettingRequest
- HealthEndpointTest
- 10.23UI.1-user-deactivation/CONTEXT.md
- 2026_09_30_050000_create_spoilage_items_table.php
- Phase 10.25 — MISC Payment and Cashier Report
- 2026_10_21_000000_create_tax_settings_table.php
- 2026_10_01_000000_create_privileges_table.php
- 2026_10_01_010000_create_user_privilege_table.php
- 2026_11_24_010000_create_operational_notifications_table.php
- Phase 10.19 status — Complete (2026-10-05)

## God Nodes (most connected - your core abstractions)
1. `getUserFacingApiMessage()` - 89 edges
2. `User` - 73 edges
3. `Order` - 72 edges
4. `Button` - 69 edges
5. `apiRequest()` - 60 edges
6. `Alert()` - 59 edges
7. `Station` - 55 edges
8. `Modal()` - 55 edges
9. `TestCase` - 54 edges
10. `OrdersPage()` - 53 edges

## Surprising Connections (you probably didn't know these)
- `Phase 10.4 verification — 2026-09-27` --references--> `EnsureUserIsAdmin`  [INFERRED]
  POS Memory/HandOff.md → backend/app/Http/Middleware/EnsureUserIsAdmin.php
- `9.6 Item Management (Phase 10.4)` --references--> `ItemResource`  [INFERRED]
  POS Memory/Architecture.md → backend/app/Http/Resources/ItemResource.php
- `Phase 10.19.3 58 mm HTML receipt preview (2026-10-06)` --references--> `PaymentReceipt()`  [INFERRED]
  POS Memory/Architecture.md → frontend/src/features/pos/PaymentReceipt.tsx
- `14.1 API layer conventions` --references--> `OrderController`  [INFERRED]
  POS Memory/Rules.md → backend/app/Http/Controllers/Api/OrderController.php
- `14.1 API layer conventions` --references--> `StationController`  [INFERRED]
  POS Memory/Rules.md → backend/app/Http/Controllers/Api/StationController.php

## Import Cycles
- None detected.

## Communities (161 total, 69 thin omitted)

### Community 1 - "TestCase"
Cohesion: 0.11
Nodes (7): Item, Price, Station, StationItem, User, TaxSettingApiTest, TestCase

### Community 2 - "OrdersPage.tsx"
Cohesion: 0.09
Nodes (49): LoadingState(), Modal(), Button, Props, StockQuantity(), CashReceivedDialog(), confirm(), CurrentOrderTable() (+41 more)

### Community 3 - "composer.json"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, dev-master, config (+38 more)

### Community 5 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.05
Nodes (13): TaxStatus, NonVat, VatRegistered, CreditPayment, InventoryMovement, ItemDeliveryItem, MonthlyEndReportItem, OperationalNotification (+5 more)

### Community 6 - "Development Handoff"
Cohesion: 0.06
Nodes (33): Consignee and Consignment Account removal (2026-10-09), Current development status (2026-10-07), Development log — 2026-09-30 (Phase 10.16 and POS follow-up), Development log — 2026-10-01 (POS F3/F4 payment controls), Phase 10.12 current-state note, Phase 10.13 current-state note, Phase 10.14.1 current-state note, Phase 10.14 current-state note (+25 more)

### Community 7 - "SaleRemittancesPage.tsx"
Cohesion: 0.24
Nodes (11): StatusSort, StatusSortHeader(), cents(), EMPTY, money, SaleRemittancesPage(), submit(), loadSaleRemittances() (+3 more)

### Community 8 - "Rules.md"
Cohesion: 0.07
Nodes (29): 10. PHP Variable Naming, 11. React Component Naming, 12. React Function Naming, 13. React Variable Naming, 15. Page Naming, 16. Eloquent Rules, 17. Money Rules, 18 Order Processing Rule (+21 more)

### Community 9 - "CustomerController.php"
Cohesion: 0.18
Nodes (4): {closure#4}(), {closure#5}(), CustomerController, CustomerResource

### Community 10 - "package.json"
Cohesion: 0.14
Nodes (12): description, main, name, private, version, electron-vite, @types/node, @types/react (+4 more)

### Community 11 - "AuthApiTest"
Cohesion: 0.07
Nodes (3): AuthApiTest, ItemManagementApiTest, OrderHistoryApiTest

### Community 13 - "Illuminate\Http\Request"
Cohesion: 0.10
Nodes (8): AuthController, OrderController, PosItemController, SaleRemittanceController, {closure#5}(), {closure#6}(), UserController, UserResource

### Community 15 - "Alert"
Cohesion: 0.14
Nodes (23): Pagination(), SearchField(), CustomerSelector(), EMPTY, PosTransactionsDialog(), back(), close(), view() (+15 more)

### Community 16 - "PRD.md"
Cohesion: 0.06
Nodes (31): 10. Consignee Requirements, 11. Consignment Requirements, 12. Orders / POS Requirements, 13. Payment Flow, 14. Hardware Requirements, 15. Initial Release Boundary, 16. Future Expansion, 1. Product Overview (+23 more)

### Community 17 - "CashierReportController.php"
Cohesion: 0.19
Nodes (4): CashierReportController, {closure#3}(), {closure#4}(), Phase 10.25 — MISC Payment and Cashier Report (2026-11-17)

### Community 19 - "preload.ts"
Cohesion: 0.25
Nodes (11): AppInfo, CashDrawerResult, APP_GET_INFO, AppIpcChannel, CASH_DRAWER_OPEN, PRINTERS_GET, RECEIPT_PRINT, PrintResult (+3 more)

### Community 21 - "AuthContext.tsx"
Cohesion: 0.17
Nodes (23): AlertTone, AuthContext, AuthContextValue, AuthNotice, AuthProvider(), bootstrap(), ApiError, extractLoginErrorMessage() (+15 more)

### Community 22 - "MonthlyEndInventoryPage.tsx"
Cohesion: 0.13
Nodes (26): cents(), currentManila(), MonthlyEndInventoryPage(), create(), exportExcel(), finalize(), prepareFinalize(), reconcile() (+18 more)

### Community 24 - "main.ts"
Cohesion: 0.20
Nodes (5): registerAppIpc(), openCashDrawer(), registerCashDrawerIpc(), Phase 10.20D — AQ405A Cash Drawer Integration (2026-10-08), Phase 10.20D AQ405A Cash Drawer Integration — Architecture complete, controller execution deferred (2026-10-08)

### Community 25 - "SalesReportController.php"
Cohesion: 0.10
Nodes (7): UserRole, Accounting, Admin, Delivery, EndUser, Manager, SalesReportController

### Community 26 - "getUserFacingApiMessage"
Cohesion: 0.10
Nodes (30): SidebarProfileMenu(), saveProfile(), view(), CartLine, EMPTY, ItemDeliveriesPage(), confirmReceipt(), saveDraft() (+22 more)

### Community 27 - "Controller"
Cohesion: 0.07
Nodes (7): AccountingDashboardController, DashboardController, HealthController, OperationalNotificationController, {closure#1}(), TaxSettingController, Controller

### Community 28 - "StationItemController.php"
Cohesion: 0.15
Nodes (3): {closure#7}(), StationItemController, StationItemResource

### Community 30 - "compilerOptions"
Cohesion: 0.11
Nodes (17): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, isolatedModules, jsx, lib, module (+9 more)

### Community 31 - "ItemController.php"
Cohesion: 0.15
Nodes (6): ItemController, StoreItemRequest, UpdateItemRequest, ItemResource, Phase 10.4 deliverables, 14.1 API layer conventions

### Community 33 - "StationsPage.tsx"
Cohesion: 0.14
Nodes (21): StationFieldErrors, StationForm(), StationFormProps, StationTable(), StationTableProps, EMPTY_LIST, fieldErrorsFrom(), FormDialog (+13 more)

### Community 34 - "Development Rules"
Cohesion: 0.06
Nodes (31): API-only backend, Cash drawer integration POC, Current module boundary — Consignee removal, Current POS interaction rules (2026-10-01), Developer context architecture, Development Rules, Migration ownership, O.R Transaction rules (Phase 10.19, superseded by Phase 10.23A numbering) (+23 more)

### Community 36 - "Architecture"
Cohesion: 0.07
Nodes (28): API-only backend cleanup (2026-10-07), Architecture, Current module boundary — Consignee removal (2026-10-09), Current POS layout and in-place cashier actions (2026-10-01), Phase 10.13 current Item Delivery architecture, Phase 10.14.1 confirmed legacy-facing sidebar, Phase 10.15 Customer and Credit Monitoring architecture, Phase 10.16.1 compact UI and Station Inventory summary (2026-10-01) (+20 more)

### Community 37 - "HandOff.md"
Cohesion: 0.08
Nodes (25): 10. Consignment Screen Observed, 11. POS Screen Observed, 12. Hardware Scope, 13. Architecture Decision, 14. Database Direction, 15. Naming Decision, 16. Current Scope, 17. Future Idea — Customer Food Menu (+17 more)

### Community 39 - "ItemDeliveryController.php"
Cohesion: 0.06
Nodes (19): {closure#10}(), {closure#12}(), {closure#13}(), {closure#15}(), ItemDeliveryController, ReceiveItemDeliveryRequest, StoreItemDeliveryRequest, ItemDelivery (+11 more)

### Community 40 - "useAuth"
Cohesion: 0.17
Nodes (13): App(), router, ToastProvider(), useAuth(), PosRoute(), ProtectedRoute(), RoleRoute(), CashierHomePage() (+5 more)

### Community 41 - "Requirement.md"
Cohesion: 0.09
Nodes (21): 10. Authentication Requirements, 11. POS Requirements, 12. Transaction Requirements, 13. Error Handling, 14. Hardware Compatibility, 15. Testing Requirements, 16. Deployment Requirements, 17. Environment Configuration (+13 more)

### Community 42 - "EmployeeForm.tsx"
Cohesion: 0.14
Nodes (20): EmployeeFieldErrors, EmployeesPage(), handleSave(), handleStatusChange(), EMPTY_LIST, EMPTY_OPTIONS, fieldErrorsFrom(), FormDialog (+12 more)

### Community 43 - "MonthlyEndReportApiTest"
Cohesion: 0.19
Nodes (9): MonthlyEndReportApiTest, Deferred / out of scope, Goal, Inputs, Invariants, Phase 10.22B — Monthly End Inventory, Process and outputs, UI Improvements (2026-11-09) (+1 more)

### Community 44 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 46 - "Phase 10.23H.5 — Reorder Point Activation and Low-Stock Threshold"
Cohesion: 0.40
Nodes (4): Boundaries, Implemented, Phase 10.23H.5 — Reorder Point Activation and Low-Stock Threshold, Verification

### Community 47 - "MonthlyEndReportController.php"
Cohesion: 0.09
Nodes (6): {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}(), MonthlyEndReport, ReportExportService

### Community 48 - "compilerOptions"
Cohesion: 0.15
Nodes (12): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, module, moduleResolution, noEmit, resolveJsonModule (+4 more)

### Community 50 - "cashierReportService.ts"
Cohesion: 0.31
Nodes (7): CashierReportFilters, loadCashierReport(), parameters(), CashierReportData, CashierReportGroup, CashierReportItem, CashierReportPeriod

### Community 51 - "Customer"
Cohesion: 0.12
Nodes (4): Customer, DashboardApiTest, ReportExcelExportApiTest, SalesReportApiTest

### Community 52 - "apiClient.ts"
Cohesion: 0.09
Nodes (32): Alert(), Select, SelectOption, SelectProps, AccountingDashboardPage(), money, EMPTY_LIST, EMPTY_OPTIONS (+24 more)

### Community 54 - ".admin"
Cohesion: 0.23
Nodes (9): 9.1 Authentication (Phase 8), 9.3 Employee Management (Phase 10.1), Phase 10.17 Privilege and Privilege Assignment (2026-10-01), Phase 10.23A — Accounting and Credit Architecture, Phase 10.23A Schema, Stable invariants, 14.2 Success response conventions, 14.3 Error response conventions (+1 more)

### Community 56 - "University HomeStay POS"
Cohesion: 0.18
Nodes (11): Current continuation baseline (2026-11-16), Development Handoff, Mascot application branding (2026-10-27), Monthly End Inventory UI Improvements (2026-11-09), Phase 10.23A — Accounting/Credit UI and payment-time corrections (2026-10-27), Phase 10.23H.5 — Reorder Point Activation and Low-Stock Threshold (2026-10-26), Phase 10.25 Handoff — 2026-11-17, Phase 10.26 Handoff — 2026-11-24 (+3 more)

### Community 57 - "StoreUserRequest"
Cohesion: 0.29
Nodes (3): StoreUserRequest, UpdateUserRequest, Architecture simplification — 2026-09-26

### Community 58 - "EnsureUserIsAdmin"
Cohesion: 0.24
Nodes (11): EnsureUserIsAdmin, Deferred feature register carried forward, Phase 10.1 deliverables, Phase 10.1 — Employee Management, Phase 10.1 verification — 2026-09-26, Phase 10.2 deliverables, Phase 10.2 — Station Management, Phase 10.2 verification — 2026-09-27 (+3 more)

### Community 59 - "SalesReportPage.tsx"
Cohesion: 0.10
Nodes (39): Badge(), BadgeProps, BadgeTone, Table(), TableColumn, TableProps, EmployeeTable(), EmployeeTableProps (+31 more)

### Community 60 - "devDependencies"
Cohesion: 0.22
Nodes (9): devDependencies, electron, electron-vite, @types/node, @types/react, @types/react-dom, typescript, vite (+1 more)

### Community 66 - "Phase 10.22D — Excel Report Export"
Cohesion: 0.33
Nodes (6): Goal, Inputs, Invariants, Outputs, Phase 10.22D — Excel Report Export, Verification

### Community 68 - "bootstrap/app.php"
Cohesion: 0.28
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 70 - "2026_09_30_000000_create_prices_table.php"
Cohesion: 0.25
Nodes (5): backfillPrices(), {closure#1}(), {closure#2}(), {closure#5}(), up()

### Community 72 - ".prices"
Cohesion: 0.20
Nodes (8): Phase 10.11B current schema, Phase 10.12 current pricing architecture, Phase 10.11B current-state note, Project Documentation, Requirements, University HomeStay POS, Phase 10.11B current rules, Phase 10.12 current pricing rules

### Community 73 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, postinstall, preview, typecheck

### Community 75 - "dependencies"
Cohesion: 0.40
Nodes (5): dependencies, lucide-react, react, react-dom, react-router-dom

### Community 76 - "MonthlyEndInventoryPage.tsx"
Cohesion: 0.08
Nodes (40): AlertProps, toneIcons, LoadingStateProps, ModalProps, SidebarProfileMenuProps, ButtonProps, ButtonVariant, CustomerSort (+32 more)

### Community 77 - "LoginSlideshow.tsx"
Cohesion: 0.18
Nodes (5): LoginSlide, LoginSlideshow(), SLIDES, Phase 10.20A — Admin Dashboard and Cashier landing (2026-10-11), Phase 10.23UI — Sidebar Profile and Navigation (2026-10-22)

### Community 78 - "BatchLimitValidationTest.php"
Cohesion: 0.15
Nodes (3): CheckoutOrderRequest, StoreSaleRemittanceRequest, BatchLimitValidationTest

### Community 80 - "9.2 Role-Aware Application Navigation (Phase 9)"
Cohesion: 0.22
Nodes (9): 9.10 Orders / POS Foundation (Phase 10.8), 9.11 Payment and Order Finalization (Phase 10.9), 9.12 Transaction History (Phase 10.10), 9.2 Role-Aware Application Navigation (Phase 9), 9.4 Station Management (Phase 10.2), 9.6 Item Management (Phase 10.4), 9.7 Consignee Management (Phase 10.5), 9.8 Consignment Account Management (Phase 10.6) (+1 more)

### Community 81 - "Deferred Work Register"
Cohesion: 0.22
Nodes (9): Accounting, Customer extensions, Deferred Work Register, Hardware, Inventory, Other, POS transaction controls, Reporting (+1 more)

### Community 82 - "🧩 Icon System"
Cohesion: 0.25
Nodes (8): 🎨 Brand Design System & Components, Common Icon Mapping, Icon Library, Icon Rules, Icon Size Guidelines, 🧩 Icon System, Recommended Default, University HomeStay POS

### Community 83 - "University HomeStay POS"
Cohesion: 0.25
Nodes (7): AI Context Architecture, Backend, Communication, Frontend, Layout, Stack notes, University HomeStay POS

### Community 84 - "University HomeStay POS Context Router"
Cohesion: 0.29
Nodes (6): Authority, Core sources, Documentation workflow, Graphify use, Task routing, University HomeStay POS Context Router

### Community 87 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.18
Nodes (3): LoginRequest, StoreStationRequest, UpdateStationItemRequest

### Community 89 - "Illuminate\Http\Resources\Json\JsonResource"
Cohesion: 0.08
Nodes (5): ItemDeliveryResource, OrderHistoryResource, PosItemResource, PosStationInventoryResource, SaleRemittanceResource

### Community 90 - "Phase 10.21 — Non-VAT / Tax Foundation"
Cohesion: 0.29
Nodes (7): Deferred / out of scope, Goal, Inputs, Invariants and process, Outputs, Phase 10.21 — Non-VAT / Tax Foundation, Verification

### Community 91 - "Phase 10.22A — Sales Report"
Cohesion: 0.29
Nodes (7): Deferred / out of scope, Goal, Inputs, Invariants and process, Outputs, Phase 10.22A — Sales Report, Verification

### Community 92 - "NotificationsPage.tsx"
Cohesion: 0.40
Nodes (7): EMPTY, NotificationsPage(), open(), loadNotifications(), markNotificationRead(), NotificationList, OperationalNotification

### Community 96 - "AppSidebar.tsx"
Cohesion: 0.12
Nodes (12): AppHeader(), AppSidebar(), AppShell(), iconSizeNav, getNavGroupsForRole(), NavGroupKey, navGroupLabels, navGroupOrder (+4 more)

### Community 101 - "OrderItem"
Cohesion: 0.25
Nodes (7): OrderItem, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), OrderVoidService

### Community 112 - "Architecture.md"
Cohesion: 0.09
Nodes (20): 10. Future Architecture, 11. Architecture Principle, 1. Project Overview, 2. Technology Architecture, 3.1 Electron, 3.2 React + TypeScript, 3.3 Laravel, 3.4 MySQL (+12 more)

### Community 115 - "Phase 10.23A — Accounting Role, Customer Normalization, Credit Payments, and O.R Number"
Cohesion: 0.17
Nodes (11): Credit payments, Customer schema and Credit Limit, Deferred, Goal, Invariants, O.R and Order formats, Phase 10.23A — Accounting Role, Customer Normalization, Credit Payments, and O.R Number, Phase summary (+3 more)

### Community 116 - "SpoilagesPage.tsx"
Cohesion: 0.11
Nodes (25): CashierReportDialog(), CashierReportView(), CashierTables(), EMPTY_FILTERS, itemColumns, formatManilaDate(), CartLine, EMPTY (+17 more)

### Community 117 - "Phase 10.22C — Inventory Reconciliation"
Cohesion: 0.33
Nodes (6): Critical invariants, Goal, Inputs, Out of scope, Phase 10.22C — Inventory Reconciliation, Verification

### Community 118 - "ItemsPage.tsx"
Cohesion: 0.14
Nodes (22): ItemFieldErrors, ItemForm(), Props, ItemTable(), pesoFormatter, Props, EMPTY_LIST, fieldErrorsFrom() (+14 more)

### Community 119 - "printing.ts"
Cohesion: 0.20
Nodes (16): center(), decimal(), escapeHtml(), formatPrintReceipt(), line(), money(), parseReceipt(), printText() (+8 more)

### Community 120 - "10.23H-security-data-integrity/CONTEXT.md"
Cohesion: 0.17
Nodes (9): Phase 10.23H — Security, Data Integrity, and Code Health, Preserved boundaries, Read next, Scope completed, Verification, Authentication and User Integrity Context, Checkout Context, Read (+1 more)

### Community 121 - "OrdersPage"
Cohesion: 0.11
Nodes (27): validateCartQuantity(), validateManualQuantity(), OrdersPage(), addItem(), addItemQuantity(), chooseQuantity(), clearCart(), executeShortcutCommand() (+19 more)

### Community 124 - "OrderDetailResource"
Cohesion: 0.13
Nodes (5): OrderVoidController, VoidOrderItemRequest, VoidOrderItemsRequest, VoidOrderRequest, OrderDetailResource

### Community 125 - "Phase 10.23UI — Sidebar Profile and Navigation"
Cohesion: 0.33
Nodes (5): Goal, Inputs, Invariants, Outputs, Phase 10.23UI — Sidebar Profile and Navigation

### Community 127 - "assets.d.ts"
Cohesion: 0.40
Nodes (4): *.css, *.jpg, *.png, *.webp

### Community 130 - "Phase 8 — Simple Authentication / Login Foundation"
Cohesion: 0.33
Nodes (6): Development credentials (local only — never use in production), Environment decisions (still in force), Phase 7/8 verification and hardening — 2026-09-26, Phase 8 deliverables, Phase 8 — Simple Authentication / Login Foundation, Prior phases

### Community 131 - "OrderVoidActions.tsx"
Cohesion: 0.11
Nodes (23): ToastContext, ToastContextValue, ToastItem, ToastTone, toneIcons, useToast(), OrderVoidActions(), submit() (+15 more)

### Community 132 - "POS Memory Context.md"
Cohesion: 0.18
Nodes (8): Database Schema — legacy field notes, Phase 10.22C reconciliation additions, Phase 10.24 Schema, Obsidian + Graphify + ICM, POS Memory Context Router, Accounting Context, Credit Payments Context, Customer Context

### Community 133 - "printing.md"
Cohesion: 0.50
Nodes (3): Printing and Hardware Context, Read, Stable invariants

### Community 135 - "Order"
Cohesion: 0.06
Nodes (8): CreditMonitoringController, {closure#1}(), CreditPaymentController, {closure#11}(), {closure#12}(), {closure#13}(), CreditMonitoringResource, Order

### Community 137 - "CreditMonitoringPage"
Cohesion: 0.31
Nodes (9): currentManilaDateTimeLocal(), CreditMonitoringPage(), openPayment(), submitPayment(), loadCreditMonitoring(), loadCreditOrder(), recordCreditPayment(), CreditMonitoringList (+1 more)

### Community 141 - "18. Current Phase"
Cohesion: 0.18
Nodes (11): 18. Current Phase, Phase 10.10 — Transaction History, Phase 10.4 — Item Management, Phase 10.4 verification — 2026-09-27, Phase 10.6 — Consignment Account Management, Phase 10.7 — Station Inventory Foundation, Phase 10.8 — Orders / POS Foundation, Phase 10.9 — Payment & Order Finalization (+3 more)

### Community 142 - "Reporting Context"
Cohesion: 0.67
Nodes (3): Read, Reporting Context, Stable invariants

### Community 143 - "Desktop UX and Product Management polish (2026-11-10)"
Cohesion: 0.33
Nodes (6): Admin pagination, Desktop UX and Product Management polish (2026-11-10), Graphify / ICM, Login and Electron readability, Product Management units, Shared footer

### Community 146 - "Phase 10.24 — POS Transaction Controls and Legacy Workflow Refinement"
Cohesion: 0.40
Nodes (5): Delivered, Explicitly deferred, Phase 10.24 — POS Transaction Controls and Legacy Workflow Refinement, Schema ownership, Verification

### Community 147 - "Illuminate\Support\Facades\DB"
Cohesion: 0.13
Nodes (5): {closure#1}(), PosCheckoutController, OrderResource, OfficialReceiptNumberService, Phase 10.24 — POS Transaction Controls and Legacy Workflow Refinement (2026-11-16)

### Community 148 - "PricesPage.tsx"
Cohesion: 0.22
Nodes (12): EMPTY, money, PricesPage(), save(), activatePrice(), addPrice(), loadPriceItemOptions(), loadPrices() (+4 more)

### Community 149 - "Inventory Context"
Cohesion: 0.67
Nodes (3): Inventory Context, Read, Stable invariants

### Community 158 - "Phase 10.25 — MISC Payment and Cashier Report"
Cohesion: 0.29
Nodes (7): Deferred, Delivered, Formula and boundaries, Phase 10.25 — MISC Payment and Cashier Report, Remaining hardware and release work, Schema ownership, Verification

## Knowledge Gaps
- **12 isolated node(s):** `NonVat`, `VatRegistered`, `Admin`, `Manager`, `EndUser` (+7 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 1011 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **69 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `18. Current Phase` connect `18. Current Phase` to `EnsureUserIsAdmin`, `Phase 8 — Simple Authentication / Login Foundation`, `HandOff.md`, `Alert`?**
  _High betweenness centrality (0.181) - this node is a cross-community bridge._
- **Are the 2 inferred relationships involving `User` (e.g. with `9.3 Employee Management (Phase 10.1)` and `Phase 10.1 deliverables`) actually correct?**
  _`User` has 2 INFERRED edges - model-reasoned connections that need verification._
- **What connects `NonVat`, `VatRegistered`, `Admin` to the rest of the system?**
  _12 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `SpoilageController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.09956709956709957 - nodes in this community are weakly interconnected._
- **Why does `Phase 10.25 — MISC Payment and Cashier Report (2026-11-17)` connect `CashierReportController.php` to `SpoilagesPage.tsx`, `Architecture`?**
  _High betweenness centrality (0.162) - this node is a cross-community bridge._
- **Should `TestCase` be split into smaller, more focused modules?**
  _Cohesion score 0.1135593220338983 - nodes in this community are weakly interconnected._
- **Why does `CashierReportView()` connect `SpoilagesPage.tsx` to `OrdersPage.tsx`, `useAuth`, `MonthlyEndInventoryPage.tsx`, `CashierReportController.php`, `cashierReportService.ts`, `apiClient.ts`, `getUserFacingApiMessage`?**
  _High betweenness centrality (0.159) - this node is a cross-community bridge._