# Graph Report - POS  (2026-12-23)

## Corpus Check
- 404 files · ~265,380 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 18, .ico 3, .example 2)

## Summary
- 2835 nodes · 8312 edges · 149 communities (66 shown, 83 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 163 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `8bcce4a2`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- .uppercase
- UserManagementApiTest
- Illuminate\Database\Eloquent\Relations\BelongsTo
- ProductionsPage.tsx
- RefundNumberService
- PosCheckoutApiTest
- ProductionApiTest
- composer.json
- preload.ts
- RefundResource.php
- WorkspaceProps
- Item
- registerPrintingIpc
- apiClient.ts
- TestCase
- Button
- SpoilageController.php
- CreditMonitoringController.php
- notificationService.ts
- Illuminate\Validation\Rule
- Order
- UserController.php
- OrderDetailResource
- RefundFoundationTest
- Illuminate\Database\Eloquent\Builder
- RefundDraftDialog.tsx
- CashierReportApiTest
- Button
- ItemManagementApiTest
- Illuminate\Http\JsonResponse
- dailyReadingDocument.ts
- OrderItem
- Illuminate\Http\Resources\Json\JsonResource
- printing-ipc.test.mjs
- AuthApiTest
- Order
- Illuminate\Database\Migrations\Migration
- PosItemController.php
- Illuminate\Support\Facades\Schema
- package.json
- compilerOptions
- RefundResource.php
- DailyReadingApiTest
- SalesReportApiTest
- ProductionController.php
- UserRole
- CustomerController.php
- Station
- OrdersPage.tsx
- creditMonitoringDocument.ts
- Illuminate\Database\Schema\Blueprint
- EmployeesPage.tsx
- CustomerManagementPage.tsx
- compilerOptions
- OrTransactionApiTest
- Props
- Props
- Illuminate\Foundation\Http\FormRequest
- DashboardController.php
- pagination.ts
- ElectronAPI
- PriceManagementApiTest
- CustomerCreditMonitoringApiTest
- StoreItemRequest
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
- main.tsx
- .preview
- LoginSlideshow.tsx
- navigation.ts
- 2026_09_27_020000_create_items_table.php
- StorePriceRequest
- 2026_09_27_045000_create_customers_table.php
- TableProps
- SaleRemittanceController.php
- 2026_09_30_010000_create_inventory_movements_table.php
- 2026_12_12_000000_create_refund_table.php
- OrderHistoryApiTest
- refundDocument.ts
- Controller
- StoreCreditPaymentRequest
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
- App.tsx
- 2026_10_01_010000_create_user_privilege_table.php
- 2026_10_26_000000_create_official_receipt_sequences_table.php
- 2026_10_26_010000_create_credit_payments_table.php
- 2026_11_24_010000_create_operational_notifications_table.php
- 2026_12_03_000000_create_station_item_shortcuts_table.php
- StationItemApiTest
- StationAccessService
- electron.vite.config.ts
- AuthContextValue
- formatPrice
- 2026_09_27_040000_create_station_items_table.php
- SidebarProfileMenuProps
- ManagerStationScopeApiTest
- TaxStatus
- 2026_10_01_000000_create_privileges_table.php
- 2026_12_12_010000_create_refund_payouts_table.php
- getUserFacingApiMessage
- scripts
- tsconfig.json
- StoreSaleRemittanceRequest
- UpdateStationItemRequest
- cashierReportService.ts
- ModalProps
- RefundEligibilityService.php
- Props
- StationTableProps
- SaleRemittanceApiTest
- DevelopmentUserSeeder.php

## God Nodes (most connected - your core abstractions)
1. `Order` - 142 edges
2. `User` - 112 edges
3. `getUserFacingApiMessage()` - 103 edges
4. `Button` - 86 edges
5. `Station` - 78 edges
6. `Item` - 76 edges
7. `Alert()` - 74 edges
8. `StationAccessService` - 72 edges
9. `TestCase` - 66 edges
10. `Modal()` - 66 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ItemController.php → backend/app/Models/Item.php
- `{closure#9}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ItemController.php → backend/app/Models/Item.php
- `{closure#8}()` --references--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/PriceController.php → backend/app/Models/Item.php
- `{closure#22}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ProductionController.php → backend/app/Models/Item.php
- `fixture()` --references--> `Item`  [EXTRACTED]
  backend/tests/Support/financial-concurrency.php → backend/app/Models/Item.php

## Import Cycles
- None detected.

## Communities (149 total, 83 thin omitted)

### Community 0 - ".uppercase"
Cohesion: 0.19
Nodes (3): {closure#2}(), {closure#3}(), NormalizeItems

### Community 2 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.04
Nodes (14): CreditPayment, OrderItemVoid, Production, ProductionItem, Refund, RefundItem, RefundPayout, Spoilage (+6 more)

### Community 3 - "ProductionsPage.tsx"
Cohesion: 0.05
Nodes (64): Input, InputProps, Label(), LabelProps, LoginPage(), ItemFieldErrors, ItemForm(), Props (+56 more)

### Community 6 - "ProductionApiTest"
Cohesion: 0.12
Nodes (5): {closure#10}(), {closure#10}(), {closure#9}(), ProductionApiTest, SpoilageApiTest

### Community 7 - "composer.json"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, dev-master, config (+38 more)

### Community 8 - "preload.ts"
Cohesion: 0.10
Nodes (32): AppInfo, registerAppIpc(), CashDrawerResult, openCashDrawer(), registerCashDrawerIpc(), APP_GET_INFO, APP_OPEN_MENU, CASH_DRAWER_OPEN (+24 more)

### Community 11 - "Item"
Cohesion: 0.06
Nodes (10): {closure#4}(), {closure#7}(), InventoryMovement, {closure#1}(), {closure#2}(), Item, StationItem, {closure#1}() (+2 more)

### Community 12 - "registerPrintingIpc"
Cohesion: 0.29
Nodes (10): decimal(), escapeHtml(), parseReceipt(), party(), printDocument(), printText(), registerPrintingIpc(), registerReport() (+2 more)

### Community 13 - "apiClient.ts"
Cohesion: 0.06
Nodes (45): OrderVoidActions(), submit(), Selection, Target, PricesPage(), activate(), onItemKeyDown(), save() (+37 more)

### Community 14 - "TestCase"
Cohesion: 0.05
Nodes (11): Price, TaxSetting, AccountingCreditApiTest, HealthEndpointTest, ManagementStatusSortApiTest, ManagerAuthorityVerificationApiTest, {closure#1}(), {closure#2}() (+3 more)

### Community 15 - "Button"
Cohesion: 0.07
Nodes (47): AlertProps, toneIcons, LoadingStateProps, ToastContext, ToastContextValue, ToastItem, ToastTone, toneIcons (+39 more)

### Community 17 - "CreditMonitoringController.php"
Cohesion: 0.09
Nodes (4): {closure#1}(), {closure#13}(), CreditMonitoringController, CreditMonitoringResource

### Community 18 - "notificationService.ts"
Cohesion: 0.24
Nodes (16): AppHeader(), updateReadState(), productionStatusLabel(), updateReadState(), printReceipt(), getAuthToken(), invalidNotifications(), isCount() (+8 more)

### Community 21 - "Order"
Cohesion: 0.07
Nodes (13): {closure#1}(), {closure#10}(), {closure#14}(), {closure#20}(), {closure#22}(), {closure#27}(), {closure#30}(), {closure#33}() (+5 more)

### Community 22 - "UserController.php"
Cohesion: 0.08
Nodes (9): AuthController, {closure#1}(), {closure#10}(), {closure#8}(), {closure#9}(), UserController, StoreUserRequest, UpdateUserRequest (+1 more)

### Community 23 - "OrderDetailResource"
Cohesion: 0.09
Nodes (5): OrderVoidController, VoidOrderItemRequest, VoidOrderItemsRequest, VoidOrderRequest, OrderDetailResource

### Community 25 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.06
Nodes (10): AccountingDashboardController, {closure#1}(), {closure#11}(), {closure#1}(), DailyReadingController, {closure#1}(), {closure#3}(), SalesReportController (+2 more)

### Community 26 - "RefundDraftDialog.tsx"
Cohesion: 0.08
Nodes (42): Props, RefundDraftDialog(), confirmHandover(), submit(), pendingPayouts, pendingRefunds, RefundPayoutBadge(), cents() (+34 more)

### Community 28 - "Button"
Cohesion: 0.09
Nodes (39): LoadingState(), activeDialog(), isAvailable(), Modal(), Button, Pagination(), SearchField(), CustomerSelector() (+31 more)

### Community 30 - "Illuminate\Http\JsonResponse"
Cohesion: 0.09
Nodes (11): OperationalNotificationController, PriceController, {closure#15}(), {closure#16}(), {closure#18}(), {closure#19}(), {closure#20}(), ProductionController (+3 more)

### Community 31 - "dailyReadingDocument.ts"
Cohesion: 0.16
Nodes (17): asRecord(), categories, cents(), dailyReadingDocument(), rowHtml(), displayAmount(), escapeHtml(), isDate() (+9 more)

### Community 32 - "OrderItem"
Cohesion: 0.13
Nodes (8): OrderItem, User, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), OrderVoidService

### Community 33 - "Illuminate\Http\Resources\Json\JsonResource"
Cohesion: 0.08
Nodes (8): OrderController, OrderHistoryResource, OrderResource, PosItemResource, PosStationInventoryResource, PriceResource, ProductionResource, SaleRemittanceResource

### Community 34 - "printing-ipc.test.mjs"
Cohesion: 0.15
Nodes (7): module, payload, eligible, module, refund, summary, access

### Community 36 - "Order"
Cohesion: 0.14
Nodes (12): Order, {closure#12}(), {closure#16}(), {closure#17}(), {closure#19}(), {closure#24}(), {closure#26}(), {closure#32}() (+4 more)

### Community 40 - "package.json"
Cohesion: 0.13
Nodes (19): description, devDependencies, electron@^44.4.5, electron-vite@^3.1.0, @types/node@^22.15.0, @types/react@^19.1.0, @types/react-dom@^19.1.0, typescript@~5.8.3 (+11 more)

### Community 41 - "compilerOptions"
Cohesion: 0.11
Nodes (17): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, isolatedModules, jsx, lib, module (+9 more)

### Community 42 - "RefundResource.php"
Cohesion: 0.12
Nodes (5): EnsureUserHasRole, EnsureUserIsAdmin, {closure#1}(), {closure#2}(), {closure#3}()

### Community 46 - "UserRole"
Cohesion: 0.09
Nodes (9): UserRole, Accounting, Admin, Costing, EndUser, Manager, Production, {closure#8}() (+1 more)

### Community 47 - "CustomerController.php"
Cohesion: 0.13
Nodes (7): {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#9}(), CustomerController, CustomerResource

### Community 48 - "Station"
Cohesion: 0.08
Nodes (4): Customer, Station, DashboardApiTest, ReportExcelExportApiTest

### Community 49 - "OrdersPage.tsx"
Cohesion: 0.06
Nodes (69): Props, StockQuantity(), CashReceivedDialog(), CurrentOrderTable(), PaymentReceipt(), PosItemSearch(), add(), addFromSearch() (+61 more)

### Community 50 - "creditMonitoringDocument.ts"
Cohesion: 0.15
Nodes (16): businessDate, creditMonitoringDocument(), escape(), formatPeriod(), isDateFilter(), isDecimal(), isPrintRow(), manilaDateTime (+8 more)

### Community 51 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 52 - "EmployeesPage.tsx"
Cohesion: 0.10
Nodes (29): Select, SelectOption, SelectProps, EmployeeFieldErrors, EmployeeForm(), EmployeeFormProps, EmployeeTable(), EmployeeTableProps (+21 more)

### Community 53 - "CustomerManagementPage.tsx"
Cohesion: 0.18
Nodes (16): EMPTY, blank(), CustomerManagementPage(), open(), save(), toggle(), addCustomer(), loadCustomerList() (+8 more)

### Community 54 - "compilerOptions"
Cohesion: 0.15
Nodes (12): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, module, moduleResolution, noEmit, resolveJsonModule (+4 more)

### Community 58 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.14
Nodes (4): LoginRequest, ConfirmProductionRequest, StoreStationRequest, UpdateStationRequest

### Community 60 - "pagination.ts"
Cohesion: 0.24
Nodes (10): loadSpoilageOptions(), DateRangePaginationMeta, MatchingDateRange, SaleRemittanceList, SaleRemittanceRow, Spoilage, SpoilageItem, SpoilageList (+2 more)

### Community 61 - "ElectronAPI"
Cohesion: 0.14
Nodes (4): ElectronAPI, ImportMeta, ImportMetaEnv, Window

### Community 66 - "getUserFacingApiMessage"
Cohesion: 0.08
Nodes (60): CustomerSort, CustomerSortHeader(), DatePeriod, DatePeriodFilter(), Period, periods, resolveDatePeriod(), useDatePeriod() (+52 more)

### Community 71 - "CashierReportController.php"
Cohesion: 0.12
Nodes (5): CashierReportController, {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}()

### Community 72 - "AuthContext.tsx"
Cohesion: 0.17
Nodes (23): AlertTone, AuthContext, AuthNotice, AuthProvider(), bootstrap(), clearRefundIntents(), ApiError, extractLoginErrorMessage() (+15 more)

### Community 74 - "index.tsx"
Cohesion: 0.09
Nodes (24): ApplicationError(), useAuth(), ProtectedRoute(), CashierReportView(), formatManilaDate(), formatDay(), CashierHomePage(), CashierReportPage() (+16 more)

### Community 75 - "ItemController.php"
Cohesion: 0.11
Nodes (7): {closure#11}(), {closure#12}(), {closure#3}(), {closure#9}(), ItemController, PosItemController, ItemResource

### Community 78 - "StoreProductionRequest"
Cohesion: 0.14
Nodes (3): CheckoutOrderRequest, StoreProductionRequest, BatchLimitValidationTest

### Community 82 - "dependencies"
Cohesion: 0.22
Nodes (9): dependencies, jiggicons-react@^0.1.2, lucide-react@^1.48.0, react@^19.1.0, react-dom@^19.1.0, react-router-dom@^7.18.4, jiggicons-react, lucide-react (+1 more)

### Community 83 - "RefundPostingService"
Cohesion: 0.18
Nodes (3): {closure#1}(), {closure#2}(), RefundPostingService

### Community 84 - "OperationalNotificationController.php"
Cohesion: 0.16
Nodes (3): {closure#5}(), OperationalNotification, ManagerProductionCostingApiTest

### Community 85 - "main.tsx"
Cohesion: 0.32
Nodes (4): DesktopTitleBar(), menus, AppInfo, DesktopMenu

### Community 87 - "LoginSlideshow.tsx"
Cohesion: 0.22
Nodes (3): LoginSlide, LoginSlideshow(), SLIDES

### Community 88 - "navigation.ts"
Cohesion: 0.12
Nodes (19): AppSidebar(), SidebarGroup(), RoleRoute(), AppShell(), canAccessWorkspaceRoute(), getSidebarNavigation(), NavGroupKey, NavItem (+11 more)

### Community 93 - "SaleRemittanceController.php"
Cohesion: 0.12
Nodes (6): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}()

### Community 95 - "2026_12_12_000000_create_refund_table.php"
Cohesion: 0.33
Nodes (5): check(), {closure#1}(), {closure#2}(), {closure#3}(), up()

### Community 98 - "refundDocument.ts"
Cohesion: 0.32
Nodes (11): cents(), date(), decimal(), escape(), field(), manila, money(), object() (+3 more)

### Community 99 - "Controller"
Cohesion: 0.09
Nodes (8): {closure#1}(), CreditPaymentController, HealthController, {closure#1}(), PosCheckoutController, StationController, Controller, StationResource

### Community 101 - "assets.d.ts"
Cohesion: 0.40
Nodes (4): *.css, *.jpg, *.png, *.webp

### Community 110 - "cashierReportDocument"
Cohesion: 0.18
Nodes (15): cashierReportDocument(), escape(), isDate(), isDecimal(), isText(), record(), manilaDate, manilaReportDate (+7 more)

### Community 112 - "App.tsx"
Cohesion: 0.50
Nodes (4): App(), router, ToastProvider(), appRoutes

### Community 119 - "StationAccessService"
Cohesion: 0.11
Nodes (5): RefundController, SpoilageController, RefundResource, SpoilageResource, StationAccessService

### Community 120 - "electron.vite.config.ts"
Cohesion: 0.25
Nodes (3): apiConnectionPolicy(), vite@^6.3.0, vite

### Community 122 - "formatPrice"
Cohesion: 0.16
Nodes (15): Alert(), Kpi, KpiCard(), confirm(), PaymentPanel(), PendingCashRefundNotice(), Props, moneyToCents() (+7 more)

### Community 127 - "TaxStatus"
Cohesion: 0.50
Nodes (3): TaxStatus, NonVat, VatRegistered

### Community 130 - "getUserFacingApiMessage"
Cohesion: 0.13
Nodes (18): SidebarProfileMenu(), saveProfile(), view(), run(), currentManilaDateTimeLocal(), canRecordPayment(), CreditMonitoringPage(), openPayment() (+10 more)

### Community 131 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, postinstall, preview, typecheck

### Community 143 - "cashierReportService.ts"
Cohesion: 0.31
Nodes (7): CashierReportFilters, loadCashierReport(), parameters(), CashierReportData, CashierReportGroup, CashierReportItem, CashierReportPeriod

## Knowledge Gaps
- **8 isolated node(s):** `NonVat`, `VatRegistered`, `Accounting`, `Admin`, `Costing` (+3 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 919 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **83 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Order` connect `Order` to `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Item`, `TestCase`, `SpoilageController.php`, `CreditMonitoringController.php`, `RefundEligibilityService.php`, `RefundFoundationTest.php`, `Order`, `OrderDetailResource`, `RefundFoundationTest`, `Illuminate\Database\Eloquent\Builder`, `CashierReportApiTest`, `SaleRemittanceApiTest`, `OrderItem`, `Illuminate\Http\Resources\Json\JsonResource`, `RefundResource.php`, `DailyReadingApiTest`, `SalesReportApiTest`, `CustomerController.php`, `Station`, `OrTransactionApiTest`, `DashboardController.php`, `CustomerCreditMonitoringApiTest`, `CashierReportController.php`, `AccountingStationScopeApiTest`, `RefundPostingService`, `.preview`, `SaleRemittanceController.php`, `OrderHistoryApiTest`, `Controller`, `Order.php`, `StationAccessService`, `ManagerStationScopeApiTest`?**
  _High betweenness centrality (0.055) - this node is a cross-community bridge._
- **What connects `NonVat`, `VatRegistered`, `Accounting` to the rest of the system?**
  _8 weakly-connected nodes found - possible missing edges._
- **Should `UserManagementApiTest` be split into smaller, more focused modules?**
  _Cohesion score 0.09090909090909091 - nodes in this community are weakly interconnected._
- **Why does `User` connect `OrderItem` to `Illuminate\Database\Eloquent\Relations\BelongsTo`, `ProductionApiTest`, `Item`, `TestCase`, `SpoilageController.php`, `RefundEligibilityService.php`, `RefundFoundationTest.php`, `Order`, `UserController.php`, `RefundFoundationTest`, `CashierReportApiTest`, `Illuminate\Http\JsonResponse`, `Order`, `DailyReadingApiTest`, `SalesReportApiTest`, `ProductionController.php`, `UserRole`, `Station`, `OrTransactionApiTest`, `DashboardController.php`, `CustomerCreditMonitoringApiTest`, `UserFactory.php`, `CashierReportController.php`, `AccountingStationScopeApiTest`, `RefundPostingService`, `OperationalNotificationController.php`, `OrderHistoryApiTest`, `Controller`, `StationAccessService`, `ManagerStationScopeApiTest`?**
  _High betweenness centrality (0.046) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Relations\BelongsTo` be split into smaller, more focused modules?**
  _Cohesion score 0.044684684684684686 - nodes in this community are weakly interconnected._
- **Why does `Station` connect `Station` to `Illuminate\Database\Eloquent\Relations\BelongsTo`, `ProductionApiTest`, `Item`, `TestCase`, `SpoilageController.php`, `CreditMonitoringController.php`, `RefundFoundationTest.php`, `Order`, `UserController.php`, `Illuminate\Database\Eloquent\Builder`, `CashierReportApiTest`, `OrderItem`, `DailyReadingApiTest`, `SalesReportApiTest`, `ProductionController.php`, `UserRole`, `OrTransactionApiTest`, `DashboardController.php`, `PriceManagementApiTest`, `CustomerCreditMonitoringApiTest`, `CashierReportController.php`, `AccountingStationScopeApiTest`, `OperationalNotificationController.php`, `OrderHistoryApiTest`, `Controller`, `StationItemApiTest`, `ManagerStationScopeApiTest`?**
  _High betweenness centrality (0.035) - this node is a cross-community bridge._
- **Should `ProductionsPage.tsx` be split into smaller, more focused modules?**
  _Cohesion score 0.052507836990595615 - nodes in this community are weakly interconnected._