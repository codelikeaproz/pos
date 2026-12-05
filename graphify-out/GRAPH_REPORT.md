# Graph Report - POS  (2026-12-05)

## Corpus Check
- 347 files · ~169,878 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 18, .ico 3, .example 2)

## Summary
- 2216 nodes · 6211 edges · 145 communities (62 shown, 83 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 91 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `e78f9ff6`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- getUserFacingApiMessage
- ProductApprovalApiTest
- Illuminate\Database\Eloquent\Relations\BelongsTo
- getUserFacingApiMessage
- OrdersPage.tsx
- PosCheckoutApiTest
- AppHeader.tsx
- composer.json
- preload.ts
- OrderDetailResource
- StationItemController.php
- Controller
- printing.ts
- CashierReportController.php
- StationItem
- SaleRemittancesPage.tsx
- bootstrap/app.php
- UserFactory.php
- SpoilageController.php
- StationsPage.tsx
- UserRole
- financial-concurrency.php
- StoreCustomerRequest
- ItemController.php
- index.tsx
- Alert
- SalesReportController.php
- Customer
- UserManagementApiTest
- navigation.ts
- ProductionController.php
- dailyReadingDocument.ts
- OrderItem
- printing-ipc.test.mjs
- AuthContext.tsx
- financial-concurrency.php
- Illuminate\Support\Facades\Schema
- CreditMonitoringPage.tsx
- Illuminate\Database\Migrations\Migration
- package.json
- compilerOptions
- Illuminate\Database\Seeder
- AuthApiTest
- EmployeeForm.tsx
- AccountingStationScopeApiTest
- EmployeesPage.tsx
- CustomerController.php
- Illuminate\Http\JsonResponse
- Illuminate\Validation\Rule
- CheckoutOrderRequest
- Illuminate\Database\Schema\Blueprint
- apiClient.ts
- DashboardController.php
- compilerOptions
- StoreProductionRequest
- Item
- UpdateTaxSettingRequest
- PosTransactionControlsApiTest
- TestCase
- DailyReadingApiTest
- ElectronAPI
- UpdateItemRequest.php
- CustomerCreditMonitoringApiTest
- AccountingCreditApiTest
- ManagerUserManagementApiTest
- User
- Props
- AppServiceProvider.php
- dailyReading.ts
- cashierReportService.ts
- CustomerManagementPage.tsx
- UserController.php
- SchemaReconciliationTest
- Modal
- ReportExportService
- apiRequest
- PriceManagementApiTest
- 0001_01_01_000001_create_cache_table.php
- ElectronAPI
- 2026_09_27_060000_create_order_items_table.php
- Illuminate\Http\Request
- StoreItemRequest
- StoreSaleRemittanceRequest
- AuthContextValue
- StoreStationRequest
- LoginSlideshow.tsx
- UpdateStationRequest
- 2026_09_27_020000_create_items_table.php
- StoreStationItemRequest
- 2026_09_27_045000_create_customers_table.php
- TableProps
- 2026_09_30_000000_create_prices_table.php
- 2026_09_30_010000_create_inventory_movements_table.php
- Illuminate\Foundation\Http\FormRequest
- App.tsx
- Illuminate\Database\Eloquent\Builder
- CashierReportApiTest
- StoreCreditPaymentRequest
- assets.d.ts
- Props
- 2026_09_30_020000_create_item_deliveries_table.php
- Panel.tsx
- Props
- Props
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
- electron.vite.config.ts
- StationTableProps
- SpoilagesPage.tsx
- UpdateStationItemRequest
- SidebarProfileMenuProps
- ManagerStationScopeApiTest
- StationItemApiTest
- SaleRemittanceApiTest
- ReportExcelExportApiTest
- priceService.ts
- EnsureUserIsAdmin.php
- tsconfig.json
- spoilageService.ts
- dependencies
- TaxSettingController.php
- EmployeeTableProps
- scripts
- TaxStatus

## God Nodes (most connected - your core abstractions)
1. `getUserFacingApiMessage()` - 90 edges
2. `Button` - 75 edges
3. `Order` - 66 edges
4. `apiRequest()` - 65 edges
5. `Alert()` - 63 edges
6. `User` - 59 edges
7. `Modal()` - 57 edges
8. `OrdersPage()` - 53 edges
9. `react` - 52 edges
10. `Item` - 51 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ItemController.php → backend/app/Models/Item.php
- `{closure#9}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ItemController.php → backend/app/Models/Item.php
- `{closure#21}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ProductionController.php → backend/app/Models/Item.php
- `saveProfile()` --calls--> `getUserFacingApiMessage()`  [EXTRACTED]
  frontend/src/components/layout/SidebarProfileMenu.tsx → frontend/src/services/apiClient.ts
- `run()` --calls--> `getUserFacingApiMessage()`  [EXTRACTED]
  frontend/src/features/production/ProductionReviewAction.tsx → frontend/src/services/apiClient.ts

## Import Cycles
- None detected.

## Communities (145 total, 83 thin omitted)

### Community 0 - "getUserFacingApiMessage"
Cohesion: 0.13
Nodes (24): LoadingState(), ProtectedRoute(), PosTransactionsDialog(), back(), close(), view(), AccountingDashboardPage(), DailyReadingPage() (+16 more)

### Community 2 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.06
Nodes (9): {closure#3}(), CreditPayment, OperationalNotification, {closure#1}(), OrderItemVoid, ProductionItem, Spoilage, SpoilageItem (+1 more)

### Community 3 - "getUserFacingApiMessage"
Cohesion: 0.07
Nodes (51): ItemFieldErrors, ItemForm(), Props, ProductionReviewAction(), run(), fieldErrorsFrom(), ItemsPage(), approve() (+43 more)

### Community 4 - "OrdersPage.tsx"
Cohesion: 0.06
Nodes (66): Props, StockQuantity(), CashReceivedDialog(), confirm(), CurrentOrderTable(), PaymentPanel(), Props, PaymentReceipt() (+58 more)

### Community 6 - "AppHeader.tsx"
Cohesion: 0.12
Nodes (25): AppHeader(), openProduction(), EMPTY_NOTIFICATIONS, productionStatusLabel(), SidebarProfileMenu(), saveProfile(), Badge(), BadgeProps (+17 more)

### Community 7 - "composer.json"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, dev-master, config (+38 more)

### Community 8 - "preload.ts"
Cohesion: 0.14
Nodes (16): AppInfo, registerAppIpc(), CashDrawerResult, openCashDrawer(), registerCashDrawerIpc(), APP_GET_INFO, AppIpcChannel, CASH_DRAWER_OPEN (+8 more)

### Community 9 - "OrderDetailResource"
Cohesion: 0.08
Nodes (9): OrderVoidController, {closure#11}(), {closure#12}(), {closure#13}(), VoidOrderItemRequest, VoidOrderItemsRequest, VoidOrderRequest, OrderDetailResource (+1 more)

### Community 10 - "StationItemController.php"
Cohesion: 0.15
Nodes (3): {closure#6}(), StationItemController, StationItemResource

### Community 11 - "Controller"
Cohesion: 0.08
Nodes (7): DailyReadingController, HealthController, OperationalNotificationController, PosItemController, StationController, Controller, StationResource

### Community 12 - "printing.ts"
Cohesion: 0.19
Nodes (18): center(), decimal(), escapeHtml(), formatPrintReceipt(), line(), money(), parseReceipt(), party() (+10 more)

### Community 13 - "CashierReportController.php"
Cohesion: 0.18
Nodes (3): CashierReportController, {closure#6}(), {closure#7}()

### Community 14 - "StationItem"
Cohesion: 0.08
Nodes (3): InventoryMovement, Price, StationItem

### Community 15 - "SaleRemittancesPage.tsx"
Cohesion: 0.13
Nodes (19): StatusSort, StatusSortHeader(), EMPTY, EMPTY_OPTIONS, money, PricesPage(), activate(), save() (+11 more)

### Community 16 - "bootstrap/app.php"
Cohesion: 0.24
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}()

### Community 18 - "SpoilageController.php"
Cohesion: 0.07
Nodes (6): {closure#1}(), PosCheckoutController, SpoilageController, OrderResource, SpoilageResource, OfficialReceiptNumberService

### Community 19 - "StationsPage.tsx"
Cohesion: 0.14
Nodes (20): StationFieldErrors, StationForm(), StationFormProps, StationTable(), EMPTY_LIST, fieldErrorsFrom(), FormDialog, StationsPage() (+12 more)

### Community 20 - "UserRole"
Cohesion: 0.16
Nodes (8): UserRole, Accounting, Admin, Costing, EndUser, Manager, Production, RoleStationArchitectureApiTest

### Community 21 - "financial-concurrency.php"
Cohesion: 0.12
Nodes (3): DashboardApiTest, ManagementStatusSortApiTest, TaxSettingApiTest

### Community 23 - "ItemController.php"
Cohesion: 0.08
Nodes (7): {closure#11}(), {closure#12}(), {closure#3}(), {closure#9}(), ItemController, {closure#8}(), ItemResource

### Community 24 - "index.tsx"
Cohesion: 0.16
Nodes (15): AlertTone, AppSidebar(), AuthContext, AuthNotice, useAuth(), RoleRoute(), AppShell(), iconSizeNav (+7 more)

### Community 25 - "Alert"
Cohesion: 0.08
Nodes (38): Alert(), AlertProps, toneIcons, CustomerSort, Input, InputProps, Label(), LabelProps (+30 more)

### Community 29 - "navigation.ts"
Cohesion: 0.29
Nodes (6): NavGroupKey, navGroupLabels, navGroupOrder, NavItem, navItems, otherPages

### Community 30 - "ProductionController.php"
Cohesion: 0.06
Nodes (10): {closure#1}(), {closure#15}(), {closure#16}(), {closure#18}(), {closure#19}(), {closure#21}(), ProductionController, ProductionResource (+2 more)

### Community 31 - "dailyReadingDocument.ts"
Cohesion: 0.28
Nodes (11): asRecord(), categories, cents(), dailyReadingDocument(), rowHtml(), displayAmount(), escapeHtml(), isDate() (+3 more)

### Community 32 - "OrderItem"
Cohesion: 0.20
Nodes (7): OrderItem, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), OrderVoidService

### Community 35 - "AuthContext.tsx"
Cohesion: 0.22
Nodes (16): AuthProvider(), bootstrap(), extractLoginErrorMessage(), fetchCurrentUser(), isCurrentUser(), login(), logout(), updateProfile() (+8 more)

### Community 36 - "financial-concurrency.php"
Cohesion: 0.17
Nodes (8): {closure#5}(), {closure#6}(), {closure#8}(), fixture(), job(), pendingProduction(), race(), verify()

### Community 38 - "CreditMonitoringPage.tsx"
Cohesion: 0.26
Nodes (12): CustomerSortHeader(), currentManilaDateTimeLocal(), CreditMonitoringPage(), openPayment(), submitPayment(), EMPTY, money, loadCreditMonitoring() (+4 more)

### Community 40 - "package.json"
Cohesion: 0.16
Nodes (15): description, devDependencies, electron@^44.4.5, @types/node@^22.15.0, @types/react@^19.1.0, @types/react-dom@^19.1.0, typescript@~5.8.3, main (+7 more)

### Community 41 - "compilerOptions"
Cohesion: 0.11
Nodes (17): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, isolatedModules, jsx, lib, module (+9 more)

### Community 43 - "AuthApiTest"
Cohesion: 0.06
Nodes (4): AuthApiTest, ItemManagementApiTest, OrderHistoryApiTest, PosItemApiTest

### Community 44 - "EmployeeForm.tsx"
Cohesion: 0.20
Nodes (12): EmployeeFieldErrors, EmployeeFormProps, ROLES, loadEmployeeOptions(), PaginatedUsersResponse, UserResponse, UserRole, UserSex (+4 more)

### Community 46 - "EmployeesPage.tsx"
Cohesion: 0.09
Nodes (23): ToastContext, ToastContextValue, ToastItem, ToastTone, toneIcons, useToast(), OrderVoidActions(), submit() (+15 more)

### Community 48 - "Illuminate\Http\JsonResponse"
Cohesion: 0.16
Nodes (5): {closure#1}(), CreditPaymentController, OrderController, CreditMonitoringResource, StationAccessService

### Community 49 - "Illuminate\Validation\Rule"
Cohesion: 0.16
Nodes (3): UpdateProfileRequest, StoreUserRequest, UpdateUserRequest

### Community 51 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 52 - "apiClient.ts"
Cohesion: 0.24
Nodes (11): ApiError, ApiErrorKind, ApiRequestOptions, downloadApiFile(), getApiBaseUrl(), messageForHttpStatus(), validationErrorsFrom(), AUTH_SESSION_INVALIDATED_EVENT (+3 more)

### Community 53 - "DashboardController.php"
Cohesion: 0.06
Nodes (5): AccountingDashboardController, CreditMonitoringController, {closure#4}(), DashboardController, SaleRemittanceController

### Community 54 - "compilerOptions"
Cohesion: 0.15
Nodes (12): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, module, moduleResolution, noEmit, resolveJsonModule (+4 more)

### Community 55 - "StoreProductionRequest"
Cohesion: 0.14
Nodes (3): StoreProductionRequest, StoreSpoilageRequest, BatchLimitValidationTest

### Community 56 - "Item"
Cohesion: 0.16
Nodes (5): {closure#10}(), {closure#10}(), {closure#9}(), Item, SpoilageApiTest

### Community 59 - "TestCase"
Cohesion: 0.12
Nodes (3): HealthEndpointTest, StationManagementApiTest, TestCase

### Community 61 - "ElectronAPI"
Cohesion: 0.18
Nodes (5): AppInfo, ElectronAPI, ImportMeta, ImportMetaEnv, Window

### Community 66 - "User"
Cohesion: 0.11
Nodes (3): {closure#9}(), Station, User

### Community 69 - "dailyReading.ts"
Cohesion: 0.33
Nodes (5): DailyReading, DailyReadingPrintData, ReadingRow, ReadingStation, ReadingTotal

### Community 70 - "cashierReportService.ts"
Cohesion: 0.31
Nodes (7): CashierReportFilters, loadCashierReport(), parameters(), CashierReportData, CashierReportGroup, CashierReportItem, CashierReportPeriod

### Community 71 - "CustomerManagementPage.tsx"
Cohesion: 0.17
Nodes (19): AdminPageSize, Pagination(), SearchField(), CustomerSelector(), EMPTY, blank(), CustomerManagementPage(), open() (+11 more)

### Community 75 - "Modal"
Cohesion: 0.12
Nodes (18): Modal(), CashierReportDialog(), CashierReportView(), CashierTables(), EMPTY_FILTERS, itemColumns, formatManilaDate(), CashierReportPage() (+10 more)

### Community 77 - "apiRequest"
Cohesion: 0.13
Nodes (16): AccountingSummary, loadAccountingDashboard(), apiRequest(), currentPricesFrom(), currentStockFrom(), DashboardData, loadDashboard(), deleteItem() (+8 more)

### Community 82 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (9): AuthController, PriceController, UserController, OrderHistoryResource, PosItemResource, PosStationInventoryResource, PriceResource, SaleRemittanceResource (+1 more)

### Community 95 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.18
Nodes (3): LoginRequest, ConfirmProductionRequest, StorePriceRequest

### Community 96 - "App.tsx"
Cohesion: 0.38
Nodes (4): App(), router, ToastProvider(), appRoutes

### Community 101 - "assets.d.ts"
Cohesion: 0.40
Nodes (4): *.css, *.jpg, *.png, *.webp

### Community 110 - "cashierReportDocument"
Cohesion: 0.52
Nodes (6): cashierReportDocument(), escape(), isDate(), isDecimal(), isText(), record()

### Community 119 - "electron.vite.config.ts"
Cohesion: 0.18
Nodes (7): apiConnectionPolicy(), electron-vite@^3.1.0, vite@^6.3.0, @vitejs/plugin-react@^4.5.0, electron-vite, vite, @vitejs/plugin-react

### Community 122 - "SpoilagesPage.tsx"
Cohesion: 0.10
Nodes (33): LoadingStateProps, ModalProps, ButtonProps, ButtonVariant, Table(), TableColumn, OrderDetailView(), formatManilaLongDateTime() (+25 more)

### Community 130 - "priceService.ts"
Cohesion: 0.31
Nodes (7): loadPriceItemOptions(), PaginatedPrices, PriceItemOption, PriceList, PriceOptions, PriceRecord, PriceStationOption

### Community 139 - "spoilageService.ts"
Cohesion: 0.36
Nodes (6): loadSpoilageOptions(), Spoilage, SpoilageItem, SpoilageList, SpoilageOption, SpoilageOptions

### Community 140 - "dependencies"
Cohesion: 0.29
Nodes (7): dependencies, lucide-react@^1.48.0, react@^19.1.0, react-dom@^19.1.0, react-router-dom@^7.18.4, lucide-react, react-dom

### Community 143 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, postinstall, preview, typecheck

### Community 144 - "TaxStatus"
Cohesion: 0.50
Nodes (3): TaxStatus, NonVat, VatRegistered

## Knowledge Gaps
- **8 isolated node(s):** `NonVat`, `VatRegistered`, `Accounting`, `Admin`, `Costing` (+3 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 739 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **83 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Order` connect `OrderDetailResource` to `SaleRemittanceApiTest`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Controller`, `CashierReportController.php`, `StationItem`, `SpoilageController.php`, `UserRole`, `financial-concurrency.php`, `Customer`, `OrderItem`, `AuthApiTest`, `AccountingStationScopeApiTest`, `CustomerController.php`, `Illuminate\Http\JsonResponse`, `DashboardController.php`, `TestCase`, `DailyReadingApiTest`, `AccountingCreditApiTest`, `User`, `UserRole`, `Illuminate\Database\Eloquent\Builder`, `CashierReportApiTest`?**
  _High betweenness centrality (0.035) - this node is a cross-community bridge._
- **What connects `NonVat`, `VatRegistered`, `Accounting` to the rest of the system?**
  _8 weakly-connected nodes found - possible missing edges._
- **Should `getUserFacingApiMessage` be split into smaller, more focused modules?**
  _Cohesion score 0.12962962962962962 - nodes in this community are weakly interconnected._
- **Why does `Station` connect `User` to `ProductApprovalApiTest`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `StationItemController.php`, `Controller`, `CashierReportController.php`, `StationItem`, `SpoilageController.php`, `UserRole`, `financial-concurrency.php`, `Customer`, `ProductionController.php`, `OrderItem`, `Illuminate\Database\Seeder`, `AuthApiTest`, `Item`, `TestCase`, `DailyReadingApiTest`, `AccountingCreditApiTest`, `PriceManagementApiTest`, `CashierReportApiTest`, `StationItemApiTest`?**
  _High betweenness centrality (0.028) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Relations\BelongsTo` be split into smaller, more focused modules?**
  _Cohesion score 0.06285714285714286 - nodes in this community are weakly interconnected._
- **Why does `react` connect `Alert` to `App.tsx`, `getUserFacingApiMessage`, `getUserFacingApiMessage`, `OrdersPage.tsx`, `AppHeader.tsx`, `CustomerManagementPage.tsx`, `package.json`, `Panel.tsx`, `CreditMonitoringPage.tsx`, `Modal`, `dependencies`, `EmployeeForm.tsx`, `EmployeesPage.tsx`, `SaleRemittancesPage.tsx`, `StationsPage.tsx`, `LoginSlideshow.tsx`, `index.tsx`, `SpoilagesPage.tsx`?**
  _High betweenness centrality (0.022) - this node is a cross-community bridge._
- **Should `getUserFacingApiMessage` be split into smaller, more focused modules?**
  _Cohesion score 0.06971153846153846 - nodes in this community are weakly interconnected._