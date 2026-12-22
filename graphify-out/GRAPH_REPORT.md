# Graph Report - POS  (2026-12-23)

## Corpus Check
- 404 files · ~265,458 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 18, .ico 3, .example 2)

## Summary
- 2822 nodes · 8314 edges · 150 communities (67 shown, 83 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 163 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `922b1a48`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- .uppercase
- UserManagementApiTest
- Illuminate\Database\Eloquent\Relations\BelongsTo
- ProductionsPage.tsx
- PosCheckoutController
- PosCheckoutApiTest
- ProductionApiTest
- composer.json
- preload.ts
- RefundWorkspace.tsx
- StationItemController.php
- printing.ts
- apiClient.ts
- TestCase
- CreditMonitoringPage.tsx
- SpoilageController.php
- CreditMonitoringController.php
- getAuthToken
- Illuminate\Validation\Rule
- Order
- UserController.php
- Illuminate\Http\JsonResponse
- RefundFoundationTest
- Illuminate\Database\Eloquent\Builder
- RefundDraftDialog.tsx
- CashierReportApiTest
- StationInventoryPage.tsx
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
- CustomerController.php
- Customer
- OrdersPage.tsx
- creditMonitoringDocument.ts
- Illuminate\Database\Schema\Blueprint
- Button
- CustomerManagementPage.tsx
- compilerOptions
- OrTransactionApiTest
- Props
- Props
- Illuminate\Foundation\Http\FormRequest
- SalesReportController.php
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
- dependencies
- RefundPostingService
- OperationalNotificationController.php
- Station
- .preview
- LoginSlideshow.tsx
- navigation.ts
- 2026_09_27_020000_create_items_table.php
- EmployeeForm.tsx
- 2026_09_27_045000_create_customers_table.php
- TableProps
- Order
- 2026_09_30_010000_create_inventory_movements_table.php
- 2026_12_12_000000_create_refund_table.php
- OrderHistoryApiTest
- refundDocument.ts
- StationController.php
- SpoilageController
- assets.d.ts
- Props
- 2026_09_30_020000_create_item_deliveries_table.php
- Order.php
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
- StationAccessService
- electron.vite.config.ts
- AuthContextValue
- ReportExcelExportApiTest.php
- 2026_09_27_040000_create_station_items_table.php
- SidebarProfileMenuProps
- ManagerStationScopeApiTest
- StationManagementApiTest
- 2026_10_01_000000_create_privileges_table.php
- 2026_12_12_010000_create_refund_payouts_table.php
- PriceController.php
- scripts
- tsconfig.json
- Props
- ManagerAuthorityVerificationApiTest
- EmployeeTableProps
- cashierReportService.ts
- ModalProps
- RefundEligibilityService.php
- Props
- StationTableProps
- SaleRemittanceApiTest
- DevelopmentUserSeeder.php

## God Nodes (most connected - your core abstractions)
1. `Order` - 142 edges
2. `User` - 114 edges
3. `getUserFacingApiMessage()` - 103 edges
4. `Item` - 88 edges
5. `Button` - 86 edges
6. `Station` - 83 edges
7. `StationAccessService` - 75 edges
8. `Alert()` - 74 edges
9. `TestCase` - 70 edges
10. `Modal()` - 66 edges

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

## Communities (150 total, 83 thin omitted)

### Community 0 - ".uppercase"
Cohesion: 0.13
Nodes (4): {closure#2}(), {closure#3}(), NormalizeItems, StoreItemRequest

### Community 2 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.05
Nodes (12): CreditPayment, InventoryMovement, OrderItemVoid, ProductionItem, Refund, RefundItem, RefundPayout, Spoilage (+4 more)

### Community 3 - "ProductionsPage.tsx"
Cohesion: 0.06
Nodes (62): ItemFieldErrors, ItemForm(), Props, view(), ProductionReviewAction(), run(), parsePosShortcutCommand(), posShortcutMaxLength (+54 more)

### Community 4 - "PosCheckoutController"
Cohesion: 0.20
Nodes (3): {closure#1}(), PosCheckoutController, OfficialReceiptNumberService

### Community 6 - "ProductionApiTest"
Cohesion: 0.12
Nodes (5): {closure#10}(), {closure#10}(), {closure#9}(), ProductionApiTest, SpoilageApiTest

### Community 7 - "composer.json"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, dev-master, config (+38 more)

### Community 8 - "preload.ts"
Cohesion: 0.15
Nodes (19): AppInfo, registerAppIpc(), CashDrawerResult, openCashDrawer(), registerCashDrawerIpc(), APP_GET_INFO, APP_OPEN_MENU, CASH_DRAWER_OPEN (+11 more)

### Community 10 - "RefundWorkspace.tsx"
Cohesion: 0.16
Nodes (14): TransactionMetadata(), RefundPayoutBadge(), fundingLabel(), payoutStatus, refundStatusLabel, refundStatusTone, amount(), date() (+6 more)

### Community 11 - "StationItemController.php"
Cohesion: 0.12
Nodes (4): {closure#4}(), {closure#7}(), StationItemController, StationItemResource

### Community 12 - "printing.ts"
Cohesion: 0.15
Nodes (22): center(), decimal(), escapeHtml(), formatPrintReceipt(), line(), money(), obsoletePrint, parseReceipt() (+14 more)

### Community 13 - "apiClient.ts"
Cohesion: 0.07
Nodes (43): Alert(), useToast(), OrderVoidActions(), submit(), Selection, Target, PendingCashRefundNotice(), Props (+35 more)

### Community 14 - "TestCase"
Cohesion: 0.06
Nodes (10): Item, Price, StationItem, TaxSetting, User, ManagementStatusSortApiTest, {closure#1}(), {closure#2}() (+2 more)

### Community 15 - "CreditMonitoringPage.tsx"
Cohesion: 0.08
Nodes (30): AlertProps, AlertTone, toneIcons, LoadingStateProps, ToastContext, ToastContextValue, ToastItem, ToastTone (+22 more)

### Community 17 - "CreditMonitoringController.php"
Cohesion: 0.11
Nodes (3): {closure#11}(), {closure#13}(), CreditMonitoringResource

### Community 18 - "getAuthToken"
Cohesion: 0.27
Nodes (7): cents(), RefundSession(), posted(), print(), refresh(), RefundWorkspace(), getAuthToken()

### Community 19 - "Illuminate\Validation\Rule"
Cohesion: 0.11
Nodes (5): {closure#1}(), UpdateProfileRequest, StoreUserRequest, UpdateStationRequest, UpdateUserRequest

### Community 21 - "Order"
Cohesion: 0.07
Nodes (17): {closure#1}(), {closure#12}(), {closure#16}(), {closure#17}(), {closure#20}(), {closure#24}(), {closure#27}(), {closure#32}() (+9 more)

### Community 22 - "UserController.php"
Cohesion: 0.09
Nodes (8): AuthController, OperationalNotificationController, PosItemController, {closure#10}(), {closure#8}(), {closure#9}(), UserController, UserResource

### Community 23 - "Illuminate\Http\JsonResponse"
Cohesion: 0.12
Nodes (7): DailyReadingController, OrderController, OrderVoidController, VoidOrderItemRequest, VoidOrderItemsRequest, VoidOrderRequest, OrderDetailResource

### Community 25 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.05
Nodes (13): AccountingDashboardController, {closure#1}(), {closure#1}(), {closure#7}(), {closure#9}(), {closure#1}(), {closure#1}(), DashboardController (+5 more)

### Community 26 - "RefundDraftDialog.tsx"
Cohesion: 0.17
Nodes (24): RefundDraftDialog(), confirmHandover(), submit(), refundDocumentLabel(), uncertainWrite(), units(), buildSelection(), quantityError() (+16 more)

### Community 28 - "StationInventoryPage.tsx"
Cohesion: 0.12
Nodes (15): SidebarProfileMenu(), saveProfile(), Select, SelectOption, SelectProps, EMPTY_LIST, EMPTY_OPTIONS, StationInventoryPage() (+7 more)

### Community 30 - ".stationId"
Cohesion: 0.09
Nodes (7): {closure#15}(), {closure#16}(), {closure#18}(), {closure#19}(), {closure#20}(), {closure#22}(), ProductionController

### Community 31 - "dailyReadingDocument.ts"
Cohesion: 0.14
Nodes (20): asRecord(), categories, cents(), dailyReadingDocument(), rowHtml(), displayAmount(), escapeHtml(), isDate() (+12 more)

### Community 32 - "OrderItem"
Cohesion: 0.20
Nodes (7): OrderItem, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), OrderVoidService

### Community 33 - "Illuminate\Http\Resources\Json\JsonResource"
Cohesion: 0.05
Nodes (7): OrderHistoryResource, OrderResource, PosItemResource, PosStationInventoryResource, PriceResource, ProductionResource, SaleRemittanceResource

### Community 34 - "printing-ipc.test.mjs"
Cohesion: 0.15
Nodes (7): module, payload, eligible, module, refund, summary, access

### Community 36 - "Controller"
Cohesion: 0.08
Nodes (5): {closure#1}(), CreditPaymentController, HealthController, {closure#5}(), Controller

### Community 40 - "package.json"
Cohesion: 0.13
Nodes (19): description, devDependencies, electron@^44.4.5, electron-vite@^3.1.0, @types/node@^22.15.0, @types/react@^19.1.0, @types/react-dom@^19.1.0, typescript@~5.8.3 (+11 more)

### Community 41 - "compilerOptions"
Cohesion: 0.11
Nodes (17): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, isolatedModules, jsx, lib, module (+9 more)

### Community 42 - "RefundResource.php"
Cohesion: 0.18
Nodes (5): EnsureUserHasRole, EnsureUserIsAdmin, {closure#1}(), {closure#2}(), {closure#3}()

### Community 45 - "StationsPage.tsx"
Cohesion: 0.14
Nodes (20): StationFieldErrors, StationForm(), StationFormProps, StationTable(), EMPTY_LIST, fieldErrorsFrom(), FormDialog, StationsPage() (+12 more)

### Community 46 - "UserRole"
Cohesion: 0.16
Nodes (8): UserRole, Accounting, Admin, Costing, EndUser, Manager, Production, RoleStationArchitectureApiTest

### Community 47 - "CustomerController.php"
Cohesion: 0.15
Nodes (5): {closure#4}(), {closure#5}(), {closure#6}(), CustomerController, CustomerResource

### Community 48 - "Customer"
Cohesion: 0.10
Nodes (3): Customer, AccountingCreditApiTest, DashboardApiTest

### Community 49 - "OrdersPage.tsx"
Cohesion: 0.05
Nodes (85): activeDialog(), isAvailable(), Modal(), Input, InputProps, Label(), LabelProps, Props (+77 more)

### Community 50 - "creditMonitoringDocument.ts"
Cohesion: 0.15
Nodes (16): businessDate, creditMonitoringDocument(), escape(), formatPeriod(), isDateFilter(), isDecimal(), isPrintRow(), manilaDateTime (+8 more)

### Community 51 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 52 - "Button"
Cohesion: 0.08
Nodes (35): Badge(), BadgeProps, BadgeTone, Button, Pagination(), StatusSort, StatusSortHeader(), EmployeeForm() (+27 more)

### Community 53 - "CustomerManagementPage.tsx"
Cohesion: 0.16
Nodes (19): CustomerSelector(), EMPTY, blank(), CustomerManagementPage(), open(), save(), toggle(), EMPTY (+11 more)

### Community 54 - "compilerOptions"
Cohesion: 0.15
Nodes (12): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, module, moduleResolution, noEmit, resolveJsonModule (+4 more)

### Community 58 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.09
Nodes (6): LoginRequest, ConfirmProductionRequest, StoreCreditPaymentRequest, StorePriceRequest, StoreStationRequest, UpdateStationItemRequest

### Community 59 - "SalesReportController.php"
Cohesion: 0.14
Nodes (3): {closure#1}(), {closure#3}(), SalesReportController

### Community 60 - "SpoilagesPage.tsx"
Cohesion: 0.15
Nodes (21): formatManilaDate(), formatDay(), CartLine, EMPTY, NO_OPTIONS, SpoilagesPage(), confirm(), openForm() (+13 more)

### Community 61 - "ElectronAPI"
Cohesion: 0.09
Nodes (12): App(), router, ToastProvider(), DesktopTitleBar(), menus, appRoutes, AppInfo, DesktopMenu (+4 more)

### Community 66 - "getUserFacingApiMessage"
Cohesion: 0.07
Nodes (70): CustomerSort, DatePeriod, DatePeriodFilter(), Period, periods, resolveDatePeriod(), useDatePeriod(), Kpi (+62 more)

### Community 71 - "CashierReportController.php"
Cohesion: 0.12
Nodes (5): CashierReportController, {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}()

### Community 72 - "AuthContext.tsx"
Cohesion: 0.15
Nodes (22): AuthProvider(), bootstrap(), clearRefundIntents(), pendingPayouts, pendingRefunds, extractLoginErrorMessage(), fetchCurrentUser(), isCurrentUser() (+14 more)

### Community 74 - "index.tsx"
Cohesion: 0.10
Nodes (22): ApplicationError(), LoadingState(), AuthContext, AuthNotice, useAuth(), LoginPage(), LoginSlideshow(), ProtectedRoute() (+14 more)

### Community 75 - "ItemController.php"
Cohesion: 0.12
Nodes (6): {closure#11}(), {closure#12}(), {closure#3}(), {closure#9}(), ItemController, ItemResource

### Community 78 - "StoreProductionRequest"
Cohesion: 0.11
Nodes (4): CheckoutOrderRequest, StoreProductionRequest, StoreSaleRemittanceRequest, BatchLimitValidationTest

### Community 82 - "dependencies"
Cohesion: 0.22
Nodes (9): dependencies, jiggicons-react@^0.1.2, lucide-react@^1.48.0, react@^19.1.0, react-dom@^19.1.0, react-router-dom@^7.18.4, jiggicons-react, lucide-react (+1 more)

### Community 83 - "RefundPostingService"
Cohesion: 0.14
Nodes (4): RefundNumberService, {closure#1}(), {closure#2}(), RefundPostingService

### Community 84 - "OperationalNotificationController.php"
Cohesion: 0.16
Nodes (5): OperationalNotification, ManagerProductionCostingApiTest, {closure#1}(), race(), verify()

### Community 85 - "Station"
Cohesion: 0.15
Nodes (4): Production, Station, {closure#9}(), pendingProduction()

### Community 88 - "navigation.ts"
Cohesion: 0.09
Nodes (32): AppHeader(), updateReadState(), productionStatusLabel(), AppSidebar(), SidebarGroup(), AppShell(), getSidebarNavigation(), NavGroupKey (+24 more)

### Community 90 - "EmployeeForm.tsx"
Cohesion: 0.18
Nodes (14): EmployeeFieldErrors, EmployeeFormProps, handleSave(), fieldErrorsFrom(), createEmployee(), PaginatedUsersResponse, updateEmployee(), UserResponse (+6 more)

### Community 93 - "Order"
Cohesion: 0.09
Nodes (14): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), Order, {closure#10}() (+6 more)

### Community 95 - "2026_12_12_000000_create_refund_table.php"
Cohesion: 0.33
Nodes (5): check(), {closure#1}(), {closure#2}(), {closure#3}(), up()

### Community 98 - "refundDocument.ts"
Cohesion: 0.32
Nodes (11): cents(), date(), decimal(), escape(), field(), manila, money(), object() (+3 more)

### Community 101 - "assets.d.ts"
Cohesion: 0.40
Nodes (4): *.css, *.jpg, *.png, *.webp

### Community 110 - "cashierReportDocument"
Cohesion: 0.22
Nodes (12): cashierReportDocument(), escape(), isDate(), isDecimal(), isText(), record(), manilaDate, manilaReportDate (+4 more)

### Community 119 - "StationAccessService"
Cohesion: 0.09
Nodes (7): CreditMonitoringController, PriceController, RefundController, SaleRemittanceController, {closure#14}(), RefundResource, StationAccessService

### Community 120 - "electron.vite.config.ts"
Cohesion: 0.25
Nodes (3): apiConnectionPolicy(), vite@^6.3.0, vite

### Community 127 - "StationManagementApiTest"
Cohesion: 0.09
Nodes (5): TaxStatus, NonVat, VatRegistered, HealthEndpointTest, StationManagementApiTest

### Community 131 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, postinstall, preview, typecheck

### Community 143 - "cashierReportService.ts"
Cohesion: 0.27
Nodes (9): EMPTY_FILTERS, itemColumns, CashierReportFilters, loadCashierReport(), parameters(), CashierReportData, CashierReportGroup, CashierReportItem (+1 more)

## Knowledge Gaps
- **8 isolated node(s):** `NonVat`, `VatRegistered`, `Admin`, `Manager`, `EndUser` (+3 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 915 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **83 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Order` connect `Order` to `Illuminate\Database\Eloquent\Relations\BelongsTo`, `PosCheckoutController`, `TestCase`, `CreditMonitoringController.php`, `RefundEligibilityService.php`, `RefundFoundationTest.php`, `Order`, `Illuminate\Http\JsonResponse`, `RefundFoundationTest`, `Illuminate\Database\Eloquent\Builder`, `CashierReportApiTest`, `SaleRemittanceApiTest`, `.stationId`, `OrderItem`, `Controller`, `DailyReadingApiTest`, `SalesReportApiTest`, `CustomerController.php`, `Customer`, `OrTransactionApiTest`, `SalesReportController.php`, `CustomerCreditMonitoringApiTest`, `CashierReportController.php`, `AccountingStationScopeApiTest`, `RefundPostingService`, `OrderHistoryApiTest`, `Order.php`, `StationAccessService`, `ReportExcelExportApiTest.php`, `ManagerStationScopeApiTest`?**
  _High betweenness centrality (0.071) - this node is a cross-community bridge._
- **What connects `NonVat`, `VatRegistered`, `Admin` to the rest of the system?**
  _8 weakly-connected nodes found - possible missing edges._
- **Should `.uppercase` be split into smaller, more focused modules?**
  _Cohesion score 0.1286549707602339 - nodes in this community are weakly interconnected._
- **Why does `User` connect `TestCase` to `Illuminate\Database\Eloquent\Relations\BelongsTo`, `PosCheckoutController`, `ProductionApiTest`, `RefundEligibilityService.php`, `RefundFoundationTest.php`, `Order`, `UserController.php`, `RefundFoundationTest`, `Illuminate\Database\Eloquent\Builder`, `CashierReportApiTest`, `DevelopmentUserSeeder.php`, `.stationId`, `OrderItem`, `DailyReadingApiTest`, `SalesReportApiTest`, `UserRole`, `Customer`, `OrTransactionApiTest`, `CustomerCreditMonitoringApiTest`, `UserFactory.php`, `CashierReportController.php`, `ItemController.php`, `AccountingStationScopeApiTest`, `RefundPostingService`, `OperationalNotificationController.php`, `Station`, `Order`, `OrderHistoryApiTest`, `StationItemApiTest`, `StationAccessService`, `ReportExcelExportApiTest.php`, `ManagerStationScopeApiTest`, `StationManagementApiTest`?**
  _High betweenness centrality (0.042) - this node is a cross-community bridge._
- **Should `UserManagementApiTest` be split into smaller, more focused modules?**
  _Cohesion score 0.09090909090909091 - nodes in this community are weakly interconnected._
- **Why does `Station` connect `Station` to `PriceController.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `ProductionApiTest`, `StationItemController.php`, `TestCase`, `SpoilageController.php`, `CreditMonitoringController.php`, `RefundFoundationTest.php`, `Order`, `UserController.php`, `Illuminate\Database\Eloquent\Builder`, `CashierReportApiTest`, `DevelopmentUserSeeder.php`, `.stationId`, `OrderItem`, `DailyReadingApiTest`, `SalesReportApiTest`, `Customer`, `OrTransactionApiTest`, `SalesReportController.php`, `PriceManagementApiTest`, `CustomerCreditMonitoringApiTest`, `CashierReportController.php`, `ItemController.php`, `AccountingStationScopeApiTest`, `OperationalNotificationController.php`, `OrderHistoryApiTest`, `StationController.php`, `ProductApprovalApiTest`, `StationItemApiTest`, `ReportExcelExportApiTest.php`, `ManagerStationScopeApiTest`, `StationManagementApiTest`?**
  _High betweenness centrality (0.034) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Relations\BelongsTo` be split into smaller, more focused modules?**
  _Cohesion score 0.04756468797564688 - nodes in this community are weakly interconnected._