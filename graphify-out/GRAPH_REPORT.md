# Graph Report - POS  (2026-12-05)

## Corpus Check
- 347 files · ~172,387 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 18, .ico 3, .example 2)

## Summary
- 2217 nodes · 6217 edges · 144 communities (53 shown, 91 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 93 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `d7f19911`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Props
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
- OrdersPage
- printing.ts
- CashierReportController.php
- User
- AppHeader.tsx
- bootstrap/app.php
- UserFactory.php
- Item
- StationsPage.tsx
- UserRole
- financial-concurrency.php
- OrderDetailResource
- navigation.ts
- index.tsx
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
- StationAccessService
- Illuminate\Database\Migrations\Migration
- package.json
- compilerOptions
- SpoilageController.php
- AuthApiTest
- EmployeeForm.tsx
- AccountingStationScopeApiTest
- PricesPage.tsx
- CustomerController.php
- Illuminate\Validation\Rule
- CreditMonitoringPage.tsx
- Illuminate\Database\Schema\Blueprint
- DashboardController.php
- compilerOptions
- StoreProductionRequest
- Item
- PosItemApiTest
- PosTransactionControlsApiTest
- StationManagementApiTest
- DailyReadingApiTest
- ElectronAPI
- UpdateItemRequest.php
- CustomerCreditMonitoringApiTest
- AccountingCreditApiTest
- ManagerUserManagementApiTest
- StoreCustomerRequest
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
- scripts
- CreditPayment
- StoreSaleRemittanceRequest
- AuthContextValue
- CheckoutOrderRequest
- LoginSlideshow.tsx
- HealthEndpointTest
- 2026_09_27_020000_create_items_table.php
- StoreStationItemRequest
- 2026_09_27_045000_create_customers_table.php
- TableProps
- 2026_09_30_000000_create_prices_table.php
- 2026_09_30_010000_create_inventory_movements_table.php
- Illuminate\Foundation\Http\FormRequest
- StoreItemRequest
- ProductionItem
- ModalProps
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
- ToastContextValue
- SpoilageItem
- StationTableProps
- SalesReportPage.tsx
- UpdateStationItemRequest
- SidebarProfileMenuProps
- ManagerStationScopeApiTest
- StationItemApiTest
- SaleRemittanceApiTest
- StoreStationRequest
- UpdateStationRequest
- apiConnectionPolicy
- tsconfig.json
- SpoilagesPage.tsx
- Props
- TaxSettingController.php
- EmployeeTableProps
- UpdateTaxSettingRequest

## God Nodes (most connected - your core abstractions)
1. `getUserFacingApiMessage()` - 90 edges
2. `Button` - 75 edges
3. `Order` - 66 edges
4. `apiRequest()` - 64 edges
5. `Alert()` - 63 edges
6. `User` - 59 edges
7. `Modal()` - 57 edges
8. `OrdersPage()` - 53 edges
9. `react` - 52 edges
10. `LoadingState()` - 51 edges

## Surprising Connections (you probably didn't know these)
- `{closure#21}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ProductionController.php → backend/app/Models/Item.php
- `registerPrintingIpc()` --indirect_call--> `cashierReportDocument()`  [INFERRED]
  frontend/electron/ipc/printing.ts → frontend/electron/ipc/cashierReportDocument.ts
- `registerPrintingIpc()` --indirect_call--> `dailyReadingDocument()`  [INFERRED]
  frontend/electron/ipc/printing.ts → frontend/electron/ipc/dailyReadingDocument.ts
- `saveProfile()` --calls--> `getUserFacingApiMessage()`  [EXTRACTED]
  frontend/src/components/layout/SidebarProfileMenu.tsx → frontend/src/services/apiClient.ts
- `{closure#3}()` --references_constant--> `Item`  [EXTRACTED]
  backend/app/Http/Controllers/Api/ItemController.php → backend/app/Models/Item.php

## Import Cycles
- None detected.

## Communities (144 total, 91 thin omitted)

### Community 3 - "getUserFacingApiMessage"
Cohesion: 0.08
Nodes (51): useToast(), ItemFieldErrors, ItemForm(), ProductionReviewAction(), EMPTY_LIST, fieldErrorsFrom(), FormDialog, ItemsPage() (+43 more)

### Community 4 - "OrdersPage.tsx"
Cohesion: 0.07
Nodes (53): Modal(), Button, ButtonProps, ButtonVariant, Input, InputProps, Label(), LabelProps (+45 more)

### Community 7 - "composer.json"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, dev-master, config (+38 more)

### Community 8 - "preload.ts"
Cohesion: 0.16
Nodes (14): AppInfo, registerAppIpc(), CashDrawerResult, openCashDrawer(), registerCashDrawerIpc(), APP_GET_INFO, AppIpcChannel, CASH_DRAWER_OPEN (+6 more)

### Community 9 - "OrderDetailResource"
Cohesion: 0.10
Nodes (5): OrderController, {closure#11}(), {closure#12}(), {closure#13}(), Order

### Community 10 - "StationItemController.php"
Cohesion: 0.14
Nodes (3): {closure#6}(), StationItemController, StationItemResource

### Community 11 - "OrdersPage"
Cohesion: 0.13
Nodes (29): addOneToQuantity(), cartTotalCents(), formatPosQuantity(), formatScaledInteger(), lineSubtotalCents(), normalizeQuantity(), parseFixedDecimal(), quantityToHundredths() (+21 more)

### Community 12 - "printing.ts"
Cohesion: 0.16
Nodes (20): center(), decimal(), escapeHtml(), formatPrintReceipt(), line(), money(), parseReceipt(), party() (+12 more)

### Community 13 - "CashierReportController.php"
Cohesion: 0.18
Nodes (3): CashierReportController, {closure#6}(), {closure#7}()

### Community 14 - "User"
Cohesion: 0.13
Nodes (7): InventoryMovement, Price, Station, StationItem, User, TaxSettingApiTest, TestCase

### Community 15 - "AppHeader.tsx"
Cohesion: 0.16
Nodes (16): AppHeader(), openProduction(), EMPTY_NOTIFICATIONS, productionStatusLabel(), SidebarProfileMenu(), saveProfile(), formatManilaDateTime(), EMPTY (+8 more)

### Community 16 - "bootstrap/app.php"
Cohesion: 0.16
Nodes (6): EnsureUserHasRole, EnsureUserIsAdmin, {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}()

### Community 18 - "Item"
Cohesion: 0.05
Nodes (9): {closure#10}(), {closure#11}(), {closure#12}(), {closure#3}(), {closure#9}(), {closure#10}(), {closure#9}(), {closure#9}() (+1 more)

### Community 19 - "StationsPage.tsx"
Cohesion: 0.16
Nodes (13): StationFieldErrors, StationFormProps, fieldErrorsFrom(), handleSave(), createStation(), DeleteStationResponse, loadStations(), PaginatedStationsResponse (+5 more)

### Community 20 - "UserRole"
Cohesion: 0.12
Nodes (10): UserRole, Accounting, Admin, Costing, EndUser, Manager, Production, DatabaseSeeder (+2 more)

### Community 21 - "financial-concurrency.php"
Cohesion: 0.07
Nodes (11): DashboardApiTest, ManagementStatusSortApiTest, ReportExcelExportApiTest, {closure#5}(), {closure#6}(), {closure#8}(), fixture(), job() (+3 more)

### Community 22 - "OrderDetailResource"
Cohesion: 0.18
Nodes (5): OrderVoidController, VoidOrderItemRequest, VoidOrderItemsRequest, VoidOrderRequest, OrderDetailResource

### Community 23 - "navigation.ts"
Cohesion: 0.15
Nodes (12): dependencies, lucide-react@^1.48.0, react@^19.1.0, react-router-dom@^7.18.4, canAccessWorkspaceRoute(), NavGroupKey, navGroupLabels, navGroupOrder (+4 more)

### Community 24 - "index.tsx"
Cohesion: 0.11
Nodes (25): AlertProps, AlertTone, toneIcons, AppSidebar(), AuthContext, AuthNotice, useAuth(), LoginPage() (+17 more)

### Community 25 - "apiRequest"
Cohesion: 0.12
Nodes (23): EMPTY_LIST, EMPTY_OPTIONS, ApiError, ApiErrorKind, apiRequest(), ApiRequestOptions, currentPricesFrom(), currentStockFrom() (+15 more)

### Community 26 - "SalesReportController.php"
Cohesion: 0.11
Nodes (3): SalesReportController, {closure#1}(), {closure#2}()

### Community 30 - "ProductionController.php"
Cohesion: 0.10
Nodes (6): {closure#15}(), {closure#16}(), {closure#18}(), {closure#19}(), {closure#21}(), ProductionController

### Community 31 - "dailyReadingDocument.ts"
Cohesion: 0.17
Nodes (16): asRecord(), categories, cents(), dailyReadingDocument(), rowHtml(), displayAmount(), escapeHtml(), isDate() (+8 more)

### Community 32 - "OrderItem"
Cohesion: 0.19
Nodes (7): OrderItem, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), OrderVoidService

### Community 33 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (10): ItemController, PriceController, ItemResource, OrderHistoryResource, OrderResource, PosItemResource, PosStationInventoryResource, PriceResource (+2 more)

### Community 35 - "AuthContext.tsx"
Cohesion: 0.17
Nodes (20): AuthProvider(), bootstrap(), extractLoginErrorMessage(), fetchCurrentUser(), isCurrentUser(), login(), logout(), updateProfile() (+12 more)

### Community 36 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.14
Nodes (4): {closure#3}(), OperationalNotification, {closure#1}(), Spoilage

### Community 38 - "StationAccessService"
Cohesion: 0.11
Nodes (7): {closure#1}(), CreditPaymentController, {closure#4}(), SpoilageController, CreditMonitoringResource, SpoilageResource, StationAccessService

### Community 40 - "package.json"
Cohesion: 0.12
Nodes (21): description, devDependencies, electron@^44.4.5, electron-vite@^3.1.0, @types/node@^22.15.0, @types/react@^19.1.0, @types/react-dom@^19.1.0, typescript@~5.8.3 (+13 more)

### Community 41 - "compilerOptions"
Cohesion: 0.11
Nodes (17): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, isolatedModules, jsx, lib, module (+9 more)

### Community 44 - "EmployeeForm.tsx"
Cohesion: 0.12
Nodes (19): SelectOption, SelectProps, EmployeeFieldErrors, EmployeeFormProps, ROLES, handleSave(), fieldErrorsFrom(), createEmployee() (+11 more)

### Community 46 - "PricesPage.tsx"
Cohesion: 0.07
Nodes (50): LoadingStateProps, ToastContext, ToastItem, ToastTone, toneIcons, Badge(), BadgeProps, BadgeTone (+42 more)

### Community 49 - "Illuminate\Validation\Rule"
Cohesion: 0.16
Nodes (3): UpdateProfileRequest, StoreUserRequest, UpdateUserRequest

### Community 50 - "CreditMonitoringPage.tsx"
Cohesion: 0.28
Nodes (11): currentManilaDateTimeLocal(), CreditMonitoringPage(), openPayment(), submitPayment(), EMPTY, money, loadCreditMonitoring(), loadCreditOrder() (+3 more)

### Community 51 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 53 - "DashboardController.php"
Cohesion: 0.05
Nodes (5): AccountingDashboardController, CreditMonitoringController, DashboardController, {closure#1}(), SaleRemittanceController

### Community 54 - "compilerOptions"
Cohesion: 0.15
Nodes (12): compilerOptions, allowSyntheticDefaultImports, composite, esModuleInterop, module, moduleResolution, noEmit, resolveJsonModule (+4 more)

### Community 55 - "StoreProductionRequest"
Cohesion: 0.14
Nodes (3): StoreProductionRequest, StoreSpoilageRequest, BatchLimitValidationTest

### Community 60 - "DailyReadingApiTest"
Cohesion: 0.14
Nodes (3): Customer, DailyReadingApiTest, OrTransactionApiTest

### Community 61 - "ElectronAPI"
Cohesion: 0.18
Nodes (5): AppInfo, ElectronAPI, ImportMeta, ImportMetaEnv, Window

### Community 70 - "cashierReportService.ts"
Cohesion: 0.31
Nodes (7): CashierReportFilters, loadCashierReport(), parameters(), CashierReportData, CashierReportGroup, CashierReportItem, CashierReportPeriod

### Community 71 - "getUserFacingApiMessage"
Cohesion: 0.07
Nodes (53): Alert(), LoadingState(), Pagination(), SearchField(), Select, EmployeeForm(), CustomerSelector(), EMPTY (+45 more)

### Community 72 - "Illuminate\Http\JsonResponse"
Cohesion: 0.06
Nodes (12): AuthController, DailyReadingController, HealthController, OperationalNotificationController, PosItemController, StationController, {closure#6}(), {closure#7}() (+4 more)

### Community 74 - "PosCheckoutController"
Cohesion: 0.31
Nodes (3): {closure#1}(), PosCheckoutController, OfficialReceiptNumberService

### Community 75 - "App.tsx"
Cohesion: 0.28
Nodes (6): react-dom@^19.1.0, App(), router, ToastProvider(), appRoutes, react-dom

### Community 82 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, postinstall, preview, typecheck

### Community 87 - "LoginSlideshow.tsx"
Cohesion: 0.22
Nodes (3): LoginSlide, LoginSlideshow(), SLIDES

### Community 95 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.18
Nodes (3): LoginRequest, ConfirmProductionRequest, StorePriceRequest

### Community 101 - "assets.d.ts"
Cohesion: 0.40
Nodes (4): *.css, *.jpg, *.png, *.webp

### Community 110 - "cashierReportDocument"
Cohesion: 0.52
Nodes (6): cashierReportDocument(), escape(), isDate(), isDecimal(), isText(), record()

### Community 122 - "SalesReportPage.tsx"
Cohesion: 0.09
Nodes (40): CustomerSort, CustomerSortHeader(), OrderDetailView(), OrTransactionTable(), EMPTY, formatManilaLongDateTime(), manilaDate, manilaDateTime (+32 more)

### Community 139 - "SpoilagesPage.tsx"
Cohesion: 0.16
Nodes (20): formatManilaDate(), CartLine, EMPTY, NO_OPTIONS, SpoilagesPage(), confirm(), openForm(), submitForm() (+12 more)

### Community 141 - "TaxSettingController.php"
Cohesion: 0.19
Nodes (6): TaxStatus, NonVat, VatRegistered, {closure#1}(), TaxSettingController, TaxSetting

## Knowledge Gaps
- **8 isolated node(s):** `NonVat`, `VatRegistered`, `Accounting`, `Admin`, `Costing` (+3 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 739 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **91 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Order` connect `OrderDetailResource` to `SaleRemittanceApiTest`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `CashierReportController.php`, `User`, `Item`, `financial-concurrency.php`, `OrderDetailResource`, `SalesReportController.php`, `CashierReportApiTest`, `OrderItem`, `Illuminate\Database\Eloquent\Model`, `StationAccessService`, `AccountingStationScopeApiTest`, `CustomerController.php`, `OrderController.php`, `DashboardController.php`, `DailyReadingApiTest`, `OrderHistoryApiTest`, `Illuminate\Http\JsonResponse`, `PosCheckoutController`?**
  _High betweenness centrality (0.044) - this node is a cross-community bridge._
- **What connects `NonVat`, `VatRegistered`, `Accounting` to the rest of the system?**
  _8 weakly-connected nodes found - possible missing edges._
- **Should `Illuminate\Database\Eloquent\Relations\BelongsTo` be split into smaller, more focused modules?**
  _Cohesion score 0.0873015873015873 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `OrderItem`, `Illuminate\Http\Request`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `OrderHistoryApiTest`, `StationAccessService`, `ProductionApiTest`, `Illuminate\Http\JsonResponse`, `PosCheckoutController`, `CashierReportController.php`, `UserFactory.php`, `Item`, `UserRole`, `SalesReportController.php`, `CashierReportApiTest`, `DailyReadingApiTest`, `ProductionController.php`?**
  _High betweenness centrality (0.037) - this node is a cross-community bridge._
- **Should `getUserFacingApiMessage` be split into smaller, more focused modules?**
  _Cohesion score 0.07505827505827506 - nodes in this community are weakly interconnected._
- **Why does `PosCheckoutApiTest` connect `PosCheckoutApiTest` to `financial-concurrency.php`, `User`?**
  _High betweenness centrality (0.023) - this node is a cross-community bridge._
- **Should `OrdersPage.tsx` be split into smaller, more focused modules?**
  _Cohesion score 0.07069320521619767 - nodes in this community are weakly interconnected._