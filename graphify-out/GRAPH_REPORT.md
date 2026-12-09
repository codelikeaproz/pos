# Graph Report - POS  (2026-12-09)

## Corpus Check
- 356 files · ~203,151 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 18, .ico 3, .example 2)

## Summary
- 2333 nodes · 6681 edges · 140 communities (57 shown, 83 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 115 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `be4e6be1`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- apiRequest
- ProductApprovalApiTest
- Illuminate\Database\Eloquent\Relations\BelongsTo
- getUserFacingApiMessage
- ItemController.php
- PosCheckoutApiTest
- ProductionApiTest
- composer.json
- preload.ts
- Order
- StationItemController.php
- Item
- printing.ts
- UserFactory
- TestCase
- AppHeader.tsx
- bootstrap/app.php
- Illuminate\Http\Request
- ItemController
- StationsPage.tsx
- UserRole
- financial-concurrency.php
- Customer
- navigation.ts
- CreditMonitoringController.php
- SalesReportController.php
- CashierReportController.php
- CashierReportApiTest
- UserManagementApiTest
- ItemManagementApiTest
- ProductionController.php
- dailyReadingDocument.ts
- OrderItem
- Illuminate\Http\Request
- printing-ipc.test.mjs
- AuthContext.tsx
- PriceController.php
- Illuminate\Support\Facades\Schema
- SpoilageController.php
- Illuminate\Database\Migrations\Migration
- package.json
- compilerOptions
- User
- AuthApiTest
- EmployeeForm.tsx
- AccountingStationScopeApiTest
- index.tsx
- CustomerController.php
- Illuminate\Validation\Rule
- creditMonitoringDocument.ts
- Illuminate\Database\Schema\Blueprint
- SpoilageApiTest
- StationAccessService
- compilerOptions
- StoreProductionRequest
- AuthApiTest.php
- PosItemApiTest
- PosTransactionControlsApiTest
- DailyReadingApiTest
- ElectronAPI
- OrdersPage
- CustomerCreditMonitoringApiTest
- AccountingCreditApiTest
- ManagerUserManagementApiTest
- PricesPage.tsx
- Props
- AppServiceProvider.php
- OrderHistoryApiTest
- cashierReportService.ts
- getUserFacingApiMessage
- UserController.php
- SchemaReconciliationTest
- NormalizeItems.php
- ManagerProductionCostingApiTest
- ReportExportService
- Props
- PriceManagementApiTest
- 0001_01_01_000001_create_cache_table.php
- ElectronAPI
- 2026_09_27_060000_create_order_items_table.php
- dependencies
- SalesReportPage.tsx
- StoreCustomerRequest
- AuthContextValue
- ManagerAuthorityVerificationApiTest
- LoginSlideshow.tsx
- .update
- 2026_09_27_020000_create_items_table.php
- StoreStationItemRequest
- 2026_09_27_045000_create_customers_table.php
- TableProps
- 2026_09_30_000000_create_prices_table.php
- 2026_09_30_010000_create_inventory_movements_table.php
- Illuminate\Foundation\Http\FormRequest
- StoreProductionRequest
- ReportExcelExportApiTest
- Props
- Props
- assets.d.ts
- Props
- 2026_09_30_020000_create_item_deliveries_table.php
- Panel.tsx
- Props
- ToastContextValue
- 2026_09_30_030000_create_item_delivery_items_table.php
- 2026_09_30_040000_create_spoilages_table.php
- cashierReportDocument
- 2026_09_30_050000_create_spoilage_items_table.php
- 2026_10_01_000000_create_privileges_table.php
- 2026_10_01_010000_create_user_privilege_table.php
- 2026_10_26_000000_create_official_receipt_sequences_table.php
- 2026_10_26_010000_create_credit_payments_table.php
- 2026_11_24_010000_create_operational_notifications_table.php
- 2026_12_03_000000_create_station_item_shortcuts_table.php
- ReportExcelExportApiTest.php
- ModalProps
- App.tsx
- StationTableProps
- SidebarProfileMenuProps
- ManagerStationScopeApiTest
- StationItemApiTest
- StationController.php
- scripts
- tsconfig.json
- SpoilagesPage.tsx
- OrdersPage.tsx
- TaxSettingController.php
- EmployeeTableProps
- apiConnectionPolicy
- Props

## God Nodes (most connected - your core abstractions)
1. `User` - 93 edges
2. `getUserFacingApiMessage()` - 93 edges
3. `Order` - 86 edges
4. `Item` - 84 edges
5. `Station` - 77 edges
6. `Button` - 75 edges
7. `TestCase` - 68 edges
8. `apiRequest()` - 66 edges
9. `Alert()` - 63 edges
10. `StationAccessService` - 61 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ItemController.php → backend/app/Models/Item.php
- `{closure#9}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ItemController.php → backend/app/Models/Item.php
- `{closure#5}()` --references--> `OperationalNotification`  [EXTRACTED]
  backend/app/Http/Controllers/Api/OperationalNotificationController.php → backend/app/Models/OperationalNotification.php
- `{closure#8}()` --references--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/PriceController.php → backend/app/Models/Item.php
- `{closure#22}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ProductionController.php → backend/app/Models/Item.php

## Import Cycles
- None detected.

## Communities (140 total, 83 thin omitted)

### Community 0 - "apiRequest"
Cohesion: 0.07
Nodes (39): useToast(), AccountingDashboardPage(), EmployeesPage(), handleSave(), handleStatusChange(), EMPTY_LIST, EMPTY_OPTIONS, fieldErrorsFrom() (+31 more)

### Community 2 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.04
Nodes (13): TaxStatus, NonVat, VatRegistered, CreditPayment, InventoryMovement, OperationalNotification, OrderItemVoid, Price (+5 more)

### Community 3 - "getUserFacingApiMessage"
Cohesion: 0.06
Nodes (63): ItemFieldErrors, view(), run(), currentManilaDateTimeLocal(), canRecordPayment(), CreditMonitoringPage(), openPayment(), printCreditMonitoring() (+55 more)

### Community 4 - "ItemController.php"
Cohesion: 0.11
Nodes (4): {closure#3}(), {closure#9}(), StoreItemRequest, UpdateItemRequest

### Community 7 - "composer.json"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, dev-master, config (+38 more)

### Community 8 - "preload.ts"
Cohesion: 0.15
Nodes (16): AppInfo, registerAppIpc(), CashDrawerResult, openCashDrawer(), registerCashDrawerIpc(), APP_GET_INFO, AppIpcChannel, CASH_DRAWER_OPEN (+8 more)

### Community 9 - "Order"
Cohesion: 0.08
Nodes (9): OrderVoidController, {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), VoidOrderItemRequest, VoidOrderItemsRequest, VoidOrderRequest (+1 more)

### Community 10 - "StationItemController.php"
Cohesion: 0.18
Nodes (3): {closure#6}(), StationItemController, StationItemResource

### Community 11 - "Item"
Cohesion: 0.18
Nodes (4): {closure#10}(), {closure#10}(), {closure#9}(), Item

### Community 12 - "printing.ts"
Cohesion: 0.15
Nodes (22): center(), decimal(), escapeHtml(), formatPrintReceipt(), line(), money(), obsoletePrint, parseReceipt() (+14 more)

### Community 14 - "TestCase"
Cohesion: 0.07
Nodes (5): HealthEndpointTest, ManagementStatusSortApiTest, StationManagementApiTest, TaxSettingApiTest, TestCase

### Community 15 - "AppHeader.tsx"
Cohesion: 0.16
Nodes (15): AppHeader(), openProduction(), EMPTY_NOTIFICATIONS, productionStatusLabel(), SidebarProfileMenu(), saveProfile(), EMPTY, NotificationsPage() (+7 more)

### Community 16 - "bootstrap/app.php"
Cohesion: 0.18
Nodes (5): EnsureUserHasRole, EnsureUserIsAdmin, {closure#1}(), {closure#2}(), {closure#3}()

### Community 17 - "Illuminate\Http\Request"
Cohesion: 0.09
Nodes (9): AuthController, OperationalNotificationController, OrderController, PosItemController, {closure#10}(), {closure#9}(), UserController, OrderDetailResource (+1 more)

### Community 18 - "ItemController"
Cohesion: 0.27
Nodes (4): {closure#11}(), {closure#12}(), ItemController, ItemResource

### Community 19 - "StationsPage.tsx"
Cohesion: 0.14
Nodes (20): StationFieldErrors, StationForm(), StationFormProps, StationTable(), EMPTY_LIST, fieldErrorsFrom(), FormDialog, StationsPage() (+12 more)

### Community 20 - "UserRole"
Cohesion: 0.18
Nodes (8): UserRole, Accounting, Admin, Costing, EndUser, Manager, Production, RoleStationArchitectureApiTest

### Community 21 - "financial-concurrency.php"
Cohesion: 0.11
Nodes (11): {closure#1}(), {closure#5}(), {closure#6}(), {closure#8}(), fixture(), job(), race(), verify() (+3 more)

### Community 22 - "Customer"
Cohesion: 0.12
Nodes (3): Customer, OrTransactionApiTest, SaleRemittanceApiTest

### Community 23 - "navigation.ts"
Cohesion: 0.19
Nodes (11): RoleRoute(), canAccessWorkspaceRoute(), getNavGroupsForRole(), NavGroupKey, navGroupLabels, navGroupOrder, NavItem, navItems (+3 more)

### Community 26 - "CashierReportController.php"
Cohesion: 0.17
Nodes (4): CashierReportController, {closure#6}(), {closure#7}(), {closure#8}()

### Community 30 - "ProductionController.php"
Cohesion: 0.09
Nodes (10): {closure#1}(), {closure#15}(), {closure#16}(), {closure#18}(), {closure#19}(), {closure#20}(), {closure#22}(), ProductionController (+2 more)

### Community 31 - "dailyReadingDocument.ts"
Cohesion: 0.17
Nodes (17): asRecord(), categories, cents(), dailyReadingDocument(), rowHtml(), displayAmount(), escapeHtml(), isDate() (+9 more)

### Community 32 - "OrderItem"
Cohesion: 0.17
Nodes (7): OrderItem, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), OrderVoidService

### Community 33 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (6): OrderHistoryResource, PosItemResource, PosStationInventoryResource, ProductionResource, SaleRemittanceResource, SpoilageResource

### Community 35 - "AuthContext.tsx"
Cohesion: 0.22
Nodes (16): AuthProvider(), bootstrap(), extractLoginErrorMessage(), fetchCurrentUser(), isCurrentUser(), login(), logout(), updateProfile() (+8 more)

### Community 36 - "PriceController.php"
Cohesion: 0.13
Nodes (3): {closure#8}(), PriceController, PriceResource

### Community 38 - "SpoilageController.php"
Cohesion: 0.08
Nodes (5): {closure#1}(), PosCheckoutController, {closure#9}(), OrderResource, OfficialReceiptNumberService

### Community 40 - "package.json"
Cohesion: 0.12
Nodes (21): description, devDependencies, electron@^44.4.5, electron-vite@^3.1.0, @types/node@^22.15.0, @types/react@^19.1.0, @types/react-dom@^19.1.0, typescript@~5.8.3 (+13 more)

### Community 41 - "compilerOptions"
Cohesion: 0.11
Nodes (17): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, isolatedModules, jsx, lib, module (+9 more)

### Community 42 - "User"
Cohesion: 0.07
Nodes (8): {closure#1}(), {closure#2}(), {closure#1}(), Station, User, DashboardApiTest, {closure#1}(), {closure#2}()

### Community 44 - "EmployeeForm.tsx"
Cohesion: 0.20
Nodes (12): EmployeeFieldErrors, EmployeeForm(), EmployeeFormProps, PaginatedUsersResponse, UserResponse, roleLabel(), UserRole, UserSex (+4 more)

### Community 46 - "index.tsx"
Cohesion: 0.06
Nodes (39): AlertProps, AlertTone, toneIcons, LoadingStateProps, ToastContext, ToastItem, ToastTone, toneIcons (+31 more)

### Community 47 - "CustomerController.php"
Cohesion: 0.16
Nodes (5): {closure#4}(), {closure#5}(), {closure#6}(), CustomerController, CustomerResource

### Community 50 - "creditMonitoringDocument.ts"
Cohesion: 0.18
Nodes (14): businessDate, creditMonitoringDocument(), escape(), formatPeriod(), isDateFilter(), isDecimal(), isPrintRow(), manilaDateTime (+6 more)

### Community 51 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 53 - "StationAccessService"
Cohesion: 0.05
Nodes (13): AccountingDashboardController, CreditMonitoringController, {closure#1}(), CreditPaymentController, {closure#7}(), DailyReadingController, DashboardController, HealthController (+5 more)

### Community 54 - "compilerOptions"
Cohesion: 0.15
Nodes (12): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, module, moduleResolution, noEmit, resolveJsonModule (+4 more)

### Community 55 - "StoreProductionRequest"
Cohesion: 0.11
Nodes (4): CheckoutOrderRequest, StoreSaleRemittanceRequest, StoreSpoilageRequest, BatchLimitValidationTest

### Community 61 - "ElectronAPI"
Cohesion: 0.15
Nodes (5): AppInfo, ElectronAPI, ImportMeta, ImportMetaEnv, Window

### Community 62 - "OrdersPage"
Cohesion: 0.06
Nodes (66): Props, StockQuantity(), CurrentOrderTable(), PaymentReceipt(), PosItemSearch(), add(), addFromSearch(), changeResultPage() (+58 more)

### Community 66 - "PricesPage.tsx"
Cohesion: 0.09
Nodes (36): Badge(), BadgeProps, BadgeTone, StatusSort, StatusSortHeader(), Table(), TableColumn, EmployeeTable() (+28 more)

### Community 70 - "cashierReportService.ts"
Cohesion: 0.31
Nodes (7): CashierReportFilters, loadCashierReport(), parameters(), CashierReportData, CashierReportGroup, CashierReportItem, CashierReportPeriod

### Community 71 - "getUserFacingApiMessage"
Cohesion: 0.17
Nodes (18): EMPTY, blank(), CustomerManagementPage(), open(), save(), toggle(), EMPTY, money (+10 more)

### Community 72 - "UserController.php"
Cohesion: 0.14
Nodes (3): {closure#1}(), {closure#8}(), UpdateUserRequest

### Community 74 - "NormalizeItems.php"
Cohesion: 0.25
Nodes (3): {closure#2}(), {closure#3}(), NormalizeItems

### Community 82 - "dependencies"
Cohesion: 0.29
Nodes (7): dependencies, lucide-react@^1.48.0, react@^19.1.0, react-dom@^19.1.0, react-router-dom@^7.18.4, lucide-react, react-dom

### Community 83 - "SalesReportPage.tsx"
Cohesion: 0.08
Nodes (60): LoadingState(), CustomerSort, CustomerSortHeader(), AdminPageSize, Pagination(), SearchField(), OrderDetailView(), OrTransactionTable() (+52 more)

### Community 95 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.11
Nodes (5): LoginRequest, ConfirmProductionRequest, StoreCreditPaymentRequest, StorePriceRequest, UpdateStationItemRequest

### Community 101 - "assets.d.ts"
Cohesion: 0.40
Nodes (4): *.css, *.jpg, *.png, *.webp

### Community 110 - "cashierReportDocument"
Cohesion: 0.27
Nodes (9): cashierReportDocument(), escape(), isDate(), isDecimal(), isText(), record(), manilaDate, manilaTime (+1 more)

### Community 120 - "App.tsx"
Cohesion: 0.38
Nodes (4): App(), router, ToastProvider(), appRoutes

### Community 130 - "StationController.php"
Cohesion: 0.19
Nodes (3): StationController, StoreStationRequest, StationResource

### Community 131 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, postinstall, preview, typecheck

### Community 139 - "SpoilagesPage.tsx"
Cohesion: 0.16
Nodes (20): formatManilaDate(), CartLine, EMPTY, NO_OPTIONS, SpoilagesPage(), confirm(), openForm(), submitForm() (+12 more)

### Community 140 - "OrdersPage.tsx"
Cohesion: 0.10
Nodes (35): Alert(), activeDialog(), isAvailable(), Modal(), Button, ButtonProps, ButtonVariant, Input (+27 more)

### Community 141 - "TaxSettingController.php"
Cohesion: 0.25
Nodes (3): {closure#1}(), TaxSettingController, UpdateTaxSettingRequest

## Knowledge Gaps
- **8 isolated node(s):** `NonVat`, `VatRegistered`, `Admin`, `Manager`, `EndUser` (+3 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 758 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **83 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `TestCase` connect `TestCase` to `ProductApprovalApiTest`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `PosCheckoutApiTest`, `ProductionApiTest`, `Order`, `UserRole`, `Customer`, `CashierReportApiTest`, `UserManagementApiTest`, `ItemManagementApiTest`, `OrderItem`, `User`, `AuthApiTest`, `AccountingStationScopeApiTest`, `SpoilageApiTest`, `StoreProductionRequest`, `PosItemApiTest`, `PosTransactionControlsApiTest`, `DailyReadingApiTest`, `CustomerCreditMonitoringApiTest`, `AccountingCreditApiTest`, `ManagerUserManagementApiTest`, `OrderHistoryApiTest`, `SchemaReconciliationTest`, `ManagerProductionCostingApiTest`, `PriceManagementApiTest`, `ManagerAuthorityVerificationApiTest`, `ReportExcelExportApiTest`, `ReportExcelExportApiTest.php`, `ManagerStationScopeApiTest`, `StationItemApiTest`?**
  _High betweenness centrality (0.051) - this node is a cross-community bridge._
- **What connects `NonVat`, `VatRegistered`, `Admin` to the rest of the system?**
  _8 weakly-connected nodes found - possible missing edges._
- **Should `apiRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.07402031930333818 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Illuminate\Database\Eloquent\Relations\BelongsTo`, `ProductionApiTest`, `Order`, `UserFactory`, `TestCase`, `Illuminate\Http\Request`, `ItemController`, `financial-concurrency.php`, `Customer`, `CashierReportController.php`, `CashierReportApiTest`, `ProductionController.php`, `OrderItem`, `SpoilageController.php`, `AccountingStationScopeApiTest`, `StationAccessService`, `AuthApiTest.php`, `DailyReadingApiTest`, `CustomerCreditMonitoringApiTest`, `OrderHistoryApiTest`, `UserController.php`, `ReportExcelExportApiTest`, `ReportExcelExportApiTest.php`, `ManagerStationScopeApiTest`, `StationItemApiTest`?**
  _High betweenness centrality (0.048) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Relations\BelongsTo` be split into smaller, more focused modules?**
  _Cohesion score 0.04155374887082204 - nodes in this community are weakly interconnected._
- **Why does `Item` connect `Item` to `ProductApprovalApiTest`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `ItemController.php`, `PosCheckoutApiTest`, `ProductionApiTest`, `Order`, `StationItemController.php`, `TestCase`, `Illuminate\Http\Request`, `ItemController`, `financial-concurrency.php`, `Customer`, `ProductionController.php`, `OrderItem`, `PriceController.php`, `SpoilageController.php`, `User`, `Illuminate\Validation\Rule`, `SpoilageApiTest`, `PosItemApiTest`, `PosTransactionControlsApiTest`, `OrderHistoryApiTest`, `SchemaReconciliationTest`, `NormalizeItems.php`, `PriceManagementApiTest`, `ReportExcelExportApiTest.php`, `ManagerStationScopeApiTest`, `StationItemApiTest`?**
  _High betweenness centrality (0.043) - this node is a cross-community bridge._
- **Should `getUserFacingApiMessage` be split into smaller, more focused modules?**
  _Cohesion score 0.06306306306306306 - nodes in this community are weakly interconnected._