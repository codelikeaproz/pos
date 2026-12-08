# Graph Report - POS  (2026-12-08)

## Corpus Check
- 350 files · ~177,911 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 18, .ico 3, .example 2)

## Summary
- 2248 nodes · 6301 edges · 148 communities (62 shown, 86 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 96 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `8f074af0`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- EmployeesPage
- ProductApprovalApiTest
- Illuminate\Database\Eloquent\Relations\BelongsTo
- getUserFacingApiMessage
- OrdersPage.tsx
- PosCheckoutApiTest
- ProductionApiTest
- composer.json
- preload.ts
- Order
- StationItemController.php
- SaleRemittancesPage.tsx
- printing.ts
- UserFactory
- User
- AppHeader.tsx
- bootstrap/app.php
- Illuminate\Http\Request
- Item
- StationsPage.tsx
- UserRole
- financial-concurrency.php
- Customer
- navigation.ts
- ProductionsPage.tsx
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
- Illuminate\Database\Eloquent\Model
- Illuminate\Support\Facades\Schema
- SpoilageController.php
- Illuminate\Database\Migrations\Migration
- package.json
- compilerOptions
- Item
- AuthApiTest
- EmployeeForm.tsx
- AccountingStationScopeApiTest
- react
- CustomerController.php
- OperationalNotificationController.php
- Illuminate\Validation\Rule
- CreditMonitoringPage.tsx
- Illuminate\Database\Schema\Blueprint
- OrderDetailResource
- DashboardController.php
- compilerOptions
- StoreProductionRequest
- AuthApiTest.php
- PosItemApiTest
- PosTransactionControlsApiTest
- StationManagementApiTest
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
- Illuminate\Http\JsonResponse
- SchemaReconciliationTest
- PosCheckoutController
- posCalculations.ts
- ReportExportService
- Props
- PriceManagementApiTest
- 0001_01_01_000001_create_cache_table.php
- ElectronAPI
- 2026_09_27_060000_create_order_items_table.php
- Spoilage
- SalesReportPage.tsx
- StoreCustomerRequest
- AuthContextValue
- PosItemSearch.tsx
- LoginSlideshow.tsx
- Production
- 2026_09_27_020000_create_items_table.php
- StoreStationItemRequest
- 2026_09_27_045000_create_customers_table.php
- TableProps
- 2026_09_30_000000_create_prices_table.php
- 2026_09_30_010000_create_inventory_movements_table.php
- Illuminate\Foundation\Http\FormRequest
- ProductionItem
- ReportExcelExportApiTest
- HealthEndpointTest
- StoreCreditPaymentRequest
- assets.d.ts
- Props
- 2026_09_30_020000_create_item_deliveries_table.php
- Panel.tsx
- Props
- quantityToHundredths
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
- ModalProps
- App.tsx
- StationTableProps
- Alert
- UpdateStationItemRequest
- SidebarProfileMenuProps
- ManagerStationScopeApiTest
- StationItemApiTest
- SaleRemittanceApiTest
- PosItemSearch
- Controller
- scripts
- tsconfig.json
- SpoilagesPage.tsx
- CashReceivedDialog.tsx
- TaxSettingController.php
- EmployeeTableProps
- CheckoutOrderRequest
- TaxStatus
- StorePriceRequest
- apiConnectionPolicy
- Props

## God Nodes (most connected - your core abstractions)
1. `getUserFacingApiMessage()` - 90 edges
2. `Button` - 75 edges
3. `apiRequest()` - 64 edges
4. `Alert()` - 63 edges
5. `Order` - 60 edges
6. `Modal()` - 58 edges
7. `OrdersPage()` - 56 edges
8. `react` - 54 edges
9. `LoadingState()` - 51 edges
10. `User` - 50 edges

## Surprising Connections (you probably didn't know these)
- `registerPrintingIpc()` --indirect_call--> `cashierReportDocument()`  [INFERRED]
  frontend/electron/ipc/printing.ts → frontend/electron/ipc/cashierReportDocument.ts
- `{closure#3}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ItemController.php → backend/app/Models/Item.php
- `{closure#9}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ItemController.php → backend/app/Models/Item.php
- `registerPrintingIpc()` --indirect_call--> `dailyReadingDocument()`  [INFERRED]
  frontend/electron/ipc/printing.ts → frontend/electron/ipc/dailyReadingDocument.ts
- `saveProfile()` --calls--> `getUserFacingApiMessage()`  [EXTRACTED]
  frontend/src/components/layout/SidebarProfileMenu.tsx → frontend/src/services/apiClient.ts

## Import Cycles
- None detected.

## Communities (148 total, 86 thin omitted)

### Community 0 - "EmployeesPage"
Cohesion: 0.24
Nodes (8): EmployeesPage(), handleSave(), handleStatusChange(), fieldErrorsFrom(), createEmployee(), loadEmployees(), updateEmployee(), updateEmployeeStatus()

### Community 3 - "getUserFacingApiMessage"
Cohesion: 0.07
Nodes (55): ItemFieldErrors, ItemForm(), view(), ProductionReviewAction(), run(), EMPTY_LIST, fieldErrorsFrom(), FormDialog (+47 more)

### Community 4 - "OrdersPage.tsx"
Cohesion: 0.23
Nodes (13): EMPTY_LIST, checkoutOrder(), loadPosShortcuts(), PosItemsResponse, CartItem, CheckoutOrder, MiscOrderDetails, PosItem (+5 more)

### Community 7 - "composer.json"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, dev-master, config (+38 more)

### Community 8 - "preload.ts"
Cohesion: 0.16
Nodes (14): AppInfo, registerAppIpc(), CashDrawerResult, openCashDrawer(), registerCashDrawerIpc(), APP_GET_INFO, AppIpcChannel, CASH_DRAWER_OPEN (+6 more)

### Community 9 - "Order"
Cohesion: 0.10
Nodes (5): {closure#11}(), {closure#12}(), {closure#13}(), {closure#1}(), Order

### Community 10 - "StationItemController.php"
Cohesion: 0.14
Nodes (3): {closure#6}(), StationItemController, StationItemResource

### Community 11 - "SaleRemittancesPage.tsx"
Cohesion: 0.13
Nodes (19): activeDialog(), isAvailable(), Modal(), useToast(), OrderVoidActions(), submit(), Selection, Target (+11 more)

### Community 12 - "printing.ts"
Cohesion: 0.16
Nodes (20): center(), decimal(), escapeHtml(), formatPrintReceipt(), line(), money(), parseReceipt(), party() (+12 more)

### Community 14 - "User"
Cohesion: 0.12
Nodes (7): InventoryMovement, Price, Station, StationItem, User, TaxSettingApiTest, TestCase

### Community 15 - "AppHeader.tsx"
Cohesion: 0.14
Nodes (22): AppHeader(), openProduction(), EMPTY_NOTIFICATIONS, productionStatusLabel(), SidebarProfileMenu(), saveProfile(), Badge(), BadgeProps (+14 more)

### Community 16 - "bootstrap/app.php"
Cohesion: 0.16
Nodes (6): EnsureUserHasRole, EnsureUserIsAdmin, {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}()

### Community 17 - "Illuminate\Http\Request"
Cohesion: 0.09
Nodes (7): OperationalNotificationController, OrderController, PosItemController, PriceController, SpoilageController, PriceResource, SpoilageResource

### Community 18 - "Item"
Cohesion: 0.11
Nodes (7): {closure#10}(), {closure#11}(), {closure#12}(), {closure#3}(), {closure#9}(), ItemController, ItemResource

### Community 19 - "StationsPage.tsx"
Cohesion: 0.14
Nodes (20): StationFieldErrors, StationForm(), StationFormProps, StationTable(), EMPTY_LIST, fieldErrorsFrom(), FormDialog, StationsPage() (+12 more)

### Community 20 - "UserRole"
Cohesion: 0.18
Nodes (8): UserRole, Accounting, Admin, Costing, EndUser, Manager, Production, RoleStationArchitectureApiTest

### Community 21 - "financial-concurrency.php"
Cohesion: 0.08
Nodes (10): DashboardApiTest, ManagementStatusSortApiTest, {closure#5}(), {closure#6}(), {closure#8}(), fixture(), job(), pendingProduction() (+2 more)

### Community 23 - "navigation.ts"
Cohesion: 0.17
Nodes (11): dependencies, lucide-react@^1.48.0, react@^19.1.0, react-router-dom@^7.18.4, NavGroupKey, navGroupLabels, navGroupOrder, NavItem (+3 more)

### Community 24 - "ProductionsPage.tsx"
Cohesion: 0.12
Nodes (21): AlertTone, AppSidebar(), AuthContext, AuthNotice, useAuth(), LoginPage(), ProtectedRoute(), RoleRoute() (+13 more)

### Community 25 - "SalesReportController.php"
Cohesion: 0.11
Nodes (3): SalesReportController, {closure#1}(), {closure#2}()

### Community 26 - "CashierReportController.php"
Cohesion: 0.09
Nodes (4): CashierReportController, {closure#6}(), {closure#7}(), {closure#8}()

### Community 30 - "ProductionController.php"
Cohesion: 0.08
Nodes (7): {closure#15}(), {closure#16}(), {closure#18}(), {closure#19}(), ProductionController, CreditMonitoringResource, StationAccessService

### Community 31 - "dailyReadingDocument.ts"
Cohesion: 0.17
Nodes (16): asRecord(), categories, cents(), dailyReadingDocument(), rowHtml(), displayAmount(), escapeHtml(), isDate() (+8 more)

### Community 32 - "OrderItem"
Cohesion: 0.19
Nodes (7): OrderItem, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), OrderVoidService

### Community 33 - "Illuminate\Http\Request"
Cohesion: 0.05
Nodes (5): OrderHistoryResource, PosItemResource, PosStationInventoryResource, ProductionResource, SaleRemittanceResource

### Community 35 - "AuthContext.tsx"
Cohesion: 0.17
Nodes (20): AuthProvider(), bootstrap(), extractLoginErrorMessage(), fetchCurrentUser(), isCurrentUser(), login(), logout(), updateProfile() (+12 more)

### Community 40 - "package.json"
Cohesion: 0.12
Nodes (21): description, devDependencies, electron@^44.4.5, electron-vite@^3.1.0, @types/node@^22.15.0, @types/react@^19.1.0, @types/react-dom@^19.1.0, typescript@~5.8.3 (+13 more)

### Community 41 - "compilerOptions"
Cohesion: 0.11
Nodes (17): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, isolatedModules, jsx, lib, module (+9 more)

### Community 42 - "Item"
Cohesion: 0.08
Nodes (5): {closure#10}(), {closure#9}(), {closure#21}(), Item, SpoilageApiTest

### Community 44 - "EmployeeForm.tsx"
Cohesion: 0.20
Nodes (12): EmployeeFieldErrors, EmployeeFormProps, ROLES, loadEmployeeOptions(), PaginatedUsersResponse, UserResponse, UserRole, UserSex (+4 more)

### Community 46 - "react"
Cohesion: 0.09
Nodes (32): AlertProps, toneIcons, LoadingStateProps, ToastContext, ToastContextValue, ToastItem, ToastTone, toneIcons (+24 more)

### Community 49 - "Illuminate\Validation\Rule"
Cohesion: 0.12
Nodes (4): UpdateProfileRequest, StoreUserRequest, UpdateItemRequest, UpdateUserRequest

### Community 50 - "CreditMonitoringPage.tsx"
Cohesion: 0.28
Nodes (11): currentManilaDateTimeLocal(), CreditMonitoringPage(), openPayment(), submitPayment(), EMPTY, money, loadCreditMonitoring(), loadCreditOrder() (+3 more)

### Community 51 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 52 - "OrderDetailResource"
Cohesion: 0.15
Nodes (5): OrderVoidController, VoidOrderItemRequest, VoidOrderItemsRequest, VoidOrderRequest, OrderDetailResource

### Community 53 - "DashboardController.php"
Cohesion: 0.05
Nodes (6): AccountingDashboardController, CreditMonitoringController, {closure#4}(), DashboardController, {closure#1}(), SaleRemittanceController

### Community 54 - "compilerOptions"
Cohesion: 0.15
Nodes (12): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, module, moduleResolution, noEmit, resolveJsonModule (+4 more)

### Community 55 - "StoreProductionRequest"
Cohesion: 0.11
Nodes (4): StoreProductionRequest, StoreSaleRemittanceRequest, StoreSpoilageRequest, BatchLimitValidationTest

### Community 61 - "ElectronAPI"
Cohesion: 0.18
Nodes (5): AppInfo, ElectronAPI, ImportMeta, ImportMetaEnv, Window

### Community 62 - "OrdersPage"
Cohesion: 0.18
Nodes (16): validateManualQuantity(), OrdersPage(), addItem(), chooseQuantity(), clearCart(), exitPos(), onShortcut(), openCashDialog() (+8 more)

### Community 66 - "PricesPage.tsx"
Cohesion: 0.16
Nodes (16): EMPTY, EMPTY_OPTIONS, money, PricesPage(), activate(), onItemKeyDown(), selectItem(), activatePrice() (+8 more)

### Community 70 - "cashierReportService.ts"
Cohesion: 0.31
Nodes (7): CashierReportFilters, loadCashierReport(), parameters(), CashierReportData, CashierReportGroup, CashierReportItem, CashierReportPeriod

### Community 71 - "getUserFacingApiMessage"
Cohesion: 0.10
Nodes (29): AdminPageSize, EMPTY, AccountingDashboardPage(), blank(), CustomerManagementPage(), open(), save(), toggle() (+21 more)

### Community 72 - "Illuminate\Http\JsonResponse"
Cohesion: 0.11
Nodes (5): AuthController, {closure#6}(), {closure#7}(), UserController, UserResource

### Community 74 - "PosCheckoutController"
Cohesion: 0.24
Nodes (4): {closure#1}(), PosCheckoutController, OrderResource, OfficialReceiptNumberService

### Community 75 - "posCalculations.ts"
Cohesion: 0.29
Nodes (11): CurrentOrderTable(), PaymentReceipt(), addOneToQuantity(), cartTotalCents(), formatPosQuantity(), formatPrice(), formatScaledInteger(), lineSubtotalCents() (+3 more)

### Community 83 - "SalesReportPage.tsx"
Cohesion: 0.11
Nodes (32): Table(), TableColumn, OrderDetailView(), formatManilaLongDateTime(), manilaDate, manilaDateTime, manilaLongDateTime, DashboardPage() (+24 more)

### Community 86 - "PosItemSearch.tsx"
Cohesion: 0.26
Nodes (7): blocksPosActivation(), movePosSelection(), PosShortcutDirectory(), selectable(), usePosRows(), focusRow(), rowProps()

### Community 87 - "LoginSlideshow.tsx"
Cohesion: 0.22
Nodes (3): LoginSlide, LoginSlideshow(), SLIDES

### Community 95 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.11
Nodes (5): LoginRequest, ConfirmProductionRequest, StoreItemRequest, StoreStationRequest, UpdateStationRequest

### Community 101 - "assets.d.ts"
Cohesion: 0.40
Nodes (4): *.css, *.jpg, *.png, *.webp

### Community 106 - "quantityToHundredths"
Cohesion: 0.40
Nodes (9): Props, StockQuantity(), StationInventoryTable(), formatQuantity(), quantityToHundredths(), validateCartQuantity(), addItemQuantity(), executeShortcutCommand() (+1 more)

### Community 110 - "cashierReportDocument"
Cohesion: 0.52
Nodes (6): cashierReportDocument(), escape(), isDate(), isDecimal(), isText(), record()

### Community 120 - "App.tsx"
Cohesion: 0.28
Nodes (6): react-dom@^19.1.0, App(), router, ToastProvider(), appRoutes, react-dom

### Community 122 - "Alert"
Cohesion: 0.08
Nodes (51): Alert(), LoadingState(), CustomerSort, CustomerSortHeader(), Input, Label(), LabelProps, Pagination() (+43 more)

### Community 129 - "PosItemSearch"
Cohesion: 0.39
Nodes (7): PosItemSearch(), add(), addFromSearch(), changeResultPage(), onSearchKeyDown(), selectable(), loadPosItems()

### Community 130 - "Controller"
Cohesion: 0.11
Nodes (7): {closure#1}(), CreditPaymentController, DailyReadingController, HealthController, StationController, Controller, StationResource

### Community 131 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, postinstall, preview, typecheck

### Community 139 - "SpoilagesPage.tsx"
Cohesion: 0.16
Nodes (20): formatManilaDate(), CartLine, EMPTY, NO_OPTIONS, SpoilagesPage(), confirm(), openForm(), submitForm() (+12 more)

### Community 140 - "CashReceivedDialog.tsx"
Cohesion: 0.13
Nodes (9): CashReceivedDialog(), confirm(), Props, PaymentPanel(), Props, SeniorDiscountDialog(), formatPesoCents(), moneyToCents() (+1 more)

### Community 141 - "TaxSettingController.php"
Cohesion: 0.29
Nodes (3): {closure#1}(), TaxSettingController, UpdateTaxSettingRequest

### Community 144 - "TaxStatus"
Cohesion: 0.40
Nodes (3): TaxStatus, NonVat, VatRegistered

## Knowledge Gaps
- **8 isolated node(s):** `NonVat`, `VatRegistered`, `Accounting`, `Admin`, `Costing` (+3 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 744 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **86 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `UserRole` connect `UserRole` to `SpoilageController.php`, `StationItemController.php`, `UserFactory`, `User`, `CustomerController.php`, `bootstrap/app.php`, `Illuminate\Http\Request`, `Illuminate\Validation\Rule`, `SalesReportController.php`, `CashierReportController.php`, `Illuminate\Foundation\Http\FormRequest`?**
  _High betweenness centrality (0.032) - this node is a cross-community bridge._
- **What connects `NonVat`, `VatRegistered`, `Accounting` to the rest of the system?**
  _8 weakly-connected nodes found - possible missing edges._
- **Should `Illuminate\Database\Eloquent\Relations\BelongsTo` be split into smaller, more focused modules?**
  _Cohesion score 0.09333333333333334 - nodes in this community are weakly interconnected._
- **Why does `Order` connect `Order` to `SaleRemittanceApiTest`, `Controller`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `User`, `Illuminate\Http\Request`, `financial-concurrency.php`, `Customer`, `SalesReportController.php`, `CashierReportController.php`, `ProductionController.php`, `OrderItem`, `Illuminate\Database\Eloquent\Model`, `Item`, `CustomerController.php`, `OrderDetailResource`, `DashboardController.php`, `DailyReadingApiTest`, `OrderHistoryApiTest`, `PosCheckoutController`?**
  _High betweenness centrality (0.031) - this node is a cross-community bridge._
- **Should `getUserFacingApiMessage` be split into smaller, more focused modules?**
  _Cohesion score 0.07494824016563147 - nodes in this community are weakly interconnected._
- **Why does `react` connect `react` to `getUserFacingApiMessage`, `OrdersPage.tsx`, `SaleRemittancesPage.tsx`, `CashReceivedDialog.tsx`, `SpoilagesPage.tsx`, `AppHeader.tsx`, `StationsPage.tsx`, `navigation.ts`, `ProductionsPage.tsx`, `package.json`, `EmployeeForm.tsx`, `CreditMonitoringPage.tsx`, `PricesPage.tsx`, `getUserFacingApiMessage`, `SalesReportPage.tsx`, `PosItemSearch.tsx`, `LoginSlideshow.tsx`, `Panel.tsx`, `App.tsx`, `Alert`?**
  _High betweenness centrality (0.027) - this node is a cross-community bridge._
- **Should `composer.json` be split into smaller, more focused modules?**
  _Cohesion score 0.0425531914893617 - nodes in this community are weakly interconnected._