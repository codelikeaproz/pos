# Graph Report - POS  (2026-12-24)

## Corpus Check
- 424 files · ~288,222 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 18, .ico 3, .example 2)

## Summary
- 3167 nodes · 9209 edges · 167 communities (71 shown, 96 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 205 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `60d8afcb`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- NormalizeItems.php
- UserManagementApiTest
- Illuminate\Database\Eloquent\Relations\BelongsTo
- ProductionsPage.tsx
- PosCheckoutApiTest
- ProductionApiTest
- composer.json
- preload.ts
- RefundResource.php
- RefundWorkspace.tsx
- Illuminate\Http\Request
- printing.ts
- StationsPage.tsx
- TestCase
- SaleRemittanceController.php
- Station
- CreditMonitoringController.php
- getAuthToken
- UserController.php
- Order
- AuditAction
- RefundFoundationTest
- Illuminate\Database\Eloquent\Builder
- AuditLogController.php
- CashierReportApiTest
- StationItemController.php
- ItemManagementApiTest
- .stationId
- dailyReadingDocument.ts
- OrderItem
- Illuminate\Http\Resources\Json\JsonResource
- printing-ipc.test.mjs
- AuthApiTest
- Controller
- Illuminate\Database\Migrations\Migration
- PosTransactionControlsApiTest
- Illuminate\Support\Facades\Schema
- package.json
- compilerOptions
- RefundResource.php
- DailyReadingApiTest
- SalesReportApiTest
- AuditLogsPage.tsx
- Order
- SpoilageController
- Item
- OrdersPage.tsx
- creditMonitoringDocument.ts
- Illuminate\Database\Schema\Blueprint
- StationAccessService
- CustomerManagementPage
- compilerOptions
- Customer
- AuditLog
- Props
- Illuminate\Foundation\Http\FormRequest
- getUserFacingApiMessage
- ElectronAPI
- PriceManagementApiTest
- CustomerCreditMonitoringApiTest
- Illuminate\Validation\Rule
- ManagerUserManagementApiTest
- LoadingState
- Props
- AppServiceProvider.php
- UserFactory.php
- PosItemApiTest
- CashierReportController.php
- AppSidebar.tsx
- SchemaReconciliationTest
- index.tsx
- ItemController.php
- AccountingStationScopeApiTest
- StoreProductionRequest
- 0001_01_01_000001_create_cache_table.php
- ElectronAPI
- 2026_09_27_060000_create_order_items_table.php
- CustomerController.php
- RefundPostingService
- ManagerProductionCostingApiTest
- AuditEntity
- RefundController.php
- LoginSlideshow.tsx
- navigation.ts
- 2026_09_27_020000_create_items_table.php
- CreditMonitoringPage.tsx
- 2026_09_27_045000_create_customers_table.php
- TableProps
- AuditModule
- Order.php
- 2026_12_12_000000_create_refund_table.php
- OrderHistoryApiTest
- refundDocument.ts
- AuditLogController
- assets.d.ts
- Props
- 2026_09_30_020000_create_item_deliveries_table.php
- ReportExportService
- AccountingCreditApiTest
- PosCheckoutController
- Props
- 2026_09_30_030000_create_item_delivery_items_table.php
- 2026_09_30_040000_create_spoilages_table.php
- cashierReportDocument
- 2026_09_30_050000_create_spoilage_items_table.php
- ProductApprovalApiTest
- 2026_10_01_010000_create_user_privilege_table.php
- 2026_09_30_000000_create_prices_table.php
- 2026_10_26_010000_create_credit_payments_table.php
- 2026_11_24_010000_create_operational_notifications_table.php
- 2026_12_03_000000_create_station_item_shortcuts_table.php
- StationItemApiTest
- StoreItemRequest
- sync-sidebar-icons.cjs
- AuthContextValue
- StoreStationItemRequest
- 2026_09_27_040000_create_station_items_table.php
- SidebarProfileMenuProps
- ManagerStationScopeApiTest
- RefundPostingService.php
- apiClient.ts
- AuditLogFoundationTest
- PriceController.php
- scripts
- tsconfig.json
- Props
- AuditLogReadTest.php
- EmployeeTableProps
- RefundEligibilityService
- cashierReportService.ts
- 2026_12_13_000000_create_audit_logs_table.php
- StoreSaleRemittanceRequest
- ModalProps
- Props
- AuditLogPresentation
- StationTableProps
- UpdateStationRequest
- ReportExcelExportApiTest
- SaleRemittanceApiTest
- dependencies
- DevelopmentUserSeeder.php
- ManagerAuthorityVerificationApiTest
- StoreCreditPaymentRequest
- ToastContextValue
- StoreProductionRequest
- UpdateItemRequest
- StationFormProps
- Props
- 2026_09_27_050000_create_orders_table.php
- 2026_10_26_000000_create_official_receipt_sequences_table.php

## God Nodes (most connected - your core abstractions)
1. `Order` - 147 edges
2. `User` - 121 edges
3. `getUserFacingApiMessage()` - 105 edges
4. `Item` - 99 edges
5. `Button` - 90 edges
6. `Station` - 89 edges
7. `StationAccessService` - 82 edges
8. `AuditAction` - 79 edges
9. `TestCase` - 78 edges
10. `Alert()` - 78 edges

## Surprising Connections (you probably didn't know these)
- `{closure#4}()` --references--> `InventoryMovement`  [EXTRACTED]
  backend/app/Http/Controllers/Api/StationItemController.php → backend/app/Models/InventoryMovement.php
- `{closure#5}()` --references--> `OperationalNotification`  [EXTRACTED]
  backend/app/Http/Controllers/Api/OperationalNotificationController.php → backend/app/Models/OperationalNotification.php
- `{closure#8}()` --references--> `OrderItemVoid`  [EXTRACTED]
  backend/app/Services/OrderVoidService.php → backend/app/Models/OrderItemVoid.php
- `{closure#11}()` --references--> `Order`  [EXTRACTED]
  backend/app/Http/Controllers/Api/SaleRemittanceController.php → backend/app/Models/Order.php
- `{closure#12}()` --references--> `Order`  [EXTRACTED]
  backend/app/Http/Controllers/Api/SaleRemittanceController.php → backend/app/Models/Order.php

## Import Cycles
- None detected.

## Communities (167 total, 96 thin omitted)

### Community 0 - "NormalizeItems.php"
Cohesion: 0.29
Nodes (3): {closure#2}(), {closure#3}(), NormalizeItems

### Community 2 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.05
Nodes (12): TaxStatus, NonVat, VatRegistered, CreditPayment, OperationalNotification, OrderItemVoid, ProductionItem, RefundItem (+4 more)

### Community 3 - "ProductionsPage.tsx"
Cohesion: 0.05
Nodes (64): ItemFieldErrors, Props, posShortcutMaxLength, posShortcutPattern, shortcutCommand, EMPTY_LIST, fieldErrorsFrom(), FormDialog (+56 more)

### Community 6 - "ProductionApiTest"
Cohesion: 0.12
Nodes (4): {closure#10}(), {closure#9}(), ProductionApiTest, SpoilageApiTest

### Community 7 - "composer.json"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, dev-master, config (+38 more)

### Community 8 - "preload.ts"
Cohesion: 0.15
Nodes (19): AppInfo, registerAppIpc(), CashDrawerResult, openCashDrawer(), registerCashDrawerIpc(), APP_GET_INFO, APP_OPEN_MENU, CASH_DRAWER_OPEN (+11 more)

### Community 10 - "RefundWorkspace.tsx"
Cohesion: 0.08
Nodes (48): TransactionMetadata(), PendingRefundButton(), RefundDraftDialog(), confirmHandover(), submit(), RefundPayoutBadge(), cents(), fundingLabel() (+40 more)

### Community 11 - "Illuminate\Http\Request"
Cohesion: 0.08
Nodes (10): DailyReadingController, OperationalNotificationController, OrderController, OrderVoidController, PosItemController, VoidOrderItemRequest, VoidOrderItemsRequest, VoidOrderRequest (+2 more)

### Community 12 - "printing.ts"
Cohesion: 0.15
Nodes (22): center(), decimal(), escapeHtml(), formatPrintReceipt(), line(), money(), obsoletePrint, parseReceipt() (+14 more)

### Community 13 - "StationsPage.tsx"
Cohesion: 0.16
Nodes (18): StationFieldErrors, StationForm(), EMPTY_LIST, fieldErrorsFrom(), FormDialog, StationsPage(), handleDelete(), handleSave() (+10 more)

### Community 14 - "TestCase"
Cohesion: 0.05
Nodes (17): UserRole, Accounting, Admin, Costing, EndUser, Manager, Production, TaxSetting (+9 more)

### Community 15 - "SaleRemittanceController.php"
Cohesion: 0.12
Nodes (7): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}()

### Community 16 - "Station"
Cohesion: 0.07
Nodes (3): {closure#11}(), {closure#5}(), Station

### Community 17 - "CreditMonitoringController.php"
Cohesion: 0.11
Nodes (3): {closure#11}(), {closure#13}(), CreditMonitoringResource

### Community 18 - "getAuthToken"
Cohesion: 0.24
Nodes (16): AppHeader(), updateReadState(), productionStatusLabel(), NotificationsPage(), updateReadState(), productionStatusLabel(), invalidNotifications(), isCount() (+8 more)

### Community 19 - "UserController.php"
Cohesion: 0.13
Nodes (12): {closure#2}(), {closure#4}(), {closure#6}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#3}(), {closure#4}() (+4 more)

### Community 21 - "Order"
Cohesion: 0.06
Nodes (14): {closure#1}(), {closure#12}(), {closure#16}(), {closure#22}(), {closure#24}(), {closure#29}(), {closure#32}(), {closure#35}() (+6 more)

### Community 23 - "AuditAction"
Cohesion: 0.06
Nodes (38): AuditAction, Activated, Approved, Completed, Confirmed, ConfirmedWithVariance, Created, CreditLimitUpdated (+30 more)

### Community 25 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.05
Nodes (11): AccountingDashboardController, {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#3}(), SalesReportController, {closure#1}() (+3 more)

### Community 26 - "AuditLogController.php"
Cohesion: 0.14
Nodes (14): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#18}() (+6 more)

### Community 28 - "StationItemController.php"
Cohesion: 0.15
Nodes (4): {closure#4}(), {closure#7}(), StationItemController, StationItemResource

### Community 30 - ".stationId"
Cohesion: 0.07
Nodes (11): {closure#1}(), {closure#15}(), {closure#16}(), {closure#18}(), {closure#19}(), {closure#20}(), {closure#24}(), ProductionController (+3 more)

### Community 31 - "dailyReadingDocument.ts"
Cohesion: 0.16
Nodes (17): asRecord(), categories, cents(), dailyReadingDocument(), rowHtml(), displayAmount(), escapeHtml(), isDate() (+9 more)

### Community 32 - "OrderItem"
Cohesion: 0.17
Nodes (8): OrderItem, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#8}()

### Community 33 - "Illuminate\Http\Resources\Json\JsonResource"
Cohesion: 0.05
Nodes (6): OrderHistoryResource, OrderResource, PosItemResource, PosStationInventoryResource, ProductionResource, SaleRemittanceResource

### Community 34 - "printing-ipc.test.mjs"
Cohesion: 0.15
Nodes (7): module, payload, eligible, module, refund, summary, access

### Community 36 - "Controller"
Cohesion: 0.08
Nodes (7): {closure#1}(), CreditPaymentController, {closure#1}(), DashboardController, HealthController, {closure#5}(), Controller

### Community 37 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.15
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 40 - "package.json"
Cohesion: 0.13
Nodes (19): description, devDependencies, electron@^44.4.5, electron-vite@^3.1.0, @types/node@^22.15.0, @types/react@^19.1.0, @types/react-dom@^19.1.0, typescript@~5.8.3 (+11 more)

### Community 41 - "compilerOptions"
Cohesion: 0.11
Nodes (17): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, isolatedModules, jsx, lib, module (+9 more)

### Community 42 - "RefundResource.php"
Cohesion: 0.18
Nodes (5): EnsureUserHasRole, EnsureUserIsAdmin, {closure#1}(), {closure#2}(), {closure#3}()

### Community 45 - "AuditLogsPage.tsx"
Cohesion: 0.17
Nodes (20): AuditLogDetailsDialog(), AuditLogFields(), auditStationLabel(), showValue(), auditError(), AuditLogSession(), exportExcel(), AuditLogsPage() (+12 more)

### Community 46 - "Order"
Cohesion: 0.15
Nodes (12): Order, {closure#14}(), {closure#18}(), {closure#19}(), {closure#21}(), {closure#26}(), {closure#28}(), {closure#34}() (+4 more)

### Community 48 - "Item"
Cohesion: 0.05
Nodes (10): InventoryMovement, Item, Price, StationItem, {closure#1}(), {closure#2}(), OperationsAuditTest, {closure#1}() (+2 more)

### Community 49 - "OrdersPage.tsx"
Cohesion: 0.05
Nodes (91): Button, Input, InputProps, Label(), LabelProps, Props, StockQuantity(), ItemForm() (+83 more)

### Community 50 - "creditMonitoringDocument.ts"
Cohesion: 0.13
Nodes (18): businessDate, creditMonitoringDocument(), escape(), formatPeriod(), isDateFilter(), isDecimal(), isPrintRow(), manilaDateTime (+10 more)

### Community 51 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 52 - "StationAccessService"
Cohesion: 0.06
Nodes (12): AuthController, {closure#1}(), CreditMonitoringController, SaleRemittanceController, StationController, {closure#13}(), {closure#9}(), UserController (+4 more)

### Community 53 - "CustomerManagementPage"
Cohesion: 0.33
Nodes (8): blank(), CustomerManagementPage(), open(), save(), toggle(), addCustomer(), updateCustomer(), updateCustomerStatus()

### Community 54 - "compilerOptions"
Cohesion: 0.15
Nodes (12): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, module, moduleResolution, noEmit, resolveJsonModule (+4 more)

### Community 55 - "Customer"
Cohesion: 0.14
Nodes (3): Customer, DashboardApiTest, OrTransactionApiTest

### Community 56 - "AuditLog"
Cohesion: 0.06
Nodes (8): AuditLog, AdministrativeAuditTest, {closure#1}(), {closure#1}(), FinancialAuditTest, {closure#23}(), {closure#1}(), {closure#4}()

### Community 58 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.11
Nodes (5): LoginRequest, ConfirmProductionRequest, StorePriceRequest, StoreStationRequest, UpdateStationItemRequest

### Community 60 - "getUserFacingApiMessage"
Cohesion: 0.07
Nodes (84): Alert(), LoadingState(), activeDialog(), isAvailable(), Modal(), CustomerSort, CustomerSortHeader(), DatePeriodFilter() (+76 more)

### Community 61 - "ElectronAPI"
Cohesion: 0.09
Nodes (12): App(), router, ToastProvider(), DesktopTitleBar(), menus, appRoutes, AppInfo, DesktopMenu (+4 more)

### Community 64 - "Illuminate\Validation\Rule"
Cohesion: 0.13
Nodes (4): {closure#1}(), UpdateProfileRequest, StoreUserRequest, UpdateUserRequest

### Community 66 - "LoadingState"
Cohesion: 0.10
Nodes (27): DatePeriod, Period, periods, resolveDatePeriod(), Kpi, KpiCard(), PendingCashRefundNotice(), Props (+19 more)

### Community 71 - "CashierReportController.php"
Cohesion: 0.12
Nodes (5): CashierReportController, {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}()

### Community 72 - "AppSidebar.tsx"
Cohesion: 0.29
Nodes (6): AppSidebar(), SidebarGroup(), AppShell(), getSidebarNavigation(), SidebarGroupConfig, iconSizeNav

### Community 74 - "index.tsx"
Cohesion: 0.08
Nodes (25): ApplicationError(), useAuth(), LoginPage(), LoginSlideshow(), ProtectedRoute(), RoleRoute(), CashierReportDialog(), CashierReportView() (+17 more)

### Community 75 - "ItemController.php"
Cohesion: 0.11
Nodes (7): {closure#10}(), {closure#11}(), {closure#12}(), {closure#3}(), {closure#9}(), ItemController, ItemResource

### Community 78 - "StoreProductionRequest"
Cohesion: 0.14
Nodes (3): CheckoutOrderRequest, StoreSpoilageRequest, BatchLimitValidationTest

### Community 82 - "CustomerController.php"
Cohesion: 0.16
Nodes (4): {closure#7}(), {closure#9}(), CustomerController, CustomerResource

### Community 85 - "AuditEntity"
Cohesion: 0.11
Nodes (13): AuditEntity, CreditPayment, Customer, Order, Price, Product, Production, Refund (+5 more)

### Community 86 - "RefundController.php"
Cohesion: 0.17
Nodes (3): RefundController, StoreRefundRequest, RefundResource

### Community 88 - "navigation.ts"
Cohesion: 0.22
Nodes (11): NavGroupKey, NavItem, navItems, otherPages, sidebarGroups, animatedIcon(), animatedSidebarIcon(), sidebarIcon() (+3 more)

### Community 90 - "CreditMonitoringPage.tsx"
Cohesion: 0.06
Nodes (70): AlertProps, toneIcons, LoadingStateProps, ToastContext, ToastItem, ToastTone, toneIcons, useToast() (+62 more)

### Community 93 - "AuditModule"
Cohesion: 0.10
Nodes (18): AuditModule, Authentication, CreditMonitoring, CustomerManagement, MiscOrders, OrTransactions, Pos, Price (+10 more)

### Community 95 - "2026_12_12_000000_create_refund_table.php"
Cohesion: 0.33
Nodes (5): check(), {closure#1}(), {closure#2}(), {closure#3}(), up()

### Community 98 - "refundDocument.ts"
Cohesion: 0.32
Nodes (11): cents(), date(), decimal(), escape(), field(), manila, money(), object() (+3 more)

### Community 101 - "assets.d.ts"
Cohesion: 0.40
Nodes (4): *.css, *.jpg, *.png, *.webp

### Community 106 - "PosCheckoutController"
Cohesion: 0.24
Nodes (3): {closure#1}(), PosCheckoutController, OfficialReceiptNumberService

### Community 110 - "cashierReportDocument"
Cohesion: 0.18
Nodes (15): cashierReportDocument(), escape(), isDate(), isDecimal(), isText(), record(), manilaDate, manilaReportDate (+7 more)

### Community 120 - "sync-sidebar-icons.cjs"
Cohesion: 0.11
Nodes (11): apiConnectionPolicy(), vite@^6.3.0, cli, { dirname, join, resolve }, { existsSync }, frontend, missing, names (+3 more)

### Community 127 - "RefundPostingService.php"
Cohesion: 0.12
Nodes (5): Refund, {closure#1}(), {closure#2}(), {closure#5}(), {closure#30}()

### Community 128 - "apiClient.ts"
Cohesion: 0.05
Nodes (66): AlertTone, SidebarProfileMenu(), saveProfile(), Select, SelectOption, SelectProps, AuthContext, AuthNotice (+58 more)

### Community 130 - "PriceController.php"
Cohesion: 0.13
Nodes (3): {closure#8}(), PriceController, PriceResource

### Community 131 - "scripts"
Cohesion: 0.29
Nodes (7): scripts, build, dev, icons:sidebar, postinstall, preview, typecheck

### Community 142 - "RefundEligibilityService"
Cohesion: 0.28
Nodes (3): RefundDraftCalculator, RefundEligibilityService, RefundNumberService

### Community 143 - "cashierReportService.ts"
Cohesion: 0.31
Nodes (7): CashierReportFilters, loadCashierReport(), parameters(), CashierReportData, CashierReportGroup, CashierReportItem, CashierReportPeriod

### Community 156 - "dependencies"
Cohesion: 0.22
Nodes (9): dependencies, jiggicons-react@^0.1.2, lucide-react@^1.48.0, react@^19.1.0, react-dom@^19.1.0, react-router-dom@^7.18.4, jiggicons-react, lucide-react (+1 more)

## Knowledge Gaps
- **65 isolated node(s):** `NonVat`, `VatRegistered`, `Activated`, `Approved`, `Completed` (+60 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1068 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **96 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Order` connect `Order` to `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Http\Request`, `TestCase`, `SaleRemittanceController.php`, `Station`, `CreditMonitoringController.php`, `RefundEligibilityService.php`, `RefundFoundationTest.php`, `Order`, `RefundFoundationTest`, `Illuminate\Database\Eloquent\Builder`, `ReportExcelExportApiTest`, `CashierReportApiTest`, `SaleRemittanceApiTest`, `.stationId`, `OrderItem`, `Controller`, `DailyReadingApiTest`, `SalesReportApiTest`, `Item`, `Customer`, `AuditLog`, `CustomerCreditMonitoringApiTest`, `CashierReportController.php`, `AccountingStationScopeApiTest`, `CustomerController.php`, `RefundPostingService`, `RefundController.php`, `Order.php`, `OrderHistoryApiTest`, `OrderController.php`, `PosCheckoutController`, `ManagerStationScopeApiTest`, `RefundPostingService.php`?**
  _High betweenness centrality (0.050) - this node is a cross-community bridge._
- **What connects `NonVat`, `VatRegistered`, `Activated` to the rest of the system?**
  _65 weakly-connected nodes found - possible missing edges._
- **Should `UserManagementApiTest` be split into smaller, more focused modules?**
  _Cohesion score 0.09090909090909091 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `TestCase` to `AuditLogFoundationTest`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `UserManagementApiTest`, `PosCheckoutApiTest`, `ProductionApiTest`, `RefundFoundationTest.php`, `AuditAction`, `RefundFoundationTest`, `ReportExcelExportApiTest`, `CashierReportApiTest`, `SaleRemittanceApiTest`, `ItemManagementApiTest`, `ManagerAuthorityVerificationApiTest`, `AuthApiTest`, `PosTransactionControlsApiTest`, `DailyReadingApiTest`, `SalesReportApiTest`, `Item`, `Customer`, `AuditLog`, `PriceManagementApiTest`, `CustomerCreditMonitoringApiTest`, `ManagerUserManagementApiTest`, `PosItemApiTest`, `SchemaReconciliationTest`, `AccountingStationScopeApiTest`, `StoreProductionRequest`, `ManagerProductionCostingApiTest`, `OrderHistoryApiTest`, `AccountingCreditApiTest`, `ProductApprovalApiTest`, `StationItemApiTest`, `ManagerStationScopeApiTest`?**
  _High betweenness centrality (0.037) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Relations\BelongsTo` be split into smaller, more focused modules?**
  _Cohesion score 0.05129561078794289 - nodes in this community are weakly interconnected._
- **Why does `User` connect `TestCase` to `Illuminate\Database\Eloquent\Relations\BelongsTo`, `ProductionApiTest`, `RefundEligibilityService`, `Station`, `UserController.php`, `RefundEligibilityService.php`, `RefundFoundationTest.php`, `Order`, `AuditAction`, `RefundFoundationTest`, `Illuminate\Database\Eloquent\Builder`, `ReportExcelExportApiTest`, `CashierReportApiTest`, `DevelopmentUserSeeder.php`, `.stationId`, `OrderItem`, `Controller`, `DailyReadingApiTest`, `SalesReportApiTest`, `Order`, `Item`, `StationAccessService`, `Customer`, `AuditLog`, `CustomerCreditMonitoringApiTest`, `UserFactory.php`, `CashierReportController.php`, `ItemController.php`, `AccountingStationScopeApiTest`, `RefundPostingService`, `RefundController.php`, `OrderHistoryApiTest`, `PosCheckoutController`, `StationItemApiTest`, `ManagerStationScopeApiTest`, `RefundPostingService.php`?**
  _High betweenness centrality (0.034) - this node is a cross-community bridge._
- **Should `ProductionsPage.tsx` be split into smaller, more focused modules?**
  _Cohesion score 0.0519219736087206 - nodes in this community are weakly interconnected._