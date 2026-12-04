# Graph Report - POS  (2026-12-05)

## Corpus Check
- 346 files · ~164,025 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 18, .ico 3, .example 2)

## Summary
- 2196 nodes · 6153 edges · 142 communities (56 shown, 86 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 87 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `ed4b7aef`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Button
- ProductApprovalApiTest
- Illuminate\Database\Eloquent\Relations\BelongsTo
- getUserFacingApiMessage
- OrdersPage
- Pagination
- AppHeader.tsx
- composer.json
- preload.ts
- OrderDetailResource
- Illuminate\Http\Request
- .update
- printing.ts
- CreditMonitoringController.php
- EmployeeForm.tsx
- CustomerManagementPage.tsx
- ItemController.php
- User
- SpoilageController.php
- StationsPage.tsx
- CashierReportController.php
- financial-concurrency.php
- StoreCustomerRequest
- PosCheckoutApiTest
- UserFactory.php
- Button
- StationItemController.php
- TestCase
- UserManagementApiTest
- index.tsx
- ProductionController.php
- dailyReadingDocument.ts
- OrderItem
- Illuminate\Http\Resources\Json\JsonResource
- printing-ipc.test.mjs
- AuthContext.tsx
- TaxStatus
- Illuminate\Support\Facades\Schema
- SalesReportController.php
- Illuminate\Database\Migrations\Migration
- package.json
- compilerOptions
- bootstrap/app.php
- AuthApiTest
- ItemManagementApiTest
- OrderVoidActions.tsx
- SpoilageApiTest
- CustomerController.php
- navigation.ts
- Illuminate\Validation\Rule
- CashierReportApiTest
- Illuminate\Database\Schema\Blueprint
- PosItemApiTest
- SaleRemittanceController.php
- compilerOptions
- StoreProductionRequest
- ProductionApiTest
- Customer
- OrderHistoryApiTest
- PriceController.php
- DailyReadingApiTest
- ElectronAPI
- ManagerStationScopeApiTest
- CustomerCreditMonitoringApiTest
- LoadingState
- ManagerUserManagementApiTest
- Station
- Props
- AppServiceProvider.php
- CreditMonitoringPage.tsx
- cashierReportService.ts
- PosTransactionControlsApiTest
- SchemaReconciliationTest
- Illuminate\Database\Seeder
- SpoilagesPage.tsx
- ReportExportService
- App.tsx
- 0001_01_01_000001_create_cache_table.php
- ElectronAPI
- 2026_09_27_060000_create_order_items_table.php
- UserController.php
- EmployeeFormProps
- AccountingCreditApiTest
- StoreCreditPaymentRequest
- LoginSlideshow.tsx
- CheckoutOrderRequest
- 2026_09_27_020000_create_items_table.php
- StoreStationItemRequest
- 2026_09_27_045000_create_customers_table.php
- TableProps
- 2026_09_30_000000_create_prices_table.php
- 2026_09_30_010000_create_inventory_movements_table.php
- Illuminate\Foundation\Http\FormRequest
- ConfirmProductionRequest
- StorePriceRequest
- StationManagementApiTest
- UpdateStationItemRequest
- assets.d.ts
- Props
- 2026_09_30_020000_create_item_deliveries_table.php
- Panel.tsx
- Props
- Props
- StationTableProps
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
- SalesReportApiTest
- Props
- SalesReportPage.tsx
- AuthContextValue
- apiRequest
- Illuminate\Database\Eloquent\Builder
- SidebarProfileMenuProps
- TaxStatus
- StationItemApiTest
- SaleRemittanceApiTest.php
- PriceManagementApiTest
- AccountingStationScopeApiTest
- ReportExcelExportApiTest
- tsconfig.json
- Props
- ToastContextValue
- EmployeeTableProps

## God Nodes (most connected - your core abstractions)
1. `getUserFacingApiMessage()` - 90 edges
2. `Button` - 75 edges
3. `User` - 74 edges
4. `Order` - 74 edges
5. `apiRequest()` - 65 edges
6. `Station` - 64 edges
7. `Alert()` - 61 edges
8. `TestCase` - 58 edges
9. `Modal()` - 57 edges
10. `Item` - 55 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ItemController.php → backend/app/Models/Item.php
- `{closure#9}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ItemController.php → backend/app/Models/Item.php
- `{closure#21}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ProductionController.php → backend/app/Models/Item.php
- `saveProfile()` --calls--> `getUserFacingApiMessage()`  [EXTRACTED]
  frontend/src/components/layout/SidebarProfileMenu.tsx → frontend/src/services/apiClient.ts
- `registerPrintingIpc()` --indirect_call--> `cashierReportDocument()`  [INFERRED]
  frontend/electron/ipc/printing.ts → frontend/electron/ipc/cashierReportDocument.ts

## Import Cycles
- None detected.

## Communities (142 total, 86 thin omitted)

### Community 0 - "Button"
Cohesion: 0.10
Nodes (29): Alert(), Modal(), SidebarProfileMenu(), saveProfile(), Button, Input, InputProps, Label() (+21 more)

### Community 2 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.07
Nodes (8): {closure#3}(), CreditPayment, InventoryMovement, OperationalNotification, OrderItemVoid, ProductionItem, Spoilage, SpoilageItem

### Community 3 - "getUserFacingApiMessage"
Cohesion: 0.07
Nodes (55): LabelProps, ItemFieldErrors, ItemForm(), Props, view(), ProductionReviewAction(), run(), EMPTY_LIST (+47 more)

### Community 4 - "OrdersPage"
Cohesion: 0.11
Nodes (35): CurrentOrderTable(), PosItemSearch(), add(), addFromSearch(), onSearchKeyDown(), addOneToQuantity(), cartTotalCents(), formatPosQuantity() (+27 more)

### Community 5 - "Pagination"
Cohesion: 0.14
Nodes (17): AdminPageSize, Pagination(), EMPTY_LIST, EMPTY_OPTIONS, StationInventoryPage(), EMPTY, assignItemToStation(), loadStationInventory() (+9 more)

### Community 6 - "AppHeader.tsx"
Cohesion: 0.24
Nodes (13): AppHeader(), openProduction(), EMPTY_NOTIFICATIONS, productionStatusLabel(), EMPTY, NotificationsPage(), updateReadState(), productionStatusLabel() (+5 more)

### Community 7 - "composer.json"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, dev-master, config (+38 more)

### Community 8 - "preload.ts"
Cohesion: 0.14
Nodes (16): AppInfo, registerAppIpc(), CashDrawerResult, openCashDrawer(), registerCashDrawerIpc(), APP_GET_INFO, AppIpcChannel, CASH_DRAWER_OPEN (+8 more)

### Community 9 - "OrderDetailResource"
Cohesion: 0.13
Nodes (5): OrderVoidController, VoidOrderItemRequest, VoidOrderItemsRequest, VoidOrderRequest, OrderDetailResource

### Community 10 - "Illuminate\Http\Request"
Cohesion: 0.11
Nodes (6): AuthController, OperationalNotificationController, OrderController, PosItemController, StationController, StationResource

### Community 12 - "printing.ts"
Cohesion: 0.19
Nodes (18): center(), decimal(), escapeHtml(), formatPrintReceipt(), line(), money(), parseReceipt(), party() (+10 more)

### Community 13 - "CreditMonitoringController.php"
Cohesion: 0.10
Nodes (10): AccountingDashboardController, CreditMonitoringController, {closure#1}(), CreditPaymentController, {closure#4}(), DashboardController, SpoilageController, CreditMonitoringResource (+2 more)

### Community 14 - "EmployeeForm.tsx"
Cohesion: 0.11
Nodes (26): Select, SelectOption, SelectProps, EmployeeFieldErrors, EmployeeForm(), ROLES, EmployeesPage(), handleSave() (+18 more)

### Community 15 - "CustomerManagementPage.tsx"
Cohesion: 0.19
Nodes (15): EMPTY, blank(), CustomerManagementPage(), open(), save(), toggle(), EMPTY, money (+7 more)

### Community 16 - "ItemController.php"
Cohesion: 0.13
Nodes (7): {closure#10}(), {closure#11}(), {closure#12}(), {closure#3}(), {closure#9}(), ItemController, ItemResource

### Community 17 - "User"
Cohesion: 0.11
Nodes (9): UserRole, Accounting, Admin, Costing, EndUser, Manager, Production, User (+1 more)

### Community 18 - "SpoilageController.php"
Cohesion: 0.11
Nodes (4): {closure#1}(), PosCheckoutController, {closure#9}(), OfficialReceiptNumberService

### Community 19 - "StationsPage.tsx"
Cohesion: 0.14
Nodes (20): StationFieldErrors, StationForm(), StationFormProps, StationTable(), EMPTY_LIST, fieldErrorsFrom(), FormDialog, StationsPage() (+12 more)

### Community 20 - "CashierReportController.php"
Cohesion: 0.10
Nodes (3): CashierReportController, {closure#6}(), {closure#7}()

### Community 21 - "financial-concurrency.php"
Cohesion: 0.10
Nodes (7): ManagementStatusSortApiTest, {closure#5}(), {closure#6}(), fixture(), job(), race(), verify()

### Community 25 - "Button"
Cohesion: 0.08
Nodes (57): AlertProps, toneIcons, LoadingStateProps, ModalProps, Badge(), BadgeProps, BadgeTone, ButtonProps (+49 more)

### Community 26 - "StationItemController.php"
Cohesion: 0.15
Nodes (3): {closure#6}(), StationItemController, StationItemResource

### Community 27 - "TestCase"
Cohesion: 0.06
Nodes (7): Item, Price, StationItem, TaxSetting, HealthEndpointTest, TaxSettingApiTest, TestCase

### Community 29 - "index.tsx"
Cohesion: 0.23
Nodes (11): AppSidebar(), useAuth(), PosRoute(), ProtectedRoute(), RoleRoute(), AppShell(), CashierHomePage(), CashierReportPage() (+3 more)

### Community 30 - "ProductionController.php"
Cohesion: 0.07
Nodes (8): {closure#1}(), {closure#15}(), {closure#16}(), {closure#18}(), {closure#19}(), {closure#21}(), ProductionController, Production

### Community 31 - "dailyReadingDocument.ts"
Cohesion: 0.25
Nodes (12): asRecord(), categories, cents(), dailyReadingDocument(), rowHtml(), displayAmount(), escapeHtml(), isDate() (+4 more)

### Community 32 - "OrderItem"
Cohesion: 0.12
Nodes (10): {closure#13}(), {closure#1}(), Order, OrderItem, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+2 more)

### Community 33 - "Illuminate\Http\Resources\Json\JsonResource"
Cohesion: 0.05
Nodes (6): OrderHistoryResource, OrderResource, PosItemResource, PosStationInventoryResource, ProductionResource, SaleRemittanceResource

### Community 35 - "AuthContext.tsx"
Cohesion: 0.14
Nodes (28): AlertTone, AuthContext, AuthNotice, AuthProvider(), bootstrap(), ApiError, downloadApiFile(), getApiBaseUrl() (+20 more)

### Community 36 - "TaxStatus"
Cohesion: 0.29
Nodes (3): {closure#1}(), TaxSettingController, UpdateTaxSettingRequest

### Community 38 - "SalesReportController.php"
Cohesion: 0.12
Nodes (4): DailyReadingController, HealthController, SalesReportController, Controller

### Community 40 - "package.json"
Cohesion: 0.07
Nodes (34): dependencies, lucide-react@^1.48.0, react@^19.1.0, react-dom@^19.1.0, react-router-dom@^7.18.4, description, devDependencies, electron@^44.4.5 (+26 more)

### Community 41 - "compilerOptions"
Cohesion: 0.11
Nodes (17): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, isolatedModules, jsx, lib, module (+9 more)

### Community 42 - "bootstrap/app.php"
Cohesion: 0.16
Nodes (6): EnsureUserHasRole, EnsureUserIsAdmin, {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}()

### Community 45 - "OrderVoidActions.tsx"
Cohesion: 0.13
Nodes (19): ToastContext, ToastItem, ToastTone, toneIcons, useToast(), OrderVoidActions(), submit(), Selection (+11 more)

### Community 46 - "SpoilageApiTest"
Cohesion: 0.25
Nodes (3): {closure#10}(), {closure#9}(), SpoilageApiTest

### Community 48 - "navigation.ts"
Cohesion: 0.18
Nodes (8): iconSizeNav, getNavGroupsForRole(), NavGroupKey, navGroupLabels, navGroupOrder, NavItem, navItems, otherPages

### Community 49 - "Illuminate\Validation\Rule"
Cohesion: 0.12
Nodes (4): UpdateProfileRequest, StoreUserRequest, UpdateItemRequest, UpdateUserRequest

### Community 51 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 54 - "compilerOptions"
Cohesion: 0.15
Nodes (12): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, module, moduleResolution, noEmit, resolveJsonModule (+4 more)

### Community 55 - "StoreProductionRequest"
Cohesion: 0.14
Nodes (3): StoreProductionRequest, StoreSpoilageRequest, BatchLimitValidationTest

### Community 57 - "Customer"
Cohesion: 0.14
Nodes (3): Customer, DashboardApiTest, OrTransactionApiTest

### Community 61 - "ElectronAPI"
Cohesion: 0.18
Nodes (5): AppInfo, ElectronAPI, ImportMeta, ImportMetaEnv, Window

### Community 64 - "LoadingState"
Cohesion: 0.17
Nodes (21): LoadingState(), SearchField(), Props, StockQuantity(), PosShortcutDirectory(), EMPTY, PosStationInventoryDialog(), StationInventoryTable() (+13 more)

### Community 69 - "CreditMonitoringPage.tsx"
Cohesion: 0.14
Nodes (17): currentManilaDateTimeLocal(), CreditMonitoringPage(), openPayment(), submitPayment(), columns, mondayOf(), Period, pesos (+9 more)

### Community 70 - "cashierReportService.ts"
Cohesion: 0.31
Nodes (7): CashierReportFilters, loadCashierReport(), parameters(), CashierReportData, CashierReportGroup, CashierReportItem, CashierReportPeriod

### Community 75 - "SpoilagesPage.tsx"
Cohesion: 0.17
Nodes (19): CartLine, EMPTY, NO_OPTIONS, SpoilagesPage(), confirm(), openForm(), submitForm(), view() (+11 more)

### Community 77 - "App.tsx"
Cohesion: 0.38
Nodes (4): App(), router, ToastProvider(), appRoutes

### Community 82 - "UserController.php"
Cohesion: 0.08
Nodes (7): PriceController, SaleRemittanceController, {closure#6}(), {closure#7}(), UserController, PriceResource, UserResource

### Community 87 - "LoginSlideshow.tsx"
Cohesion: 0.16
Nodes (4): LoginPage(), LoginSlide, LoginSlideshow(), SLIDES

### Community 95 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.15
Nodes (4): LoginRequest, StoreItemRequest, StoreSaleRemittanceRequest, StoreStationRequest

### Community 101 - "assets.d.ts"
Cohesion: 0.40
Nodes (4): *.css, *.jpg, *.png, *.webp

### Community 110 - "cashierReportDocument"
Cohesion: 0.52
Nodes (6): cashierReportDocument(), escape(), isDate(), isDecimal(), isText(), record()

### Community 120 - "SalesReportPage.tsx"
Cohesion: 0.29
Nodes (10): SalesReportPage(), exportExcel(), view(), exportSalesReport(), loadSalesReport(), loadSalesReportDetail(), SalesReportFilters, OrderParty (+2 more)

### Community 122 - "apiRequest"
Cohesion: 0.08
Nodes (36): StatusSort, AccountingDashboardPage(), money, EMPTY, EMPTY_OPTIONS, money, PricesPage(), activate() (+28 more)

### Community 126 - "TaxStatus"
Cohesion: 0.40
Nodes (3): TaxStatus, NonVat, VatRegistered

## Knowledge Gaps
- **8 isolated node(s):** `NonVat`, `VatRegistered`, `Accounting`, `Admin`, `Costing` (+3 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 737 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **86 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Order` connect `OrderItem` to `SaleRemittanceApiTest.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `AccountingStationScopeApiTest`, `ReportExcelExportApiTest`, `OrderDetailResource`, `Illuminate\Http\Request`, `CreditMonitoringController.php`, `User`, `SpoilageController.php`, `CashierReportController.php`, `TestCase`, `SalesReportController.php`, `CustomerController.php`, `CashierReportApiTest`, `Customer`, `OrderHistoryApiTest`, `DailyReadingApiTest`, `ManagerStationScopeApiTest`, `CustomerCreditMonitoringApiTest`, `Station`, `DashboardController.php`, `CreditMonitoringController.php`, `OrderController.php`, `SalesReportApiTest`?**
  _High betweenness centrality (0.034) - this node is a cross-community bridge._
- **What connects `NonVat`, `VatRegistered`, `Accounting` to the rest of the system?**
  _8 weakly-connected nodes found - possible missing edges._
- **Should `Button` be split into smaller, more focused modules?**
  _Cohesion score 0.09941944847605225 - nodes in this community are weakly interconnected._
- **Why does `react` connect `Button` to `Button`, `LoadingState`, `getUserFacingApiMessage`, `AuthContext.tsx`, `CreditMonitoringPage.tsx`, `AppHeader.tsx`, `Pagination`, `package.json`, `Panel.tsx`, `SpoilagesPage.tsx`, `OrderVoidActions.tsx`, `EmployeeForm.tsx`, `CustomerManagementPage.tsx`, `App.tsx`, `StationsPage.tsx`, `LoginSlideshow.tsx`, `SalesReportPage.tsx`, `apiRequest`?**
  _High betweenness centrality (0.030) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Relations\BelongsTo` be split into smaller, more focused modules?**
  _Cohesion score 0.06938020351526364 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `SaleRemittanceApiTest.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `AccountingStationScopeApiTest`, `ReportExcelExportApiTest`, `Illuminate\Http\Request`, `CreditMonitoringController.php`, `SpoilageController.php`, `CashierReportController.php`, `UserFactory.php`, `TestCase`, `ProductionController.php`, `OrderItem`, `CashierReportApiTest`, `ProductionApiTest`, `Customer`, `OrderHistoryApiTest`, `DailyReadingApiTest`, `ManagerStationScopeApiTest`, `CustomerCreditMonitoringApiTest`, `Station`, `DashboardController.php`, `UserController.php`, `SalesReportApiTest`, `Illuminate\Database\Eloquent\Builder`?**
  _High betweenness centrality (0.029) - this node is a cross-community bridge._
- **Should `getUserFacingApiMessage` be split into smaller, more focused modules?**
  _Cohesion score 0.0715962441314554 - nodes in this community are weakly interconnected._