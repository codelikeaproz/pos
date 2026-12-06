# Graph Report - POS  (2026-12-06)

## Corpus Check
- 347 files · ~172,674 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 18, .ico 3, .example 2)

## Summary
- 2221 nodes · 6224 edges · 141 communities (53 shown, 88 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 95 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `b1ffb55b`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Alert
- ProductApprovalApiTest
- Illuminate\Database\Eloquent\Relations\BelongsTo
- getUserFacingApiMessage
- OrdersPage.tsx
- PosCheckoutApiTest
- ProductionApiTest
- composer.json
- preload.ts
- OrderDetailResource
- StationItemController.php
- SaleRemittancesPage.tsx
- printing.ts
- UserFactory
- User
- Button
- bootstrap/app.php
- Item
- StationsPage.tsx
- UserRole
- financial-concurrency.php
- OrderDetailResource
- navigation.ts
- useAuth
- apiRequest
- SalesReportController.php
- CashierReportApiTest
- UserManagementApiTest
- ItemManagementApiTest
- ProductionController.php
- dailyReadingDocument.ts
- OrderItem
- Illuminate\Http\Request
- printing-ipc.test.mjs
- AuthContext.tsx
- Illuminate\Database\Eloquent\Model
- Illuminate\Support\Facades\Schema
- Controller
- Illuminate\Database\Migrations\Migration
- package.json
- compilerOptions
- PriceController.php
- AuthApiTest
- EmployeeForm.tsx
- AccountingStationScopeApiTest
- PricesPage.tsx
- CustomerController.php
- OrTransactionApiTest
- Illuminate\Validation\Rule
- index.tsx
- Illuminate\Database\Schema\Blueprint
- DashboardController.php
- compilerOptions
- StoreProductionRequest
- AuthApiTest.php
- PosItemApiTest
- PosTransactionControlsApiTest
- StationManagementApiTest
- DailyReadingApiTest
- ElectronAPI
- UpdateItemRequest.php
- CustomerCreditMonitoringApiTest
- AccountingCreditApiTest
- ManagerUserManagementApiTest
- EnsureUserIsAdmin.php
- Props
- AppServiceProvider.php
- OrderHistoryApiTest
- cashierReportService.ts
- getUserFacingApiMessage
- Illuminate\Http\JsonResponse
- SchemaReconciliationTest
- PosCheckoutController
- App.tsx
- ReportExportService
- Props
- PriceManagementApiTest
- 0001_01_01_000001_create_cache_table.php
- ElectronAPI
- 2026_09_27_060000_create_order_items_table.php
- Spoilage
- CreditPayment
- StoreSaleRemittanceRequest
- AuthContextValue
- CheckoutOrderRequest
- LoginSlideshow.tsx
- Production
- 2026_09_27_020000_create_items_table.php
- StoreStationItemRequest
- 2026_09_27_045000_create_customers_table.php
- TableProps
- 2026_09_30_000000_create_prices_table.php
- 2026_09_30_010000_create_inventory_movements_table.php
- Illuminate\Foundation\Http\FormRequest
- StoreItemRequest
- ReportExcelExportApiTest
- StorePriceRequest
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
- SpoilageItem
- StationTableProps
- SalesReportPage.tsx
- UpdateStationItemRequest
- SidebarProfileMenuProps
- ManagerStationScopeApiTest
- StationItemApiTest
- SaleRemittanceApiTest
- UpdateStationRequest
- tsconfig.json
- SpoilagesPage.tsx
- Props
- TaxSettingController.php
- EmployeeTableProps
- TaxStatus

## God Nodes (most connected - your core abstractions)
1. `getUserFacingApiMessage()` - 90 edges
2. `Button` - 75 edges
3. `Order` - 66 edges
4. `apiRequest()` - 64 edges
5. `Alert()` - 63 edges
6. `Modal()` - 57 edges
7. `User` - 54 edges
8. `OrdersPage()` - 53 edges
9. `react` - 52 edges
10. `LoadingState()` - 51 edges

## Surprising Connections (you probably didn't know these)
- `registerPrintingIpc()` --indirect_call--> `cashierReportDocument()`  [INFERRED]
  frontend/electron/ipc/printing.ts → frontend/electron/ipc/cashierReportDocument.ts
- `registerPrintingIpc()` --indirect_call--> `dailyReadingDocument()`  [INFERRED]
  frontend/electron/ipc/printing.ts → frontend/electron/ipc/dailyReadingDocument.ts
- `saveProfile()` --calls--> `getUserFacingApiMessage()`  [EXTRACTED]
  frontend/src/components/layout/SidebarProfileMenu.tsx → frontend/src/services/apiClient.ts
- `voidOrderItem()` --calls--> `apiRequest()`  [EXTRACTED]
  frontend/src/services/orderService.ts → frontend/src/services/apiClient.ts
- `ProductionsPage()` --calls--> `Alert()`  [EXTRACTED]
  frontend/src/pages/ProductionsPage.tsx → frontend/src/components/feedback/Alert.tsx

## Import Cycles
- None detected.

## Communities (141 total, 88 thin omitted)

### Community 0 - "Alert"
Cohesion: 0.09
Nodes (28): Alert(), Modal(), SidebarProfileMenu(), saveProfile(), Input, InputProps, Label(), LabelProps (+20 more)

### Community 3 - "getUserFacingApiMessage"
Cohesion: 0.08
Nodes (40): ItemFieldErrors, Props, CartLine, ConfirmationLine, confirmationPreview(), EMPTY, NO_OPTIONS, ProductionsPage() (+32 more)

### Community 4 - "OrdersPage.tsx"
Cohesion: 0.08
Nodes (56): Props, StockQuantity(), TableColumn, PaymentReceipt(), PosItemSearch(), add(), addFromSearch(), onSearchKeyDown() (+48 more)

### Community 6 - "ProductionApiTest"
Cohesion: 0.13
Nodes (5): {closure#10}(), {closure#10}(), {closure#9}(), ProductionApiTest, SpoilageApiTest

### Community 7 - "composer.json"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, dev-master, config (+38 more)

### Community 8 - "preload.ts"
Cohesion: 0.16
Nodes (14): AppInfo, registerAppIpc(), CashDrawerResult, openCashDrawer(), registerCashDrawerIpc(), APP_GET_INFO, AppIpcChannel, CASH_DRAWER_OPEN (+6 more)

### Community 9 - "OrderDetailResource"
Cohesion: 0.09
Nodes (5): OrderController, {closure#11}(), {closure#12}(), {closure#13}(), Order

### Community 10 - "StationItemController.php"
Cohesion: 0.15
Nodes (3): {closure#6}(), StationItemController, StationItemResource

### Community 11 - "SaleRemittancesPage.tsx"
Cohesion: 0.26
Nodes (9): cents(), EMPTY, money, SaleRemittancesPage(), submit(), loadSaleRemittances(), remitSales(), SaleRemittanceList (+1 more)

### Community 12 - "printing.ts"
Cohesion: 0.16
Nodes (20): center(), decimal(), escapeHtml(), formatPrintReceipt(), line(), money(), parseReceipt(), party() (+12 more)

### Community 14 - "User"
Cohesion: 0.06
Nodes (9): Customer, InventoryMovement, Price, Station, StationItem, User, HealthEndpointTest, TaxSettingApiTest (+1 more)

### Community 15 - "Button"
Cohesion: 0.09
Nodes (43): AppHeader(), openProduction(), EMPTY_NOTIFICATIONS, productionStatusLabel(), Badge(), Button, Table(), EmployeeTable() (+35 more)

### Community 16 - "bootstrap/app.php"
Cohesion: 0.24
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}()

### Community 18 - "Item"
Cohesion: 0.10
Nodes (8): {closure#11}(), {closure#12}(), {closure#3}(), {closure#9}(), ItemController, {closure#21}(), ItemResource, Item

### Community 19 - "StationsPage.tsx"
Cohesion: 0.15
Nodes (16): StationFieldErrors, StationFormProps, fieldErrorsFrom(), StationsPage(), handleDelete(), handleSave(), createStation(), deleteStation() (+8 more)

### Community 20 - "UserRole"
Cohesion: 0.18
Nodes (8): UserRole, Accounting, Admin, Costing, EndUser, Manager, Production, RoleStationArchitectureApiTest

### Community 21 - "financial-concurrency.php"
Cohesion: 0.09
Nodes (10): DashboardApiTest, ManagementStatusSortApiTest, {closure#5}(), {closure#6}(), {closure#8}(), fixture(), job(), pendingProduction() (+2 more)

### Community 22 - "OrderDetailResource"
Cohesion: 0.18
Nodes (5): OrderVoidController, VoidOrderItemRequest, VoidOrderItemsRequest, VoidOrderRequest, OrderDetailResource

### Community 23 - "navigation.ts"
Cohesion: 0.21
Nodes (10): RoleRoute(), canAccessWorkspaceRoute(), NavGroupKey, navGroupLabels, navGroupOrder, NavItem, navItems, otherPages (+2 more)

### Community 24 - "useAuth"
Cohesion: 0.17
Nodes (10): AppSidebar(), useAuth(), ProtectedRoute(), CashierReportDialog(), AppShell(), iconSizeNav, getNavGroupsForRole(), CashierHomePage() (+2 more)

### Community 25 - "apiRequest"
Cohesion: 0.08
Nodes (38): PricesPage(), activate(), save(), ApiError, ApiErrorKind, apiRequest(), ApiRequestOptions, currentPricesFrom() (+30 more)

### Community 26 - "SalesReportController.php"
Cohesion: 0.11
Nodes (3): SalesReportController, {closure#1}(), {closure#2}()

### Community 30 - "ProductionController.php"
Cohesion: 0.10
Nodes (5): {closure#15}(), {closure#16}(), {closure#18}(), {closure#19}(), ProductionController

### Community 31 - "dailyReadingDocument.ts"
Cohesion: 0.17
Nodes (16): asRecord(), categories, cents(), dailyReadingDocument(), rowHtml(), displayAmount(), escapeHtml(), isDate() (+8 more)

### Community 32 - "OrderItem"
Cohesion: 0.19
Nodes (7): OrderItem, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), OrderVoidService

### Community 33 - "Illuminate\Http\Request"
Cohesion: 0.04
Nodes (10): OperationalNotificationController, PosItemController, CreditMonitoringResource, OrderHistoryResource, OrderResource, PosItemResource, PosStationInventoryResource, PriceResource (+2 more)

### Community 35 - "AuthContext.tsx"
Cohesion: 0.21
Nodes (19): AlertTone, AuthContext, AuthNotice, AuthProvider(), bootstrap(), extractLoginErrorMessage(), fetchCurrentUser(), isCurrentUser() (+11 more)

### Community 36 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.12
Nodes (5): {closure#3}(), OperationalNotification, {closure#1}(), ProductionItem, TaxSetting

### Community 38 - "Controller"
Cohesion: 0.06
Nodes (11): CashierReportController, {closure#6}(), {closure#7}(), {closure#1}(), CreditPaymentController, DailyReadingController, HealthController, SpoilageController (+3 more)

### Community 40 - "package.json"
Cohesion: 0.06
Nodes (35): apiConnectionPolicy(), dependencies, lucide-react@^1.48.0, react@^19.1.0, react-dom@^19.1.0, react-router-dom@^7.18.4, description, devDependencies (+27 more)

### Community 41 - "compilerOptions"
Cohesion: 0.11
Nodes (17): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, isolatedModules, jsx, lib, module (+9 more)

### Community 44 - "EmployeeForm.tsx"
Cohesion: 0.20
Nodes (12): EmployeeFieldErrors, EmployeeFormProps, ROLES, loadEmployeeOptions(), PaginatedUsersResponse, UserResponse, UserRole, UserSex (+4 more)

### Community 46 - "PricesPage.tsx"
Cohesion: 0.07
Nodes (48): AlertProps, toneIcons, LoadingStateProps, ModalProps, ToastContext, ToastContextValue, ToastItem, ToastTone (+40 more)

### Community 49 - "Illuminate\Validation\Rule"
Cohesion: 0.16
Nodes (3): UpdateProfileRequest, StoreUserRequest, UpdateUserRequest

### Community 50 - "index.tsx"
Cohesion: 0.12
Nodes (22): LoadingState(), currentManilaDateTimeLocal(), AccountingDashboardPage(), CreditMonitoringPage(), openPayment(), submitPayment(), EMPTY, money (+14 more)

### Community 51 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 53 - "DashboardController.php"
Cohesion: 0.05
Nodes (6): AccountingDashboardController, CreditMonitoringController, {closure#4}(), DashboardController, {closure#1}(), SaleRemittanceController

### Community 54 - "compilerOptions"
Cohesion: 0.15
Nodes (12): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, module, moduleResolution, noEmit, resolveJsonModule (+4 more)

### Community 55 - "StoreProductionRequest"
Cohesion: 0.14
Nodes (3): StoreProductionRequest, StoreSpoilageRequest, BatchLimitValidationTest

### Community 61 - "ElectronAPI"
Cohesion: 0.18
Nodes (5): AppInfo, ElectronAPI, ImportMeta, ImportMetaEnv, Window

### Community 70 - "cashierReportService.ts"
Cohesion: 0.31
Nodes (7): CashierReportFilters, loadCashierReport(), parameters(), CashierReportData, CashierReportGroup, CashierReportItem, CashierReportPeriod

### Community 71 - "getUserFacingApiMessage"
Cohesion: 0.11
Nodes (33): Pagination(), SearchField(), CustomerSelector(), EMPTY, view(), run(), blank(), CustomerManagementPage() (+25 more)

### Community 72 - "Illuminate\Http\JsonResponse"
Cohesion: 0.09
Nodes (7): AuthController, StationController, {closure#6}(), {closure#7}(), UserController, StationResource, UserResource

### Community 74 - "PosCheckoutController"
Cohesion: 0.31
Nodes (3): {closure#1}(), PosCheckoutController, OfficialReceiptNumberService

### Community 75 - "App.tsx"
Cohesion: 0.38
Nodes (4): App(), router, ToastProvider(), appRoutes

### Community 87 - "LoginSlideshow.tsx"
Cohesion: 0.16
Nodes (4): LoginPage(), LoginSlide, LoginSlideshow(), SLIDES

### Community 95 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.13
Nodes (4): LoginRequest, ConfirmProductionRequest, StoreCustomerRequest, StoreStationRequest

### Community 101 - "assets.d.ts"
Cohesion: 0.40
Nodes (4): *.css, *.jpg, *.png, *.webp

### Community 110 - "cashierReportDocument"
Cohesion: 0.52
Nodes (6): cashierReportDocument(), escape(), isDate(), isDecimal(), isText(), record()

### Community 122 - "SalesReportPage.tsx"
Cohesion: 0.11
Nodes (29): useToast(), CustomerSort, CustomerSortHeader(), OrderVoidActions(), submit(), Selection, Target, OrTransactionTable() (+21 more)

### Community 139 - "SpoilagesPage.tsx"
Cohesion: 0.17
Nodes (19): CartLine, EMPTY, NO_OPTIONS, SpoilagesPage(), confirm(), openForm(), submitForm(), view() (+11 more)

### Community 141 - "TaxSettingController.php"
Cohesion: 0.29
Nodes (3): {closure#1}(), TaxSettingController, UpdateTaxSettingRequest

### Community 144 - "TaxStatus"
Cohesion: 0.40
Nodes (3): TaxStatus, NonVat, VatRegistered

## Knowledge Gaps
- **8 isolated node(s):** `NonVat`, `VatRegistered`, `Accounting`, `Admin`, `Costing` (+3 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 739 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **88 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Order` connect `OrderDetailResource` to `OrderItem`, `SaleRemittanceApiTest`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Database\Eloquent\Model`, `OrderHistoryApiTest`, `Controller`, `PosCheckoutController`, `AccountingStationScopeApiTest`, `User`, `CustomerController.php`, `OrTransactionApiTest`, `OrderController.php`, `DashboardController.php`, `OrderDetailResource`, `financial-concurrency.php`, `SalesReportController.php`, `CashierReportApiTest`, `DailyReadingApiTest`?**
  _High betweenness centrality (0.044) - this node is a cross-community bridge._
- **What connects `NonVat`, `VatRegistered`, `Accounting` to the rest of the system?**
  _8 weakly-connected nodes found - possible missing edges._
- **Should `Alert` be split into smaller, more focused modules?**
  _Cohesion score 0.09019607843137255 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `OrderItem`, `Illuminate\Http\Request`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `OrderHistoryApiTest`, `Controller`, `Illuminate\Http\JsonResponse`, `StationManagementApiTest`, `PosCheckoutController`, `PriceController.php`, `OrTransactionApiTest`, `UserFactory.php`, `Item`, `AuthApiTest.php`, `SalesReportController.php`, `CashierReportApiTest`, `DailyReadingApiTest`, `ProductionController.php`?**
  _High betweenness centrality (0.028) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Relations\BelongsTo` be split into smaller, more focused modules?**
  _Cohesion score 0.10952380952380952 - nodes in this community are weakly interconnected._
- **Why does `Item` connect `Item` to `Illuminate\Database\Eloquent\Model`, `Controller`, `ProductionApiTest`, `SchemaReconciliationTest`, `PriceController.php`, `StationItemController.php`, `User`, `PriceManagementApiTest`, `PosItemApiTest`, `SalesReportController.php`, `StationItemApiTest`?**
  _High betweenness centrality (0.022) - this node is a cross-community bridge._
- **Should `getUserFacingApiMessage` be split into smaller, more focused modules?**
  _Cohesion score 0.08235294117647059 - nodes in this community are weakly interconnected._