# Graph Report - POS  (2026-12-14)

## Corpus Check
- 390 files · ~253,171 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 18, .ico 3, .example 2)

## Summary
- 2813 nodes · 8021 edges · 144 communities (60 shown, 84 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 169 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `af73b6ab`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- DashboardPage.tsx
- UserManagementApiTest
- Illuminate\Database\Eloquent\Relations\BelongsTo
- getUserFacingApiMessage
- PosTransactionControlsApiTest
- PosCheckoutApiTest
- ProductionApiTest
- composer.json
- preload.ts
- RefundResource.php
- .uppercase
- Item
- printing.ts
- apiRequest
- User
- CustomerManagementPage.tsx
- StationManagementApiTest
- Illuminate\Foundation\Http\FormRequest
- Button
- financial-concurrency.php
- Illuminate\Http\Request
- OrderDetailResource
- RefundFoundationTest
- SalesReportController.php
- RefundWorkspace.tsx
- CashierReportApiTest
- PosItemApiTest
- ItemManagementApiTest
- .stationId
- dailyReadingDocument.ts
- OrderItem
- Illuminate\Http\Resources\Json\JsonResource
- printing-ipc.test.mjs
- AuthApiTest
- StationController.php
- Illuminate\Database\Migrations\Migration
- SaleRemittanceApiTest.php
- Illuminate\Support\Facades\Schema
- package.json
- compilerOptions
- RefundResource.php
- DailyReadingApiTest
- PriceManagementApiTest
- ReportExcelExportApiTest.php
- PosCheckoutController.php
- CustomerController.php
- App\Services\StationAccessService
- OrdersPage.tsx
- creditMonitoringDocument.ts
- Illuminate\Database\Schema\Blueprint
- ProductApprovalApiTest
- StationItemController
- compilerOptions
- Props
- Customer
- EmployeesPage.tsx
- StoreStationItemRequest
- UserRole
- RefundNumberService.php
- ElectronAPI
- RefundPostingService.php
- CustomerCreditMonitoringApiTest
- StationAccessService
- ManagerUserManagementApiTest
- react
- Props
- AppServiceProvider.php
- UserFactory.php
- OrTransactionApiTest
- CashierReportController.php
- DevelopmentUserSeeder.php
- SchemaReconciliationTest
- index.tsx
- ItemController.php
- ReportExportService
- SalesReportApiTest
- StoreProductionRequest
- 0001_01_01_000001_create_cache_table.php
- ElectronAPI
- 2026_09_27_060000_create_order_items_table.php
- dependencies
- StoreItemRequest
- ManagerProductionCostingApiTest
- AuthContextValue
- ManagerAuthorityVerificationApiTest
- LoginSlideshow.tsx
- RefundPostingService
- 2026_09_27_020000_create_items_table.php
- StoreCreditPaymentRequest
- 2026_09_27_045000_create_customers_table.php
- TableProps
- Order
- 2026_09_30_010000_create_inventory_movements_table.php
- 2026_12_12_000000_create_refund_table.php
- OrderHistoryApiTest
- refundDocument.ts
- ToastContextValue
- Illuminate\Validation\Rule
- assets.d.ts
- Props
- 2026_09_30_020000_create_item_deliveries_table.php
- ModalProps
- Props
- Props
- Props
- 2026_09_30_030000_create_item_delivery_items_table.php
- 2026_09_30_040000_create_spoilages_table.php
- cashierReportDocument
- 2026_09_30_050000_create_spoilage_items_table.php
- TaxSettingController.php
- 2026_10_01_010000_create_user_privilege_table.php
- 2026_10_26_000000_create_official_receipt_sequences_table.php
- 2026_10_26_010000_create_credit_payments_table.php
- 2026_11_24_010000_create_operational_notifications_table.php
- 2026_12_03_000000_create_station_item_shortcuts_table.php
- StationItemApiTest
- WorkspaceProps
- electron.vite.config.ts
- StationFormProps
- Props
- 2026_09_27_040000_create_station_items_table.php
- SidebarProfileMenuProps
- ManagerStationScopeApiTest
- 2026_10_01_000000_create_privileges_table.php
- 2026_12_12_010000_create_refund_payouts_table.php
- scripts
- tsconfig.json
- SpoilagesPage.tsx
- EmployeeTableProps
- cashierReportService.ts
- RefundController.php
- Props
- StationsPage.tsx

## God Nodes (most connected - your core abstractions)
1. `getUserFacingApiMessage()` - 103 edges
2. `Button` - 83 edges
3. `Item` - 79 edges
4. `Order` - 78 edges
5. `User` - 77 edges
6. `Alert()` - 74 edges
7. `apiRequest()` - 70 edges
8. `Modal()` - 66 edges
9. `Station` - 65 edges
10. `TestCase` - 64 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  backend/tests/Feature/ManagerUserManagementApiTest.php → backend/app/Models/User.php
- `{closure#2}()` --references--> `User`  [EXTRACTED]
  backend/tests/Feature/ManagerUserManagementApiTest.php → backend/app/Models/User.php
- `{closure#5}()` --references--> `OperationalNotification`  [EXTRACTED]
  backend/app/Http/Controllers/Api/OperationalNotificationController.php → backend/app/Models/OperationalNotification.php
- `{closure#28}()` --calls--> `RefundItem`  [INFERRED]
  backend/tests/Feature/RefundFoundationTest.php → backend/app/Models/RefundItem.php
- `{closure#8}()` --references--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/PriceController.php → backend/app/Models/Item.php

## Import Cycles
- None detected.

## Communities (144 total, 84 thin omitted)

### Community 0 - "DashboardPage.tsx"
Cohesion: 0.20
Nodes (13): Alert(), PendingCashRefundNotice(), Props, AccountingDashboardPage(), DashboardPage(), view(), KpiCard(), AccountingSummary (+5 more)

### Community 2 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.04
Nodes (14): CreditPayment, InventoryMovement, OrderItem, OrderItemVoid, ProductionItem, Refund, RefundItem, RefundPayout (+6 more)

### Community 3 - "getUserFacingApiMessage"
Cohesion: 0.06
Nodes (66): ItemFieldErrors, ItemForm(), view(), ProductionReviewAction(), run(), currentManilaDateTimeLocal(), canRecordPayment(), CreditMonitoringPage() (+58 more)

### Community 7 - "composer.json"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, dev-master, config (+38 more)

### Community 8 - "preload.ts"
Cohesion: 0.14
Nodes (17): AppInfo, registerAppIpc(), CashDrawerResult, openCashDrawer(), registerCashDrawerIpc(), APP_GET_INFO, AppIpcChannel, CASH_DRAWER_OPEN (+9 more)

### Community 10 - ".uppercase"
Cohesion: 0.19
Nodes (3): {closure#2}(), {closure#3}(), NormalizeItems

### Community 11 - "Item"
Cohesion: 0.06
Nodes (12): {closure#3}(), {closure#9}(), {closure#9}(), {closure#1}(), {closure#2}(), Item, OperationalNotification, Station (+4 more)

### Community 12 - "printing.ts"
Cohesion: 0.15
Nodes (22): center(), decimal(), escapeHtml(), formatPrintReceipt(), line(), money(), obsoletePrint, parseReceipt() (+14 more)

### Community 13 - "apiRequest"
Cohesion: 0.08
Nodes (37): PricesPage(), activate(), onItemKeyDown(), save(), selectItem(), ApiError, ApiErrorKind, apiRequest() (+29 more)

### Community 14 - "User"
Cohesion: 0.06
Nodes (9): Price, StationItem, AccountingCreditApiTest, HealthEndpointTest, ManagementStatusSortApiTest, {closure#1}(), {closure#2}(), TaxSettingApiTest (+1 more)

### Community 15 - "CustomerManagementPage.tsx"
Cohesion: 0.15
Nodes (17): CustomerSelector(), EMPTY, blank(), CustomerManagementPage(), open(), save(), toggle(), addCustomer() (+9 more)

### Community 18 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.10
Nodes (6): LoginRequest, ConfirmProductionRequest, StorePriceRequest, StoreStationRequest, UpdateStationItemRequest, UpdateStationRequest

### Community 19 - "Button"
Cohesion: 0.07
Nodes (61): AlertProps, toneIcons, LoadingStateProps, ToastContext, ToastItem, ToastTone, toneIcons, useToast() (+53 more)

### Community 21 - "financial-concurrency.php"
Cohesion: 0.07
Nodes (25): {closure#1}(), {closure#11}(), {closure#13}(), {closure#15}(), {closure#16}(), {closure#18}(), {closure#19}(), {closure#21}() (+17 more)

### Community 22 - "Illuminate\Http\Request"
Cohesion: 0.08
Nodes (7): AuthController, OperationalNotificationController, OrderController, PosItemController, UserController, OrderDetailResource, UserResource

### Community 23 - "OrderDetailResource"
Cohesion: 0.20
Nodes (4): OrderVoidController, VoidOrderItemRequest, VoidOrderItemsRequest, VoidOrderRequest

### Community 25 - "SalesReportController.php"
Cohesion: 0.09
Nodes (5): {closure#1}(), {closure#1}(), {closure#3}(), SalesReportController, RefundReportingService

### Community 26 - "RefundWorkspace.tsx"
Cohesion: 0.09
Nodes (48): RefundDraftDialog(), confirmHandover(), submit(), clearRefundIntents(), pendingPayouts, pendingRefunds, cents(), fundingLabel() (+40 more)

### Community 30 - ".stationId"
Cohesion: 0.08
Nodes (9): {closure#1}(), {closure#15}(), {closure#16}(), {closure#18}(), {closure#19}(), {closure#20}(), {closure#22}(), ProductionController (+1 more)

### Community 31 - "dailyReadingDocument.ts"
Cohesion: 0.17
Nodes (17): asRecord(), categories, cents(), dailyReadingDocument(), rowHtml(), displayAmount(), escapeHtml(), isDate() (+9 more)

### Community 32 - "OrderItem"
Cohesion: 0.32
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), OrderVoidService

### Community 33 - "Illuminate\Http\Resources\Json\JsonResource"
Cohesion: 0.04
Nodes (8): OrderHistoryResource, OrderResource, PosItemResource, PosStationInventoryResource, PriceResource, ProductionResource, SaleRemittanceResource, SpoilageResource

### Community 34 - "printing-ipc.test.mjs"
Cohesion: 0.15
Nodes (5): payload, eligible, module, refund, access

### Community 40 - "package.json"
Cohesion: 0.13
Nodes (19): description, devDependencies, electron@^44.4.5, electron-vite@^3.1.0, @types/node@^22.15.0, @types/react@^19.1.0, @types/react-dom@^19.1.0, typescript@~5.8.3 (+11 more)

### Community 41 - "compilerOptions"
Cohesion: 0.11
Nodes (17): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, isolatedModules, jsx, lib, module (+9 more)

### Community 42 - "RefundResource.php"
Cohesion: 0.18
Nodes (5): EnsureUserHasRole, EnsureUserIsAdmin, {closure#1}(), {closure#2}(), {closure#3}()

### Community 45 - "ReportExcelExportApiTest.php"
Cohesion: 0.15
Nodes (3): AccountingStationScopeApiTest, ReportExcelExportApiTest, {closure#9}()

### Community 46 - "PosCheckoutController.php"
Cohesion: 0.11
Nodes (3): {closure#1}(), PosCheckoutController, {closure#2}()

### Community 47 - "CustomerController.php"
Cohesion: 0.14
Nodes (7): {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#9}(), CustomerController, CustomerResource

### Community 48 - "App\Services\StationAccessService"
Cohesion: 0.03
Nodes (13): AccountingDashboardController, {closure#1}(), {closure#1}(), {closure#11}(), {closure#13}(), CreditMonitoringController, {closure#1}(), CreditPaymentController (+5 more)

### Community 49 - "OrdersPage.tsx"
Cohesion: 0.06
Nodes (80): activeDialog(), isAvailable(), Modal(), Props, StockQuantity(), CashReceivedDialog(), confirm(), CurrentOrderTable() (+72 more)

### Community 50 - "creditMonitoringDocument.ts"
Cohesion: 0.13
Nodes (18): businessDate, creditMonitoringDocument(), escape(), formatPeriod(), isDateFilter(), isDecimal(), isPrintRow(), manilaDateTime (+10 more)

### Community 51 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 53 - "StationItemController"
Cohesion: 0.14
Nodes (3): {closure#7}(), StationItemController, StationItemResource

### Community 54 - "compilerOptions"
Cohesion: 0.15
Nodes (12): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, module, moduleResolution, noEmit, resolveJsonModule (+4 more)

### Community 57 - "EmployeesPage.tsx"
Cohesion: 0.06
Nodes (51): Select, SelectOption, SelectProps, AuthProvider(), bootstrap(), RoleRoute(), EmployeeFieldErrors, EmployeeForm() (+43 more)

### Community 59 - "UserRole"
Cohesion: 0.12
Nodes (9): UserRole, Accounting, Admin, Costing, EndUser, Manager, Production, UpdateItemRequest (+1 more)

### Community 61 - "ElectronAPI"
Cohesion: 0.14
Nodes (5): AppInfo, ElectronAPI, ImportMeta, ImportMetaEnv, Window

### Community 64 - "StationAccessService"
Cohesion: 0.04
Nodes (15): HealthController, {closure#5}(), {closure#10}(), {closure#8}(), {closure#9}(), PriceController, SpoilageController, {closure#1}() (+7 more)

### Community 66 - "react"
Cohesion: 0.08
Nodes (55): LoadingState(), Input, Label(), Pagination(), SearchField(), OrderDetailView(), OrderVoidActions(), submit() (+47 more)

### Community 71 - "CashierReportController.php"
Cohesion: 0.12
Nodes (5): CashierReportController, {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}()

### Community 74 - "index.tsx"
Cohesion: 0.06
Nodes (41): App(), router, AlertTone, ToastProvider(), AppHeader(), openProduction(), EMPTY_NOTIFICATIONS, productionStatusLabel() (+33 more)

### Community 75 - "ItemController.php"
Cohesion: 0.15
Nodes (5): {closure#10}(), {closure#11}(), {closure#12}(), ItemController, ItemResource

### Community 78 - "StoreProductionRequest"
Cohesion: 0.11
Nodes (4): StoreProductionRequest, StoreSaleRemittanceRequest, StoreSpoilageRequest, BatchLimitValidationTest

### Community 82 - "dependencies"
Cohesion: 0.29
Nodes (7): dependencies, lucide-react@^1.48.0, react@^19.1.0, react-dom@^19.1.0, react-router-dom@^7.18.4, lucide-react, react-dom

### Community 87 - "LoginSlideshow.tsx"
Cohesion: 0.22
Nodes (3): LoginSlide, LoginSlideshow(), SLIDES

### Community 88 - "RefundPostingService"
Cohesion: 0.12
Nodes (6): RefundDraftCalculator, RefundEligibilityService, RefundNumberService, {closure#1}(), {closure#2}(), RefundPostingService

### Community 93 - "Order"
Cohesion: 0.07
Nodes (8): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#6}(), Order

### Community 95 - "2026_12_12_000000_create_refund_table.php"
Cohesion: 0.33
Nodes (5): check(), {closure#1}(), {closure#2}(), {closure#3}(), up()

### Community 98 - "refundDocument.ts"
Cohesion: 0.32
Nodes (11): cents(), date(), decimal(), escape(), field(), manila, money(), object() (+3 more)

### Community 100 - "Illuminate\Validation\Rule"
Cohesion: 0.12
Nodes (3): UpdateProfileRequest, CheckoutOrderRequest, StoreCustomerRequest

### Community 101 - "assets.d.ts"
Cohesion: 0.40
Nodes (4): *.css, *.jpg, *.png, *.webp

### Community 104 - "ModalProps"
Cohesion: 0.17
Nodes (3): ModalProps, PanelProps, StationTableProps

### Community 110 - "cashierReportDocument"
Cohesion: 0.27
Nodes (9): cashierReportDocument(), escape(), isDate(), isDecimal(), isText(), record(), manilaDate, manilaTime (+1 more)

### Community 112 - "TaxSettingController.php"
Cohesion: 0.17
Nodes (6): TaxStatus, NonVat, VatRegistered, {closure#1}(), TaxSettingController, UpdateTaxSettingRequest

### Community 120 - "electron.vite.config.ts"
Cohesion: 0.29
Nodes (3): apiConnectionPolicy(), vite@^6.3.0, vite

### Community 131 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, postinstall, preview, typecheck

### Community 139 - "SpoilagesPage.tsx"
Cohesion: 0.11
Nodes (25): CashierReportView(), CashierTables(), formatManilaDate(), manilaDate, manilaDateTime, manilaLongDateTime, CartLine, EMPTY (+17 more)

### Community 143 - "cashierReportService.ts"
Cohesion: 0.31
Nodes (7): CashierReportFilters, loadCashierReport(), parameters(), CashierReportData, CashierReportGroup, CashierReportItem, CashierReportPeriod

### Community 154 - "StationsPage.tsx"
Cohesion: 0.17
Nodes (15): StationFieldErrors, fieldErrorsFrom(), StationsPage(), handleDelete(), handleSave(), createStation(), deleteStation(), DeleteStationResponse (+7 more)

## Knowledge Gaps
- **8 isolated node(s):** `NonVat`, `VatRegistered`, `Accounting`, `Admin`, `Costing` (+3 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 922 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **84 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Item` connect `Item` to `Illuminate\Database\Eloquent\Relations\BelongsTo`, `PosTransactionControlsApiTest`, `PosCheckoutApiTest`, `ProductionApiTest`, `.uppercase`, `User`, `Illuminate\Http\Request`, `PosItemApiTest`, `.stationId`, `Illuminate\Http\Resources\Json\JsonResource`, `PriceManagementApiTest`, `ProductApprovalApiTest`, `Customer`, `UserRole`, `StationAccessService`, `SchemaReconciliationTest`, `ItemController.php`, `StoreItemRequest`, `RefundPostingService`, `StationItemApiTest`, `ManagerStationScopeApiTest`?**
  _High betweenness centrality (0.023) - this node is a cross-community bridge._
- **What connects `NonVat`, `VatRegistered`, `Accounting` to the rest of the system?**
  _8 weakly-connected nodes found - possible missing edges._
- **Should `UserManagementApiTest` be split into smaller, more focused modules?**
  _Cohesion score 0.09090909090909091 - nodes in this community are weakly interconnected._
- **Why does `Order` connect `Order` to `Illuminate\Database\Eloquent\Relations\BelongsTo`, `RefundResource.php`, `User`, `OrderController.php`, `financial-concurrency.php`, `Illuminate\Http\Request`, `OrderDetailResource`, `RefundFoundationTest`, `SalesReportController.php`, `CashierReportApiTest`, `SaleRemittanceApiTest.php`, `DailyReadingApiTest`, `PosCheckoutController.php`, `App\Services\StationAccessService`, `Customer`, `CustomerCreditMonitoringApiTest`, `OrTransactionApiTest`, `SalesReportApiTest`, `OrderHistoryApiTest`, `ManagerStationScopeApiTest`?**
  _High betweenness centrality (0.021) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Relations\BelongsTo` be split into smaller, more focused modules?**
  _Cohesion score 0.04477101845522898 - nodes in this community are weakly interconnected._
- **Why does `Station` connect `Item` to `Illuminate\Database\Eloquent\Relations\BelongsTo`, `ProductionApiTest`, `User`, `StationManagementApiTest`, `CashierReportApiTest`, `.stationId`, `StationController.php`, `SaleRemittanceApiTest.php`, `DailyReadingApiTest`, `PriceManagementApiTest`, `ProductApprovalApiTest`, `Customer`, `CustomerCreditMonitoringApiTest`, `StationAccessService`, `OrTransactionApiTest`, `DevelopmentUserSeeder.php`, `ItemController.php`, `SalesReportApiTest`, `OrderHistoryApiTest`, `StationItemApiTest`, `ManagerStationScopeApiTest`?**
  _High betweenness centrality (0.021) - this node is a cross-community bridge._
- **Should `getUserFacingApiMessage` be split into smaller, more focused modules?**
  _Cohesion score 0.06263173742848539 - nodes in this community are weakly interconnected._