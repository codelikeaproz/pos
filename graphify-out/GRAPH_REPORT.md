# Graph Report - pos  (2026-11-23)

## Corpus Check
- 332 files · ~155,747 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 71 file(s) not represented in the graph (top: .css 47, (none) 18, .ico 3)

## Summary
- 2461 nodes · 6215 edges · 149 communities (93 shown, 56 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 108 edges (avg confidence: 0.92)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `4f487954`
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
- apiClient.ts
- package.json
- AuthApiTest
- SchemaReconciliationTest
- Illuminate\Http\JsonResponse
- UserManagementApiTest
- Alert
- PRD.md
- CashierReportController.php
- Station
- ItemManagementApiTest
- PosCheckoutApiTest
- AuthContext.tsx
- MonthlyEndInventoryPage.tsx
- index.tsx
- Customer
- SalesReportController
- ItemDeliveriesPage.tsx
- Controller
- Illuminate\Http\Request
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
- AppSidebar.tsx
- Requirement.md
- EmployeeForm.tsx
- MonthlyEndReportApiTest
- Illuminate\Database\Schema\Blueprint
- Order
- Phase 10.23H.5 — Reorder Point Activation and Low-Stock Threshold
- MonthlyEndReportController.php
- compilerOptions
- CustomerCreditMonitoringApiTest
- Input
- User
- SaleRemittanceController.php
- StationItemController.php
- Pagination
- Customer
- University HomeStay POS
- OrderHistoryApiTest
- EnsureUserIsAdmin
- SalesReportPage.tsx
- devDependencies
- PosTransactionControlsApiTest
- ItemDeliveryApiTest
- ReportExportService
- UserRole
- MonthlyEndReportController
- Phase 10.22D — Excel Report Export
- AppServiceProvider.php
- bootstrap/app.php
- navigation.ts
- 2026_09_30_000000_create_prices_table.php
- Illuminate\Database\Migrations\Migration
- .prices
- scripts
- StationItemApiTest
- App.tsx
- Button
- LoginSlideshow.tsx
- Illuminate\Foundation\Http\FormRequest
- cashierReportService.ts
- 9.2 Role-Aware Application Navigation (Phase 9)
- Deferred Work Register
- 🧩 Icon System
- University HomeStay POS
- University HomeStay POS Context Router
- 0001_01_01_000001_create_cache_table.php
- StationController.php
- 2026_10_21_010000_create_monthly_end_reports_tables.php
- Illuminate\Http\Resources\Json\JsonResource
- Phase 10.21 — Non-VAT / Tax Foundation
- Phase 10.22A — Sales Report
- TaxSettingController.php
- 2026_09_27_020000_create_items_table.php
- 2026_09_27_045000_create_customers_table.php
- Illuminate\Support\Facades\Schema
- dependencies
- 2026_09_27_040000_create_station_items_table.php
- 2026_09_30_020000_create_item_deliveries_table.php
- 2026_09_30_030000_create_item_delivery_items_table.php
- MonthlyEndReportResource
- OrderItem
- SaleRemittanceApiTest
- tsconfig.json
- Architecture.md
- AGENTS.md
- 2026_10_26_000000_create_official_receipt_sequences_table.php
- Phase 10.23A — Accounting Role, Customer Normalization, Credit Payments, and O.R Number
- SpoilagesPage.tsx
- Phase 10.22C — Inventory Reconciliation
- itemService.ts
- printing.ts
- 10.23H-security-data-integrity/CONTEXT.md
- PrivilegeApiTest
- AccountingCreditApiTest
- OrderDetailResource
- Phase 10.23UI — Sidebar Profile and Navigation
- 2026_09_30_040000_create_spoilages_table.php
- assets.d.ts
- MonthlyEndReconciliationApiTest
- SalesReportApiTest
- Phase 8 — Simple Authentication / Login Foundation
- Modal
- POS Memory Context.md
- printing.md
- StorePrivilegeRequest
- CreditMonitoringController.php
- SpoilageApiTest
- CreditMonitoringPage.tsx
- Inventory Context
- 2026_09_27_050000_create_orders_table.php
- 2026_10_26_010000_create_credit_payments_table.php
- 18. Current Phase
- Reporting Context
- Phase 10.24 — POS Transaction Controls and Legacy Workflow Refinement
- Illuminate\Support\Facades\DB
- PricesPage.tsx
- 2026_09_30_050000_create_spoilage_items_table.php
- 10.23UI.1-user-deactivation/CONTEXT.md
- Phase 10.25 — MISC Payment and Cashier Report

## God Nodes (most connected - your core abstractions)
1. `getUserFacingApiMessage()` - 93 edges
2. `Order` - 71 edges
3. `Button` - 71 edges
4. `User` - 70 edges
5. `Alert()` - 63 edges
6. `apiRequest()` - 62 edges
7. `Modal()` - 59 edges
8. `TestCase` - 56 edges
9. `LoadingState()` - 53 edges
10. `OrdersPage()` - 53 edges

## Surprising Connections (you probably didn't know these)
- `Phase 10.19.3 58 mm HTML receipt preview (2026-10-06)` --references--> `PaymentReceipt()`  [INFERRED]
  POS Memory/Architecture.md → frontend/src/features/pos/PaymentReceipt.tsx
- `14.1 API layer conventions` --references--> `OrderController`  [INFERRED]
  POS Memory/Rules.md → backend/app/Http/Controllers/Api/OrderController.php
- `14.1 API layer conventions` --references--> `StationController`  [INFERRED]
  POS Memory/Rules.md → backend/app/Http/Controllers/Api/StationController.php
- `9.3 Employee Management (Phase 10.1)` --references--> `EnsureUserIsAdmin`  [INFERRED]
  POS Memory/Architecture.md → backend/app/Http/Middleware/EnsureUserIsAdmin.php
- `Phase 10.1 verification — 2026-09-26` --references--> `EnsureUserIsAdmin`  [INFERRED]
  POS Memory/HandOff.md → backend/app/Http/Middleware/EnsureUserIsAdmin.php

## Import Cycles
- None detected.

## Communities (149 total, 56 thin omitted)

### Community 1 - "TestCase"
Cohesion: 0.07
Nodes (6): InventoryMovement, Price, StationItem, HealthEndpointTest, TaxSettingApiTest, TestCase

### Community 2 - "OrdersPage.tsx"
Cohesion: 0.06
Nodes (72): Props, StockQuantity(), CashReceivedDialog(), confirm(), CurrentOrderTable(), PaymentPanel(), Props, PaymentReceipt() (+64 more)

### Community 3 - "composer.json"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, dev-master, config (+38 more)

### Community 5 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.06
Nodes (11): TaxStatus, NonVat, VatRegistered, CreditPayment, ItemDelivery, ItemDeliveryItem, MonthlyEndReportItem, OrderItemVoid (+3 more)

### Community 6 - "Development Handoff"
Cohesion: 0.06
Nodes (34): Consignee and Consignment Account removal (2026-10-09), Current development status (2026-10-07), Development log — 2026-09-30 (Phase 10.16 and POS follow-up), Development log — 2026-10-01 (POS F3/F4 payment controls), Phase 10.12 current-state note, Phase 10.13 current-state note, Phase 10.14.1 current-state note, Phase 10.14 current-state note (+26 more)

### Community 7 - "SaleRemittancesPage.tsx"
Cohesion: 0.24
Nodes (11): StatusSort, StatusSortHeader(), cents(), EMPTY, money, SaleRemittancesPage(), submit(), loadSaleRemittances() (+3 more)

### Community 8 - "Rules.md"
Cohesion: 0.07
Nodes (29): 10. PHP Variable Naming, 11. React Component Naming, 12. React Function Naming, 13. React Variable Naming, 15. Page Naming, 16. Eloquent Rules, 17. Money Rules, 18 Order Processing Rule (+21 more)

### Community 9 - "apiClient.ts"
Cohesion: 0.11
Nodes (27): AccountingSummary, loadAccountingDashboard(), ApiErrorKind, apiRequest(), ApiRequestOptions, currentPricesFrom(), currentStockFrom(), downloadApiFile() (+19 more)

### Community 10 - "package.json"
Cohesion: 0.14
Nodes (12): description, main, name, private, version, electron-vite, @types/node, @types/react (+4 more)

### Community 11 - "AuthApiTest"
Cohesion: 0.09
Nodes (3): DatabaseSeeder, DevelopmentUserSeeder, AuthApiTest

### Community 13 - "Illuminate\Http\JsonResponse"
Cohesion: 0.07
Nodes (11): AuthController, {closure#4}(), {closure#5}(), UserController, LoginRequest, UpdateProfileRequest, StoreUserRequest, UserResource (+3 more)

### Community 15 - "Alert"
Cohesion: 0.15
Nodes (20): Alert(), AlertProps, toneIcons, CustomerSelector(), EMPTY, iconSizeStatus, blank(), CustomerManagementPage() (+12 more)

### Community 16 - "PRD.md"
Cohesion: 0.06
Nodes (31): 10. Consignee Requirements, 11. Consignment Requirements, 12. Orders / POS Requirements, 13. Payment Flow, 14. Hardware Requirements, 15. Initial Release Boundary, 16. Future Expansion, 1. Product Overview (+23 more)

### Community 17 - "CashierReportController.php"
Cohesion: 0.15
Nodes (4): CashierReportController, {closure#3}(), {closure#4}(), Phase 10.25 — MISC Payment and Cashier Report (2026-11-17)

### Community 18 - "Station"
Cohesion: 0.13
Nodes (4): Station, CashierReportApiTest, StationManagementApiTest, Phase 10.14 current Spoilage architecture

### Community 21 - "AuthContext.tsx"
Cohesion: 0.17
Nodes (23): AlertTone, AuthContext, AuthContextValue, AuthNotice, AuthProvider(), bootstrap(), ApiError, extractLoginErrorMessage() (+15 more)

### Community 22 - "MonthlyEndInventoryPage.tsx"
Cohesion: 0.13
Nodes (31): cents(), currentManila(), EMPTY, filterSelects(), MonthlyEndInventoryPage(), create(), exportExcel(), finalize() (+23 more)

### Community 23 - "index.tsx"
Cohesion: 0.13
Nodes (17): LoadingState(), LoadingStateProps, useAuth(), LoginPage(), PosRoute(), ProtectedRoute(), RoleRoute(), AccountingDashboardPage() (+9 more)

### Community 24 - "Customer"
Cohesion: 0.07
Nodes (9): UserRole, Accounting, Admin, EndUser, {closure#4}(), {closure#5}(), CustomerController, StoreCustomerRequest (+1 more)

### Community 26 - "ItemDeliveriesPage.tsx"
Cohesion: 0.15
Nodes (15): formatManilaDateTime(), manilaDate, manilaDateTime, manilaLongDateTime, CartLine, EMPTY, ItemDeliveriesPage(), confirm() (+7 more)

### Community 27 - "Controller"
Cohesion: 0.07
Nodes (8): AccountingDashboardController, DashboardController, HealthController, PrivilegeController, Controller, UpdatePrivilegeRequest, PrivilegeResource, Admin pagination

### Community 28 - "Illuminate\Http\Request"
Cohesion: 0.10
Nodes (7): OrderController, PosItemController, PriceController, {closure#3}(), PrivilegeAssignmentController, SaleRemittanceController, PriceResource

### Community 30 - "compilerOptions"
Cohesion: 0.11
Nodes (17): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, isolatedModules, jsx, lib, module (+9 more)

### Community 31 - "ItemController.php"
Cohesion: 0.12
Nodes (6): ItemController, StoreItemRequest, UpdateItemRequest, ItemResource, 9.6 Item Management (Phase 10.4), 14.1 API layer conventions

### Community 33 - "StationsPage.tsx"
Cohesion: 0.15
Nodes (19): StationFieldErrors, StationForm(), StationFormProps, EMPTY_LIST, fieldErrorsFrom(), FormDialog, StationsPage(), handleDelete() (+11 more)

### Community 34 - "Development Rules"
Cohesion: 0.07
Nodes (30): API-only backend, Cash drawer integration POC, Current module boundary — Consignee removal, Current POS interaction rules (2026-10-01), Developer context architecture, Development Rules, Migration ownership, O.R Transaction rules (Phase 10.19, superseded by Phase 10.23A numbering) (+22 more)

### Community 35 - "UserFactory.php"
Cohesion: 0.18
Nodes (5): UserFactory, 9.1 Authentication (Phase 8), Phase 10.23A — Accounting and Credit Architecture, Phase 10.23A Schema, Stable invariants

### Community 36 - "Architecture"
Cohesion: 0.07
Nodes (28): API-only backend cleanup (2026-10-07), Architecture, Current module boundary — Consignee removal (2026-10-09), Current POS layout and in-place cashier actions (2026-10-01), Phase 10.13 current Item Delivery architecture, Phase 10.14.1 confirmed legacy-facing sidebar, Phase 10.15 Customer and Credit Monitoring architecture, Phase 10.16.1 compact UI and Station Inventory summary (2026-10-01) (+20 more)

### Community 37 - "HandOff.md"
Cohesion: 0.08
Nodes (25): 10. Consignment Screen Observed, 11. POS Screen Observed, 12. Hardware Scope, 13. Architecture Decision, 14. Database Direction, 15. Naming Decision, 16. Current Scope, 17. Future Idea — Customer Food Menu (+17 more)

### Community 40 - "AppSidebar.tsx"
Cohesion: 0.24
Nodes (5): AppHeader(), AppSidebar(), AppShell(), iconSizeNav, getNavGroupsForRole()

### Community 41 - "Requirement.md"
Cohesion: 0.09
Nodes (21): 10. Authentication Requirements, 11. POS Requirements, 12. Transaction Requirements, 13. Error Handling, 14. Hardware Compatibility, 15. Testing Requirements, 16. Deployment Requirements, 17. Environment Configuration (+13 more)

### Community 42 - "EmployeeForm.tsx"
Cohesion: 0.11
Nodes (27): Select, SelectOption, SelectProps, EmployeeFieldErrors, EmployeeForm(), EmployeeFormProps, ROLES, EmployeesPage() (+19 more)

### Community 43 - "MonthlyEndReportApiTest"
Cohesion: 0.19
Nodes (9): MonthlyEndReportApiTest, Deferred / out of scope, Goal, Inputs, Invariants, Phase 10.22B — Monthly End Inventory, Process and outputs, UI Improvements (2026-11-09) (+1 more)

### Community 44 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 45 - "Order"
Cohesion: 0.14
Nodes (4): {closure#11}(), {closure#1}(), Order, DashboardApiTest

### Community 46 - "Phase 10.23H.5 — Reorder Point Activation and Low-Stock Threshold"
Cohesion: 0.40
Nodes (4): Boundaries, Implemented, Phase 10.23H.5 — Reorder Point Activation and Low-Stock Threshold, Verification

### Community 47 - "MonthlyEndReportController.php"
Cohesion: 0.18
Nodes (5): {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), MonthlyEndReport

### Community 48 - "compilerOptions"
Cohesion: 0.15
Nodes (12): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, module, moduleResolution, noEmit, resolveJsonModule (+4 more)

### Community 50 - "Input"
Cohesion: 0.10
Nodes (23): Modal(), useToast(), Input, InputProps, Label(), LabelProps, Props, OrderVoidActions() (+15 more)

### Community 51 - "User"
Cohesion: 0.10
Nodes (6): {closure#4}(), Privilege, User, ReportExcelExportApiTest, Phase 10.17 Privilege and Privilege Assignment (2026-10-01), Phase 10.17 status — Complete (2026-10-01)

### Community 53 - "StationItemController.php"
Cohesion: 0.10
Nodes (5): {closure#6}(), StationItemController, StoreStationItemRequest, UpdateStationItemRequest, StationItemResource

### Community 54 - "Pagination"
Cohesion: 0.13
Nodes (23): Pagination(), SearchField(), PosTransactionsDialog(), back(), close(), view(), EMPTY, PrivilegeAssignmentsPage() (+15 more)

### Community 56 - "University HomeStay POS"
Cohesion: 0.13
Nodes (15): Current continuation baseline (2026-11-16), Desktop UX and Product Management polish (2026-11-10), Development Handoff, Graphify / ICM, Login and Electron readability, Mascot application branding (2026-10-27), Monthly End Inventory UI Improvements (2026-11-09), Phase 10.23A — Accounting/Credit UI and payment-time corrections (2026-10-27) (+7 more)

### Community 58 - "EnsureUserIsAdmin"
Cohesion: 0.18
Nodes (15): EnsureUserIsAdmin, Architecture simplification — 2026-09-26, Deferred feature register carried forward, Phase 10.1 deliverables, Phase 10.1 — Employee Management, Phase 10.1 verification — 2026-09-26, Phase 10.2 deliverables, Phase 10.2 — Station Management (+7 more)

### Community 59 - "SalesReportPage.tsx"
Cohesion: 0.29
Nodes (10): SalesReportPage(), exportExcel(), view(), exportSalesReport(), loadSalesReport(), loadSalesReportDetail(), SalesReportFilters, OrderParty (+2 more)

### Community 60 - "devDependencies"
Cohesion: 0.22
Nodes (9): devDependencies, electron, electron-vite, @types/node, @types/react, @types/react-dom, typescript, vite (+1 more)

### Community 64 - "UserRole"
Cohesion: 0.29
Nodes (3): EnsureUserHasRole, {closure#1}(), {closure#1}()

### Community 65 - "MonthlyEndReportController"
Cohesion: 0.14
Nodes (3): MonthlyEndReportController, StoreMonthlyEndReportRequest, UpdateMonthlyEndCountsRequest

### Community 66 - "Phase 10.22D — Excel Report Export"
Cohesion: 0.33
Nodes (6): Goal, Inputs, Invariants, Outputs, Phase 10.22D — Excel Report Export, Verification

### Community 68 - "bootstrap/app.php"
Cohesion: 0.28
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 69 - "navigation.ts"
Cohesion: 0.22
Nodes (7): NavGroupKey, navGroupLabels, navGroupOrder, NavItem, navItems, otherPages, lucide-react

### Community 70 - "2026_09_30_000000_create_prices_table.php"
Cohesion: 0.25
Nodes (5): backfillPrices(), {closure#1}(), {closure#2}(), {closure#5}(), up()

### Community 72 - ".prices"
Cohesion: 0.20
Nodes (8): Phase 10.11B current schema, Phase 10.12 current pricing architecture, Phase 10.11B current-state note, Project Documentation, Requirements, University HomeStay POS, Phase 10.11B current rules, Phase 10.12 current pricing rules

### Community 73 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, postinstall, preview, typecheck

### Community 75 - "App.tsx"
Cohesion: 0.32
Nodes (5): App(), router, ToastProvider(), appRoutes, react-dom

### Community 76 - "Button"
Cohesion: 0.09
Nodes (38): ModalProps, ToastContext, ToastContextValue, ToastItem, ToastTone, toneIcons, SidebarProfileMenu(), saveProfile() (+30 more)

### Community 77 - "LoginSlideshow.tsx"
Cohesion: 0.18
Nodes (5): LoginSlide, LoginSlideshow(), SLIDES, Phase 10.20A — Admin Dashboard and Cashier landing (2026-10-11), Phase 10.23UI — Sidebar Profile and Navigation (2026-10-22)

### Community 78 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.06
Nodes (9): CheckoutOrderRequest, StoreItemDeliveryRequest, StorePriceRequest, StoreSaleRemittanceRequest, StoreSpoilageRequest, SyncUserPrivilegesRequest, UpdateTaxSettingRequest, UpdateUserRequest (+1 more)

### Community 79 - "cashierReportService.ts"
Cohesion: 0.31
Nodes (7): CashierReportFilters, loadCashierReport(), parameters(), CashierReportData, CashierReportGroup, CashierReportItem, CashierReportPeriod

### Community 80 - "9.2 Role-Aware Application Navigation (Phase 9)"
Cohesion: 0.22
Nodes (9): 9.10 Orders / POS Foundation (Phase 10.8), 9.11 Payment and Order Finalization (Phase 10.9), 9.12 Transaction History (Phase 10.10), 9.2 Role-Aware Application Navigation (Phase 9), 9.3 Employee Management (Phase 10.1), 9.4 Station Management (Phase 10.2), 9.7 Consignee Management (Phase 10.5), 9.8 Consignment Account Management (Phase 10.6) (+1 more)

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

### Community 87 - "StationController.php"
Cohesion: 0.14
Nodes (4): StationController, StoreStationRequest, UpdateStationRequest, StationResource

### Community 89 - "Illuminate\Http\Resources\Json\JsonResource"
Cohesion: 0.10
Nodes (4): OrderHistoryResource, PosItemResource, PosStationInventoryResource, SaleRemittanceResource

### Community 90 - "Phase 10.21 — Non-VAT / Tax Foundation"
Cohesion: 0.29
Nodes (7): Deferred / out of scope, Goal, Inputs, Invariants and process, Outputs, Phase 10.21 — Non-VAT / Tax Foundation, Verification

### Community 91 - "Phase 10.22A — Sales Report"
Cohesion: 0.29
Nodes (7): Deferred / out of scope, Goal, Inputs, Invariants and process, Outputs, Phase 10.22A — Sales Report, Verification

### Community 96 - "dependencies"
Cohesion: 0.40
Nodes (5): dependencies, lucide-react, react, react-dom, react-router-dom

### Community 101 - "OrderItem"
Cohesion: 0.23
Nodes (7): OrderItem, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), OrderVoidService

### Community 112 - "Architecture.md"
Cohesion: 0.09
Nodes (20): 10. Future Architecture, 11. Architecture Principle, 1. Project Overview, 2. Technology Architecture, 3.1 Electron, 3.2 React + TypeScript, 3.3 Laravel, 3.4 MySQL (+12 more)

### Community 115 - "Phase 10.23A — Accounting Role, Customer Normalization, Credit Payments, and O.R Number"
Cohesion: 0.17
Nodes (11): Credit payments, Customer schema and Credit Limit, Deferred, Goal, Invariants, O.R and Order formats, Phase 10.23A — Accounting Role, Customer Normalization, Credit Payments, and O.R Number, Phase summary (+3 more)

### Community 116 - "SpoilagesPage.tsx"
Cohesion: 0.17
Nodes (19): CartLine, EMPTY, NO_OPTIONS, SpoilagesPage(), confirm(), openForm(), submitForm(), view() (+11 more)

### Community 117 - "Phase 10.22C — Inventory Reconciliation"
Cohesion: 0.33
Nodes (6): Critical invariants, Goal, Inputs, Out of scope, Phase 10.22C — Inventory Reconciliation, Verification

### Community 118 - "itemService.ts"
Cohesion: 0.15
Nodes (20): ItemFieldErrors, ItemForm(), Props, EMPTY_LIST, fieldErrorsFrom(), FormDialog, ItemsPage(), changeStatus() (+12 more)

### Community 119 - "printing.ts"
Cohesion: 0.09
Nodes (32): AppInfo, registerAppIpc(), CashDrawerResult, openCashDrawer(), registerCashDrawerIpc(), APP_GET_INFO, AppIpcChannel, CASH_DRAWER_OPEN (+24 more)

### Community 120 - "10.23H-security-data-integrity/CONTEXT.md"
Cohesion: 0.17
Nodes (9): Phase 10.23H — Security, Data Integrity, and Code Health, Preserved boundaries, Read next, Scope completed, Verification, Authentication and User Integrity Context, Checkout Context, Read (+1 more)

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

### Community 131 - "Modal"
Cohesion: 0.10
Nodes (38): CustomerSort, CustomerSortHeader(), AdminPageSize, Props, OrderDetailView(), OrTransactionTable(), EMPTY, formatManilaLongDateTime() (+30 more)

### Community 132 - "POS Memory Context.md"
Cohesion: 0.17
Nodes (8): Database Schema — legacy field notes, Phase 10.22C reconciliation additions, Phase 10.24 Schema, Obsidian + Graphify + ICM, POS Memory Context Router, Accounting Context, Credit Payments Context, Customer Context

### Community 133 - "printing.md"
Cohesion: 0.50
Nodes (3): Printing and Hardware Context, Read, Stable invariants

### Community 135 - "CreditMonitoringController.php"
Cohesion: 0.09
Nodes (5): CreditMonitoringController, {closure#1}(), CreditPaymentController, StoreCreditPaymentRequest, CreditMonitoringResource

### Community 137 - "CreditMonitoringPage.tsx"
Cohesion: 0.28
Nodes (11): currentManilaDateTimeLocal(), CreditMonitoringPage(), openPayment(), submitPayment(), EMPTY, money, loadCreditMonitoring(), loadCreditOrder() (+3 more)

### Community 138 - "Inventory Context"
Cohesion: 0.67
Nodes (3): Inventory Context, Read, Stable invariants

### Community 141 - "18. Current Phase"
Cohesion: 0.22
Nodes (9): 18. Current Phase, Phase 10.10 — Transaction History, Phase 10.6 — Consignment Account Management, Phase 10.7 — Station Inventory Foundation, Phase 10.8 — Orders / POS Foundation, Phase 10.9 — Payment & Order Finalization, Phase 9 — Dashboard & Role-Aware Navigation Foundation, Phase 9 deliverables (+1 more)

### Community 142 - "Reporting Context"
Cohesion: 0.67
Nodes (3): Read, Reporting Context, Stable invariants

### Community 146 - "Phase 10.24 — POS Transaction Controls and Legacy Workflow Refinement"
Cohesion: 0.40
Nodes (5): Delivered, Explicitly deferred, Phase 10.24 — POS Transaction Controls and Legacy Workflow Refinement, Schema ownership, Verification

### Community 147 - "Illuminate\Support\Facades\DB"
Cohesion: 0.13
Nodes (6): {closure#1}(), PosCheckoutController, OrderResource, OfficialReceiptNumberService, {closure#1}(), Phase 10.24 — POS Transaction Controls and Legacy Workflow Refinement (2026-11-16)

### Community 148 - "PricesPage.tsx"
Cohesion: 0.43
Nodes (5): activatePrice(), PaginatedPrices, PriceItemOption, PriceList, PriceRecord

### Community 158 - "Phase 10.25 — MISC Payment and Cashier Report"
Cohesion: 0.29
Nodes (7): Deferred, Delivered, Formula and boundaries, Phase 10.25 — MISC Payment and Cashier Report, Remaining acceptance work, Schema ownership, Verification

## Knowledge Gaps
- **10 isolated node(s):** `NonVat`, `VatRegistered`, `Admin`, `EndUser`, `Accounting` (+5 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 1007 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **56 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `18. Current Phase` connect `18. Current Phase` to `EnsureUserIsAdmin`, `HandOff.md`, `Pagination`, `Phase 8 — Simple Authentication / Login Foundation`?**
  _High betweenness centrality (0.179) - this node is a cross-community bridge._
- **What connects `NonVat`, `VatRegistered`, `Admin` to the rest of the system?**
  _10 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `SpoilageController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.08666666666666667 - nodes in this community are weakly interconnected._
- **Why does `Phase 10.25 — MISC Payment and Cashier Report (2026-11-17)` connect `CashierReportController.php` to `Input`, `Architecture`?**
  _High betweenness centrality (0.170) - this node is a cross-community bridge._
- **Should `TestCase` be split into smaller, more focused modules?**
  _Cohesion score 0.0671602326811211 - nodes in this community are weakly interconnected._
- **Why does `CashierReportView()` connect `Input` to `OrdersPage.tsx`, `cashierReportService.ts`, `Alert`, `CashierReportController.php`, `MonthlyEndInventoryPage.tsx`, `index.tsx`?**
  _High betweenness centrality (0.166) - this node is a cross-community bridge._
- **Should `OrdersPage.tsx` be split into smaller, more focused modules?**
  _Cohesion score 0.06199954243880119 - nodes in this community are weakly interconnected._