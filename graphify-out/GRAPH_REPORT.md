# Graph Report - POS  (2026-12-24)

## Corpus Check
- 417 files · ~281,603 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 18, .ico 3, .example 2)

## Summary
- 3041 nodes · 8891 edges · 153 communities (72 shown, 81 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 197 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `a7737095`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Item
- UserManagementApiTest
- Illuminate\Database\Eloquent\Relations\BelongsTo
- ProductionsPage.tsx
- api.php
- PosCheckoutApiTest
- ProductionApiTest
- composer.json
- preload.ts
- RefundResource.php
- RefundWorkspace.tsx
- Illuminate\Http\Request
- printing.ts
- apiClient.ts
- TestCase
- getUserFacingApiMessage
- SpoilageController.php
- StationAccessService
- getAuthToken
- Illuminate\Validation\Rule
- RefundFoundationTest.php
- Order
- AuditLogService
- AuditAction
- RefundFoundationTest
- Illuminate\Database\Eloquent\Builder
- RefundDraftDialog.tsx
- CashierReportApiTest
- Button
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
- StationsPage.tsx
- UserRole
- CustomerController
- Station
- PosItemSearch.tsx
- creditMonitoringDocument.ts
- Illuminate\Database\Schema\Blueprint
- SaleRemittancesPage.tsx
- customerService.ts
- compilerOptions
- OrTransactionApiTest
- AuditLog
- Props
- Illuminate\Foundation\Http\FormRequest
- PosCheckoutController.php
- SpoilagesPage.tsx
- ElectronAPI
- PriceManagementApiTest
- CustomerCreditMonitoringApiTest
- UpdateItemRequest
- ManagerUserManagementApiTest
- getUserFacingApiMessage
- Props
- AppServiceProvider.php
- UserFactory.php
- PosItemApiTest
- CashierReportController.php
- AuthContext.tsx
- SchemaReconciliationTest
- index.tsx
- ItemController.php
- ReportExportService
- AccountingStationScopeApiTest
- StoreProductionRequest
- 0001_01_01_000001_create_cache_table.php
- ElectronAPI
- 2026_09_27_060000_create_order_items_table.php
- formatPrice
- RefundPostingService
- ManagerProductionCostingApiTest
- posCalculations.ts
- .preview
- LoginSlideshow.tsx
- navigation.ts
- 2026_09_27_020000_create_items_table.php
- EmployeesPage.tsx
- 2026_09_27_045000_create_customers_table.php
- TableProps
- AuditModule
- OrdersPage.tsx
- 2026_12_12_000000_create_refund_table.php
- OrderHistoryApiTest
- refundDocument.ts
- OrdersPage
- AccountingCreditApiTest
- assets.d.ts
- Props
- 2026_09_30_020000_create_item_deliveries_table.php
- StoreCreditPaymentRequest
- StoreCustomerRequest
- StoreSpoilageRequest
- Props
- 2026_09_30_030000_create_item_delivery_items_table.php
- 2026_09_30_040000_create_spoilages_table.php
- cashierReportDocument
- 2026_09_30_050000_create_spoilage_items_table.php
- ProductApprovalApiTest
- 2026_10_01_010000_create_user_privilege_table.php
- 2026_10_26_000000_create_official_receipt_sequences_table.php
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
- TaxStatus
- HealthEndpointTest
- posShortcut.ts
- PriceController.php
- scripts
- tsconfig.json
- Props
- 2026_09_27_050000_create_orders_table.php
- EmployeeTableProps
- 2026_09_30_000000_create_prices_table.php
- cashierReportService.ts
- 2026_12_13_000000_create_audit_logs_table.php
- WorkspaceProps
- ModalProps
- Props
- StationTableProps
- SaleRemittanceApiTest
- DevelopmentUserSeeder.php

## God Nodes (most connected - your core abstractions)
1. `Order` - 147 edges
2. `User` - 126 edges
3. `getUserFacingApiMessage()` - 103 edges
4. `Item` - 101 edges
5. `Station` - 91 edges
6. `Button` - 86 edges
7. `StationAccessService` - 82 edges
8. `AuditAction` - 81 edges
9. `TestCase` - 78 edges
10. `Alert()` - 74 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ItemController.php → backend/app/Models/Item.php
- `{closure#9}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ItemController.php → backend/app/Models/Item.php
- `{closure#5}()` --references--> `OperationalNotification`  [EXTRACTED]
  backend/app/Http/Controllers/Api/OperationalNotificationController.php → backend/app/Models/OperationalNotification.php
- `{closure#8}()` --references--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/PriceController.php → backend/app/Models/Item.php
- `{closure#24}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ProductionController.php → backend/app/Models/Item.php

## Import Cycles
- None detected.

## Communities (153 total, 81 thin omitted)

### Community 0 - "Item"
Cohesion: 0.07
Nodes (9): {closure#2}(), {closure#3}(), NormalizeItems, Item, {closure#1}(), {closure#2}(), OperationsAuditTest, fixture() (+1 more)

### Community 2 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.05
Nodes (11): CreditPayment, InventoryMovement, OperationalNotification, OrderItemVoid, ProductionItem, RefundItem, RefundPayout, Spoilage (+3 more)

### Community 3 - "ProductionsPage.tsx"
Cohesion: 0.06
Nodes (67): ButtonProps, ButtonVariant, DatePeriod, Period, periods, Input, InputProps, Label() (+59 more)

### Community 4 - "api.php"
Cohesion: 0.15
Nodes (3): {closure#1}(), PosCheckoutController, OrderResource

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
Cohesion: 0.12
Nodes (23): TransactionMetadata(), RefundDraftDialog(), submit(), RefundPayoutBadge(), cents(), fundingLabel(), payoutStatus, refundDocumentLabel() (+15 more)

### Community 11 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (12): OperationalNotificationController, OrderController, PosItemController, SaleRemittanceController, StationController, {closure#4}(), {closure#7}(), StationItemController (+4 more)

### Community 12 - "printing.ts"
Cohesion: 0.15
Nodes (22): center(), decimal(), escapeHtml(), formatPrintReceipt(), line(), money(), obsoletePrint, parseReceipt() (+14 more)

### Community 13 - "apiClient.ts"
Cohesion: 0.09
Nodes (34): useToast(), OrderVoidActions(), submit(), EMPTY, EMPTY_OPTIONS, money, PricesPage(), activate() (+26 more)

### Community 14 - "TestCase"
Cohesion: 0.05
Nodes (12): Price, StationItem, TaxSetting, User, {closure#1}(), ManagementStatusSortApiTest, ManagerAuthorityVerificationApiTest, {closure#1}() (+4 more)

### Community 15 - "getUserFacingApiMessage"
Cohesion: 0.13
Nodes (25): view(), run(), currentManilaDateTimeLocal(), canRecordPayment(), CreditMonitoringPage(), openPayment(), printCreditMonitoring(), refreshPaymentHistory() (+17 more)

### Community 16 - "SpoilageController.php"
Cohesion: 0.08
Nodes (3): {closure#11}(), SpoilageController, SpoilageResource

### Community 17 - "StationAccessService"
Cohesion: 0.06
Nodes (9): {closure#11}(), {closure#13}(), CreditMonitoringController, {closure#1}(), CreditPaymentController, RefundController, CreditMonitoringResource, RefundResource (+1 more)

### Community 18 - "getAuthToken"
Cohesion: 0.25
Nodes (14): updateReadState(), print(), updateReadState(), getAuthToken(), invalidNotifications(), isCount(), isRecord(), loadNotifications() (+6 more)

### Community 19 - "Illuminate\Validation\Rule"
Cohesion: 0.15
Nodes (4): {closure#1}(), UpdateProfileRequest, StoreUserRequest, UpdateUserRequest

### Community 20 - "RefundFoundationTest.php"
Cohesion: 0.05
Nodes (4): OfficialReceiptNumberService, RefundDraftCalculator, RefundEligibilityService, RefundNumberService

### Community 21 - "Order"
Cohesion: 0.05
Nodes (26): {closure#6}(), Order, {closure#1}(), {closure#12}(), {closure#14}(), {closure#16}(), {closure#18}(), {closure#19}() (+18 more)

### Community 22 - "AuditLogService"
Cohesion: 0.04
Nodes (32): AuditEntity, CreditPayment, Customer, Order, Price, Product, Production, Refund (+24 more)

### Community 23 - "AuditAction"
Cohesion: 0.05
Nodes (39): AuditAction, Activated, Approved, Completed, Confirmed, ConfirmedWithVariance, Created, CreditLimitUpdated (+31 more)

### Community 25 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.05
Nodes (15): AccountingDashboardController, {closure#1}(), {closure#1}(), {closure#7}(), {closure#1}(), DailyReadingController, {closure#1}(), DashboardController (+7 more)

### Community 26 - "RefundDraftDialog.tsx"
Cohesion: 0.17
Nodes (22): confirmHandover(), pendingPayouts, pendingRefunds, buildSelection(), quantityError(), confirmRefundPayout(), loadRefundDetail(), loadRefundEligibility() (+14 more)

### Community 28 - "Button"
Cohesion: 0.08
Nodes (57): Alert(), LoadingState(), activeDialog(), isAvailable(), Modal(), Button, DatePeriodFilter(), useDatePeriod() (+49 more)

### Community 30 - ".stationId"
Cohesion: 0.08
Nodes (10): {closure#1}(), {closure#15}(), {closure#16}(), {closure#18}(), {closure#19}(), {closure#20}(), {closure#24}(), ProductionController (+2 more)

### Community 31 - "dailyReadingDocument.ts"
Cohesion: 0.14
Nodes (20): asRecord(), categories, cents(), dailyReadingDocument(), rowHtml(), displayAmount(), escapeHtml(), isDate() (+12 more)

### Community 32 - "OrderItem"
Cohesion: 0.10
Nodes (12): OrderVoidController, VoidOrderItemRequest, VoidOrderItemsRequest, VoidOrderRequest, OrderItem, {closure#1}(), {closure#2}(), {closure#3}() (+4 more)

### Community 33 - "Illuminate\Http\Resources\Json\JsonResource"
Cohesion: 0.05
Nodes (5): OrderHistoryResource, PosItemResource, PosStationInventoryResource, ProductionResource, SaleRemittanceResource

### Community 34 - "printing-ipc.test.mjs"
Cohesion: 0.15
Nodes (7): module, payload, eligible, module, refund, summary, access

### Community 36 - "Controller"
Cohesion: 0.09
Nodes (3): HealthController, {closure#5}(), Controller

### Community 37 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.15
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 40 - "package.json"
Cohesion: 0.09
Nodes (28): dependencies, jiggicons-react@^0.1.2, lucide-react@^1.48.0, react@^19.1.0, react-dom@^19.1.0, react-router-dom@^7.18.4, description, devDependencies (+20 more)

### Community 41 - "compilerOptions"
Cohesion: 0.11
Nodes (17): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, isolatedModules, jsx, lib, module (+9 more)

### Community 42 - "RefundResource.php"
Cohesion: 0.12
Nodes (5): EnsureUserHasRole, EnsureUserIsAdmin, {closure#1}(), {closure#2}(), {closure#3}()

### Community 45 - "StationsPage.tsx"
Cohesion: 0.08
Nodes (34): AlertProps, toneIcons, LoadingStateProps, ToastContext, ToastContextValue, ToastItem, ToastTone, toneIcons (+26 more)

### Community 46 - "UserRole"
Cohesion: 0.18
Nodes (8): UserRole, Accounting, Admin, Costing, EndUser, Manager, Production, RoleStationArchitectureApiTest

### Community 48 - "Station"
Cohesion: 0.08
Nodes (5): {closure#5}(), Customer, Station, DashboardApiTest, ReportExcelExportApiTest

### Community 49 - "PosItemSearch.tsx"
Cohesion: 0.17
Nodes (14): PosItemSearch(), add(), addFromSearch(), changeResultPage(), onSearchKeyDown(), selectable(), blocksPosActivation(), movePosSelection() (+6 more)

### Community 50 - "creditMonitoringDocument.ts"
Cohesion: 0.26
Nodes (9): businessDate, creditMonitoringDocument(), escape(), formatPeriod(), isDateFilter(), isDecimal(), isPrintRow(), manilaDateTime (+1 more)

### Community 51 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 52 - "SaleRemittancesPage.tsx"
Cohesion: 0.17
Nodes (16): Badge(), BadgeProps, BadgeTone, StatusSort, StatusSortHeader(), ItemTable(), cents(), EMPTY (+8 more)

### Community 53 - "customerService.ts"
Cohesion: 0.14
Nodes (12): PaymentPanel(), Props, save(), addCustomer(), loadCustomerList(), loadCustomers(), loadPosCustomers(), updateCustomer() (+4 more)

### Community 54 - "compilerOptions"
Cohesion: 0.15
Nodes (12): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, module, moduleResolution, noEmit, resolveJsonModule (+4 more)

### Community 56 - "AuditLog"
Cohesion: 0.08
Nodes (6): AuditLog, AdministrativeAuditTest, {closure#1}(), FinancialAuditTest, {closure#23}(), {closure#4}()

### Community 58 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.10
Nodes (6): LoginRequest, ConfirmProductionRequest, StorePriceRequest, StoreStationRequest, UpdateStationItemRequest, UpdateStationRequest

### Community 59 - "PosCheckoutController.php"
Cohesion: 0.09
Nodes (4): {closure#1}(), {closure#1}(), race(), verify()

### Community 60 - "SpoilagesPage.tsx"
Cohesion: 0.08
Nodes (35): resolveDatePeriod(), ListPeriodSummary(), Props, CashierReportDialog(), CashierReportView(), CashierTables(), EMPTY_FILTERS, itemColumns (+27 more)

### Community 61 - "ElectronAPI"
Cohesion: 0.10
Nodes (8): DesktopTitleBar(), menus, AppInfo, DesktopMenu, ElectronAPI, ImportMeta, ImportMetaEnv, Window

### Community 66 - "getUserFacingApiMessage"
Cohesion: 0.11
Nodes (38): CustomerSort, CustomerSortHeader(), AdminPageSize, Table(), TableColumn, OrderDetailView(), OrderStatusBadge(), OrTransactionTable() (+30 more)

### Community 71 - "CashierReportController.php"
Cohesion: 0.12
Nodes (5): CashierReportController, {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}()

### Community 72 - "AuthContext.tsx"
Cohesion: 0.14
Nodes (27): App(), router, AlertTone, ToastProvider(), AuthContext, AuthNotice, AuthProvider(), bootstrap() (+19 more)

### Community 74 - "index.tsx"
Cohesion: 0.10
Nodes (21): ApplicationError(), AppHeader(), productionStatusLabel(), useAuth(), LoginPage(), LoginSlideshow(), ProtectedRoute(), RoleRoute() (+13 more)

### Community 75 - "ItemController.php"
Cohesion: 0.11
Nodes (7): {closure#10}(), {closure#11}(), {closure#12}(), {closure#3}(), {closure#9}(), ItemController, ItemResource

### Community 78 - "StoreProductionRequest"
Cohesion: 0.12
Nodes (4): CheckoutOrderRequest, StoreProductionRequest, StoreSaleRemittanceRequest, BatchLimitValidationTest

### Community 82 - "formatPrice"
Cohesion: 0.21
Nodes (12): Kpi, KpiCard(), PendingCashRefundNotice(), Props, SalesReportKpis(), formatPesoCents(), formatPrice(), AccountingDashboardPage() (+4 more)

### Community 83 - "RefundPostingService"
Cohesion: 0.09
Nodes (6): Refund, {closure#1}(), {closure#2}(), {closure#5}(), RefundPostingService, {closure#30}()

### Community 85 - "posCalculations.ts"
Cohesion: 0.21
Nodes (18): confirm(), CurrentOrderTable(), selectable(), cartTotalCents(), formatPosQuantity(), formatScaledInteger(), lineSubtotalCents(), moneyToCents() (+10 more)

### Community 88 - "navigation.ts"
Cohesion: 0.14
Nodes (15): AppSidebar(), SidebarGroup(), getSidebarNavigation(), NavGroupKey, NavItem, navItems, otherPages, SidebarGroupConfig (+7 more)

### Community 90 - "EmployeesPage.tsx"
Cohesion: 0.09
Nodes (30): SidebarProfileMenu(), saveProfile(), Select, SelectOption, SelectProps, EmployeeFieldErrors, EmployeeForm(), EmployeeFormProps (+22 more)

### Community 93 - "AuditModule"
Cohesion: 0.05
Nodes (25): AuditModule, Authentication, CreditMonitoring, CustomerManagement, MiscOrders, OrTransactions, Pos, Price (+17 more)

### Community 94 - "OrdersPage.tsx"
Cohesion: 0.21
Nodes (13): PaymentReceipt(), EMPTY_LIST, checkoutOrder(), PosItemsResponse, CartItem, CheckoutOrder, MiscOrderDetails, PosItem (+5 more)

### Community 95 - "2026_12_12_000000_create_refund_table.php"
Cohesion: 0.33
Nodes (5): check(), {closure#1}(), {closure#2}(), {closure#3}(), up()

### Community 98 - "refundDocument.ts"
Cohesion: 0.32
Nodes (11): cents(), date(), decimal(), escape(), field(), manila, money(), object() (+3 more)

### Community 99 - "OrdersPage"
Cohesion: 0.16
Nodes (17): SeniorDiscountDialog(), seniorDiscountCents(), OrdersPage(), chooseQuantity(), clearCart(), exitPos(), onShortcut(), openCashDialog() (+9 more)

### Community 101 - "assets.d.ts"
Cohesion: 0.40
Nodes (4): *.css, *.jpg, *.png, *.webp

### Community 110 - "cashierReportDocument"
Cohesion: 0.22
Nodes (12): cashierReportDocument(), escape(), isDate(), isDecimal(), isText(), record(), manilaDate, manilaReportDate (+4 more)

### Community 120 - "sync-sidebar-icons.cjs"
Cohesion: 0.12
Nodes (11): apiConnectionPolicy(), vite@^6.3.0, cli, { dirname, join, resolve }, { existsSync }, frontend, missing, names (+3 more)

### Community 127 - "TaxStatus"
Cohesion: 0.40
Nodes (3): TaxStatus, NonVat, VatRegistered

### Community 129 - "posShortcut.ts"
Cohesion: 0.40
Nodes (4): parsePosShortcutCommand(), posShortcutMaxLength, posShortcutPattern, shortcutCommand

### Community 130 - "PriceController.php"
Cohesion: 0.12
Nodes (3): {closure#8}(), PriceController, PriceResource

### Community 131 - "scripts"
Cohesion: 0.29
Nodes (7): scripts, build, dev, icons:sidebar, postinstall, preview, typecheck

### Community 143 - "cashierReportService.ts"
Cohesion: 0.31
Nodes (7): CashierReportFilters, loadCashierReport(), parameters(), CashierReportData, CashierReportGroup, CashierReportItem, CashierReportPeriod

## Knowledge Gaps
- **65 isolated node(s):** `Created`, `Updated`, `Activated`, `Deactivated`, `Approved` (+60 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1028 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **81 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `TestCase` to `Item`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `ProductionApiTest`, `Illuminate\Http\Request`, `StationAccessService`, `RefundEligibilityService.php`, `RefundFoundationTest.php`, `Order`, `AuditLogService`, `AuditAction`, `RefundFoundationTest`, `Illuminate\Database\Eloquent\Builder`, `CashierReportApiTest`, `.stationId`, `OrderItem`, `DailyReadingApiTest`, `SalesReportApiTest`, `Station`, `OrTransactionApiTest`, `AuditLog`, `PosCheckoutController.php`, `CustomerCreditMonitoringApiTest`, `UserFactory.php`, `CashierReportController.php`, `ItemController.php`, `AccountingStationScopeApiTest`, `RefundPostingService`, `OrderHistoryApiTest`?**
  _High betweenness centrality (0.055) - this node is a cross-community bridge._
- **What connects `Created`, `Updated`, `Activated` to the rest of the system?**
  _65 weakly-connected nodes found - possible missing edges._
- **Should `Item` be split into smaller, more focused modules?**
  _Cohesion score 0.06951219512195123 - nodes in this community are weakly interconnected._
- **Why does `Order` connect `Order` to `Item`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Http\Request`, `TestCase`, `StationAccessService`, `RefundEligibilityService.php`, `RefundFoundationTest.php`, `AuditLogService`, `RefundFoundationTest`, `Illuminate\Database\Eloquent\Builder`, `CashierReportApiTest`, `SaleRemittanceApiTest`, `OrderItem`, `Controller`, `RefundResource.php`, `DailyReadingApiTest`, `SalesReportApiTest`, `Station`, `OrTransactionApiTest`, `PosCheckoutController.php`, `CustomerCreditMonitoringApiTest`, `CashierReportController.php`, `AccountingStationScopeApiTest`, `RefundPostingService`, `AuditModule`, `OrderHistoryApiTest`?**
  _High betweenness centrality (0.038) - this node is a cross-community bridge._
- **Should `UserManagementApiTest` be split into smaller, more focused modules?**
  _Cohesion score 0.09090909090909091 - nodes in this community are weakly interconnected._
- **Why does `Station` connect `Station` to `Item`, `PriceController.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `ProductionApiTest`, `Illuminate\Http\Request`, `TestCase`, `SpoilageController.php`, `StationAccessService`, `RefundFoundationTest.php`, `Order`, `AuditLogService`, `AuditAction`, `Illuminate\Database\Eloquent\Builder`, `CashierReportApiTest`, `.stationId`, `OrderItem`, `DailyReadingApiTest`, `SalesReportApiTest`, `OrTransactionApiTest`, `AuditLog`, `PosCheckoutController.php`, `PriceManagementApiTest`, `CustomerCreditMonitoringApiTest`, `CashierReportController.php`, `ItemController.php`, `AccountingStationScopeApiTest`, `RefundPostingService`, `OrderHistoryApiTest`, `ProductApprovalApiTest`, `StationItemApiTest`?**
  _High betweenness centrality (0.031) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Relations\BelongsTo` be split into smaller, more focused modules?**
  _Cohesion score 0.045875251509054325 - nodes in this community are weakly interconnected._