# Graph Report - POS  (2026-12-03)

## Corpus Check
- 334 files · ~145,710 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 18, .ico 3, .example 2)

## Summary
- 2061 nodes · 5636 edges · 143 communities (60 shown, 83 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 65 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `4ac7ddc9`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- getUserFacingApiMessage
- Item
- Illuminate\Database\Eloquent\Relations\BelongsTo
- ItemsPage.tsx
- OrdersPage
- SalesReportController.php
- priceService.ts
- composer.json
- preload.ts
- SaleRemittanceController.php
- Illuminate\Http\Request
- ProductionsPage.tsx
- printing.ts
- EmployeesPage.tsx
- AuthContext.tsx
- Alert
- ProductionController.php
- apiRequest
- PosCheckoutController.php
- StationsPage.tsx
- User
- Button
- .update
- PosCheckoutApiTest
- UserFactory.php
- AppHeader.tsx
- Controller
- Customer
- UserManagementApiTest
- index.tsx
- Controller
- posCalculations.ts
- OrderItem
- Props
- SalesReportController.php
- TaxStatus
- StoreProductionRequest
- PriceController.php
- OrdersPage.tsx
- package.json
- compilerOptions
- bootstrap/app.php
- AuthApiTest
- ItemManagementApiTest
- SaleRemittancesPage.tsx
- SpoilageApiTest
- CustomerController.php
- SpoilagesPage.tsx
- Illuminate\Validation\Rule
- CheckoutOrderRequest
- Illuminate\Database\Schema\Blueprint
- PosItemApiTest
- compilerOptions
- PosTransactionControlsApiTest
- ProductionApiTest
- StoreSpoilageRequest
- OrderHistoryApiTest
- PriceManagementApiTest
- CreditMonitoringPage.tsx
- ElectronAPI
- TaxSettingController.php
- CustomerCreditMonitoringApiTest
- ProductApprovalApiTest
- ManagerUserManagementApiTest
- OrTransactionApiTest
- Props
- AppServiceProvider.php
- Illuminate\Database\Migrations\Migration
- Illuminate\Support\Facades\Schema
- StoreCreditPaymentRequest
- ItemController.php
- SchemaReconciliationTest
- Illuminate\Http\Request
- cashierReportService.ts
- ReportExportService
- Order
- SalesReportApiTest
- ElectronAPI
- navigation.ts
- Illuminate\Http\JsonResponse
- AccountingCreditApiTest
- ManagerStationScopeApiTest
- OrderDetailResource
- App.tsx
- LoginSlideshow.tsx
- Illuminate\Database\Seeder
- PaymentPanel.tsx
- 2026_09_27_040000_create_station_items_table.php
- scripts
- TableProps
- AuthContextValue
- 2026_10_01_000000_create_privileges_table.php
- Illuminate\Foundation\Http\FormRequest
- StoreStationItemRequest
- 0001_01_01_000001_create_cache_table.php
- 2026_09_27_060000_create_order_items_table.php
- UserRole
- assets.d.ts
- Props
- StorePriceRequest
- Panel.tsx
- Props
- Props
- StationTableProps
- Modal
- 2026_09_27_020000_create_items_table.php
- SalesReportPage.tsx
- 2026_09_27_045000_create_customers_table.php
- 2026_09_27_050000_create_orders_table.php
- 2026_09_30_000000_create_prices_table.php
- 2026_09_30_010000_create_inventory_movements_table.php
- 2026_09_30_030000_create_item_delivery_items_table.php
- 2026_09_30_040000_create_spoilages_table.php
- 2026_09_30_050000_create_spoilage_items_table.php
- 2026_10_01_010000_create_user_privilege_table.php
- 2026_10_21_000000_create_tax_settings_table.php
- 2026_10_26_010000_create_credit_payments_table.php
- SpoilageController
- StationManagementApiTest
- SidebarProfileMenuProps
- stationItemService.ts
- StationItemApiTest
- SaleRemittanceApiTest
- UpdateStationItemRequest
- formatPrice
- spoilageService.ts
- tsconfig.json
- PosItemSearch
- HealthEndpointTest
- EmployeeTableProps

## God Nodes (most connected - your core abstractions)
1. `getUserFacingApiMessage()` - 83 edges
2. `Order` - 71 edges
3. `Button` - 69 edges
4. `User` - 67 edges
5. `apiRequest()` - 62 edges
6. `Alert()` - 57 edges
7. `Modal()` - 55 edges
8. `OrdersPage()` - 53 edges
9. `Station` - 52 edges
10. `Item` - 52 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ItemController.php → backend/app/Models/Item.php
- `{closure#8}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ItemController.php → backend/app/Models/Item.php
- `{closure#11}()` --references--> `Order`  [EXTRACTED]
  backend/app/Http/Controllers/Api/SaleRemittanceController.php → backend/app/Models/Order.php
- `{closure#12}()` --references--> `Order`  [EXTRACTED]
  backend/app/Http/Controllers/Api/SaleRemittanceController.php → backend/app/Models/Order.php
- `view()` --calls--> `getUserFacingApiMessage()`  [EXTRACTED]
  frontend/src/features/pos/PosTransactionsDialog.tsx → frontend/src/services/apiClient.ts

## Import Cycles
- None detected.

## Communities (143 total, 83 thin omitted)

### Community 0 - "getUserFacingApiMessage"
Cohesion: 0.13
Nodes (31): CustomerSort, CustomerSortHeader(), AdminPageSize, OrderDetailView(), OrTransactionTable(), EMPTY, formatManilaLongDateTime(), DashboardPage() (+23 more)

### Community 1 - "Item"
Cohesion: 0.08
Nodes (5): Item, Station, StationItem, TaxSettingApiTest, TestCase

### Community 2 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.06
Nodes (11): {closure#1}(), CreditPayment, InventoryMovement, OperationalNotification, OrderItemVoid, Price, Production, ProductionItem (+3 more)

### Community 3 - "ItemsPage.tsx"
Cohesion: 0.14
Nodes (21): ItemFieldErrors, ItemForm(), Props, EMPTY_LIST, fieldErrorsFrom(), FormDialog, ItemsPage(), approve() (+13 more)

### Community 4 - "OrdersPage"
Cohesion: 0.15
Nodes (19): SeniorDiscountDialog(), seniorDiscountCents(), OrdersPage(), addItem(), addItemQuantity(), chooseQuantity(), clearCart(), executeShortcutCommand() (+11 more)

### Community 6 - "priceService.ts"
Cohesion: 0.31
Nodes (7): loadPriceItemOptions(), PaginatedPrices, PriceItemOption, PriceList, PriceOptions, PriceRecord, PriceStationOption

### Community 7 - "composer.json"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, dev-master, config (+38 more)

### Community 8 - "preload.ts"
Cohesion: 0.14
Nodes (15): AppInfo, registerAppIpc(), CashDrawerResult, openCashDrawer(), registerCashDrawerIpc(), APP_GET_INFO, AppIpcChannel, CASH_DRAWER_OPEN (+7 more)

### Community 10 - "Illuminate\Http\Request"
Cohesion: 0.09
Nodes (6): OrderHistoryResource, OrderResource, PosItemResource, PosStationInventoryResource, ProductionResource, SaleRemittanceResource

### Community 11 - "ProductionsPage.tsx"
Cohesion: 0.13
Nodes (28): view(), CartLine, ConfirmationLine, confirmationPreview(), EMPTY, NO_OPTIONS, ProductionsPage(), finalizeConfirmation() (+20 more)

### Community 12 - "printing.ts"
Cohesion: 0.21
Nodes (16): center(), decimal(), escapeHtml(), formatPrintReceipt(), line(), money(), parseReceipt(), party() (+8 more)

### Community 13 - "EmployeesPage.tsx"
Cohesion: 0.12
Nodes (24): EmployeeFieldErrors, EmployeeForm(), EmployeeFormProps, ROLES, EmployeesPage(), handleSave(), handleStatusChange(), EMPTY_LIST (+16 more)

### Community 14 - "AuthContext.tsx"
Cohesion: 0.19
Nodes (22): AlertTone, AuthContext, AuthNotice, AuthProvider(), bootstrap(), extractLoginErrorMessage(), fetchCurrentUser(), isCurrentUser() (+14 more)

### Community 15 - "Alert"
Cohesion: 0.12
Nodes (27): Alert(), LoadingState(), Pagination(), SearchField(), Select, SelectOption, SelectProps, CustomerSelector() (+19 more)

### Community 16 - "ProductionController.php"
Cohesion: 0.10
Nodes (5): {closure#10}(), {closure#12}(), {closure#15}(), {closure#17}(), ProductionController

### Community 17 - "apiRequest"
Cohesion: 0.15
Nodes (18): money, AccountingSummary, loadAccountingDashboard(), ApiError, ApiErrorKind, apiRequest(), ApiRequestOptions, currentPricesFrom() (+10 more)

### Community 18 - "PosCheckoutController.php"
Cohesion: 0.07
Nodes (5): {closure#1}(), PosCheckoutController, {closure#9}(), OfficialReceiptNumberService, BatchLimitValidationTest

### Community 19 - "StationsPage.tsx"
Cohesion: 0.08
Nodes (33): AlertProps, toneIcons, LoadingStateProps, ToastContext, ToastContextValue, ToastItem, ToastTone, toneIcons (+25 more)

### Community 21 - "Button"
Cohesion: 0.17
Nodes (20): Badge(), BadgeProps, BadgeTone, Button, Table(), TableColumn, EmployeeTable(), ItemTable() (+12 more)

### Community 25 - "AppHeader.tsx"
Cohesion: 0.13
Nodes (18): AppHeader(), openProduction(), EMPTY_NOTIFICATIONS, productionStatusLabel(), SidebarProfileMenu(), saveProfile(), formatManilaDateTime(), manilaDate (+10 more)

### Community 26 - "Controller"
Cohesion: 0.06
Nodes (7): CreditMonitoringController, {closure#1}(), CreditPaymentController, DashboardController, SaleRemittanceController, CreditMonitoringResource, StationAccessService

### Community 27 - "Customer"
Cohesion: 0.12
Nodes (3): Customer, DashboardApiTest, ReportExcelExportApiTest

### Community 29 - "index.tsx"
Cohesion: 0.14
Nodes (16): AppSidebar(), useAuth(), LoginPage(), LoginSlideshow(), PosRoute(), ProtectedRoute(), RoleRoute(), AppShell() (+8 more)

### Community 30 - "Controller"
Cohesion: 0.14
Nodes (5): AccountingDashboardController, HealthController, StationController, Controller, StationResource

### Community 31 - "posCalculations.ts"
Cohesion: 0.22
Nodes (18): Props, StockQuantity(), EMPTY, PosStationInventoryDialog(), StationInventoryTable(), addOneToQuantity(), cartTotalCents(), formatQuantity() (+10 more)

### Community 32 - "OrderItem"
Cohesion: 0.23
Nodes (7): OrderItem, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), OrderVoidService

### Community 35 - "SalesReportController.php"
Cohesion: 0.21
Nodes (3): CashierReportController, {closure#3}(), {closure#4}()

### Community 36 - "TaxStatus"
Cohesion: 0.40
Nodes (3): TaxStatus, NonVat, VatRegistered

### Community 38 - "PriceController.php"
Cohesion: 0.08
Nodes (4): {closure#1}(), OperationalNotificationController, PriceController, PriceResource

### Community 39 - "OrdersPage.tsx"
Cohesion: 0.20
Nodes (14): PosShortcutDirectory(), CashierReportDialog(), EMPTY_LIST, loadPosShortcuts(), PosItemsResponse, CartItem, CheckoutOrder, MiscOrderDetails (+6 more)

### Community 40 - "package.json"
Cohesion: 0.12
Nodes (20): description, devDependencies, electron-vite@^3.1.0, @types/node@^22.15.0, @types/react@^19.1.0, @types/react-dom@^19.1.0, typescript@~5.8.3, vite@^6.3.0 (+12 more)

### Community 41 - "compilerOptions"
Cohesion: 0.11
Nodes (17): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, isolatedModules, jsx, lib, module (+9 more)

### Community 42 - "bootstrap/app.php"
Cohesion: 0.18
Nodes (5): EnsureUserHasRole, EnsureUserIsAdmin, {closure#1}(), {closure#2}(), {closure#3}()

### Community 45 - "SaleRemittancesPage.tsx"
Cohesion: 0.24
Nodes (11): StatusSort, StatusSortHeader(), cents(), EMPTY, money, SaleRemittancesPage(), submit(), loadSaleRemittances() (+3 more)

### Community 47 - "CustomerController.php"
Cohesion: 0.16
Nodes (5): {closure#4}(), {closure#5}(), CustomerController, StoreCustomerRequest, CustomerResource

### Community 48 - "SpoilagesPage.tsx"
Cohesion: 0.21
Nodes (13): CartLine, EMPTY, NO_OPTIONS, SpoilagesPage(), confirm(), openForm(), submitForm(), view() (+5 more)

### Community 49 - "Illuminate\Validation\Rule"
Cohesion: 0.12
Nodes (4): UpdateProfileRequest, StoreUserRequest, UpdateStationRequest, UpdateUserRequest

### Community 51 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 54 - "compilerOptions"
Cohesion: 0.15
Nodes (12): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, module, moduleResolution, noEmit, resolveJsonModule (+4 more)

### Community 60 - "CreditMonitoringPage.tsx"
Cohesion: 0.28
Nodes (11): currentManilaDateTimeLocal(), CreditMonitoringPage(), openPayment(), submitPayment(), EMPTY, money, loadCreditMonitoring(), loadCreditOrder() (+3 more)

### Community 61 - "ElectronAPI"
Cohesion: 0.22
Nodes (5): AppInfo, ElectronAPI, ImportMeta, ImportMetaEnv, Window

### Community 62 - "TaxSettingController.php"
Cohesion: 0.29
Nodes (3): {closure#1}(), TaxSettingController, UpdateTaxSettingRequest

### Community 72 - "ItemController.php"
Cohesion: 0.11
Nodes (5): {closure#3}(), {closure#8}(), {closure#9}(), StoreItemRequest, UpdateItemRequest

### Community 75 - "cashierReportService.ts"
Cohesion: 0.19
Nodes (13): CashierReportView(), CashierTables(), EMPTY_FILTERS, itemColumns, formatManilaDate(), CashierReportPage(), CashierReportFilters, loadCashierReport() (+5 more)

### Community 78 - "Order"
Cohesion: 0.14
Nodes (4): {closure#13}(), {closure#1}(), Order, CashierReportApiTest

### Community 81 - "navigation.ts"
Cohesion: 0.15
Nodes (11): dependencies, lucide-react@^1.48.0, react@^19.1.0, react-router-dom@^7.18.4, NavGroupKey, navGroupLabels, navGroupOrder, NavItem (+3 more)

### Community 82 - "Illuminate\Http\JsonResponse"
Cohesion: 0.09
Nodes (8): AuthController, {closure#6}(), StationItemController, {closure#5}(), {closure#6}(), UserController, StationItemResource, UserResource

### Community 85 - "OrderDetailResource"
Cohesion: 0.19
Nodes (5): OrderVoidController, VoidOrderItemRequest, VoidOrderItemsRequest, VoidOrderRequest, OrderDetailResource

### Community 86 - "App.tsx"
Cohesion: 0.28
Nodes (6): react-dom@^19.1.0, App(), router, ToastProvider(), appRoutes, react-dom

### Community 89 - "PaymentPanel.tsx"
Cohesion: 0.20
Nodes (7): confirm(), PaymentPanel(), Props, moneyToCents(), Customer, CustomerInput, CustomerList

### Community 91 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, postinstall, preview, typecheck

### Community 95 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.14
Nodes (4): LoginRequest, ConfirmProductionRequest, StoreSaleRemittanceRequest, StoreStationRequest

### Community 100 - "UserRole"
Cohesion: 0.18
Nodes (8): UserRole, Accounting, Admin, Costing, EndUser, Manager, Production, RoleStationArchitectureApiTest

### Community 101 - "assets.d.ts"
Cohesion: 0.40
Nodes (4): *.css, *.jpg, *.png, *.webp

### Community 108 - "Modal"
Cohesion: 0.12
Nodes (22): Modal(), ModalProps, useToast(), ButtonProps, ButtonVariant, Input, InputProps, Label() (+14 more)

### Community 110 - "SalesReportPage.tsx"
Cohesion: 0.29
Nodes (10): SalesReportPage(), exportExcel(), view(), exportSalesReport(), loadSalesReport(), loadSalesReportDetail(), SalesReportFilters, OrderParty (+2 more)

### Community 126 - "stationItemService.ts"
Cohesion: 0.27
Nodes (8): assignItemToStation(), PageResponse, removeItemFromStation(), updateStationQuantity(), InventoryItemOption, StationInventoryList, StationItem, StationItemOptions

### Community 130 - "formatPrice"
Cohesion: 0.50
Nodes (5): CurrentOrderTable(), PaymentReceipt(), formatPesoCents(), formatPosQuantity(), formatPrice()

### Community 131 - "spoilageService.ts"
Cohesion: 0.36
Nodes (6): loadSpoilageOptions(), Spoilage, SpoilageItem, SpoilageList, SpoilageOption, SpoilageOptions

### Community 139 - "PosItemSearch"
Cohesion: 0.53
Nodes (5): PosItemSearch(), add(), addFromSearch(), onSearchKeyDown(), loadPosItems()

## Knowledge Gaps
- **8 isolated node(s):** `NonVat`, `VatRegistered`, `Accounting`, `Admin`, `Costing` (+3 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 706 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **83 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `OrderItem`, `Item`, `OrTransactionApiTest`, `SalesReportController.php`, `OrderHistoryApiTest`, `SalesReportController.php`, `PriceController.php`, `Order`, `SalesReportApiTest`, `ProductionController.php`, `Illuminate\Http\JsonResponse`, `ManagerStationScopeApiTest`, `DashboardController.php`, `UserFactory.php`, `Controller`, `Customer`, `CustomerCreditMonitoringApiTest`?**
  _High betweenness centrality (0.048) - this node is a cross-community bridge._
- **What connects `NonVat`, `VatRegistered`, `Accounting` to the rest of the system?**
  _8 weakly-connected nodes found - possible missing edges._
- **Should `getUserFacingApiMessage` be split into smaller, more focused modules?**
  _Cohesion score 0.12684989429175475 - nodes in this community are weakly interconnected._
- **Why does `Item` connect `Item` to `ProductApprovalApiTest`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `PriceController.php`, `ItemController.php`, `SpoilageApiTest`, `ProductionController.php`, `PosCheckoutController.php`, `Illuminate\Http\JsonResponse`, `User`, `ManagerStationScopeApiTest`, `.update`, `PosCheckoutApiTest`, `PosItemApiTest`, `PosTransactionControlsApiTest`, `ProductionApiTest`, `PriceManagementApiTest`, `StationItemApiTest`?**
  _High betweenness centrality (0.046) - this node is a cross-community bridge._
- **Should `Item` be split into smaller, more focused modules?**
  _Cohesion score 0.08165057067603161 - nodes in this community are weakly interconnected._
- **Why does `Order` connect `Order` to `SaleRemittanceApiTest`, `Item`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `SalesReportController.php`, `SaleRemittanceController.php`, `User`, `Controller`, `Customer`, `Controller`, `OrderItem`, `SalesReportController.php`, `CustomerController.php`, `OrderController.php`, `OrderHistoryApiTest`, `CustomerCreditMonitoringApiTest`, `OrTransactionApiTest`, `Illuminate\Http\Request`, `SalesReportApiTest`, `ManagerStationScopeApiTest`, `OrderDetailResource`, `DashboardController.php`?**
  _High betweenness centrality (0.043) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Relations\BelongsTo` be split into smaller, more focused modules?**
  _Cohesion score 0.05649717514124294 - nodes in this community are weakly interconnected._