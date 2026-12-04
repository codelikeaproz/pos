# Phase 10.29M — Sales, Credit & Discount Regression

## Status and goal

Automated regression verification completed. Manual Electron journeys and physical printer output remain pending. This phase checks the active financial path from checkout through history, collections, remittance, reporting, export, and receipt generation.

## Financial authorities and existing implementation

- Checkout resolves the authenticated Station, requires an approved active Product, validates the active Station Price, and locks `station_items.quantity`. Stale cart prices, invalid quantities, insufficient stock, and insufficient Cash tender reject checkout before any permanent financial write. Product name, code, readable unit, price, quantity, line amount, tax, and discount snapshots belong to the posted Order.
- Cash stores tender and change from the authoritative net total. Credit requires an active shared Customer and uses a Customer lock to enforce the global ceiling across Stations, including Credit MISC. Accounting financial views and writes use the recorded Order Station. Payments lock that Order, cannot overpay, and reduce the existing receivable without posting a sale or stock movement.
- The single-Senior example is ₱1,000 divided among four customers, multiplied by 20%, giving a ₱50 discount and a ₱950 sale. The supported Senior count, identity validation, rounding, and maximum discount remain governed by [[references/checkout]] and the existing Phase 10.24 rules.
- Cash and Credit MISC use the same Order and O.R sequence as Product Sales. They have a distinct report category and use the existing F8 audit details. Cash MISC can be remitted. Credit MISC contributes to Customer debt. Cashier Report excludes both.
- Void operations preserve the original Order, identifiers, and line snapshots. They append records and restore only authorized quantities. Existing restrictions on MISC, remitted Cash, paid Credit, and partially voiding discounted sales remain in effect. Remittance records metadata and uses the net amount after any partial void.
- Existing role and Station tests cover Admin global reads, Manager/Cashier Station restrictions, Accounting financial isolation, Production ownership, and Costing report access. Accounting scope applies to exports and mixed-batch remittance. The historical Station survives cashier transfers.

## Defects and fixes

1. Remittance listed fully voided Orders as ineligible but accepted a submitted ID. The reconciliation fixture reproduced HTTP 200 on a mixed eligible/voided batch. The controller now rejects that batch with HTTP 409 under the existing Order lock. The fixture checks that both Orders retain their original remittance metadata and that partially voided Cash remains eligible at its net amount.
2. Concurrent checkout at different Stations could deadlock converting shared locks on the daily O.R sequence row to write locks. The MySQL probe reproduced HTTP 201/500 with two observed waiters on that row. Allocation now uses a single atomic increment upsert. Checkout reads its counter value while holding the write lock until commit. It retains the date format, shared numbering, and rollback boundary.

## Reconciliation fixture

The API fixture posts six Orders on one Manila date, repays ₱60 of Product Credit, partially voids ₱100 of Cash, fully voids another ₱100 Cash sale, and remits two valid Orders for ₱1,150.

| View | Verified result |
| --- | --- |
| Sales Report | ₱1,550 net, made up of ₱1,350 Product Sales and ₱200 MISC. Six historical Orders and ₱200 voided. |
| Daily Reading | Cash Product ₱1,150 across two Orders, Credit Product ₱200 across one, MISC ₱200 across two. Five active Orders totaling ₱1,550. |
| Cashier Report | ₱1,350 net Product Sales. Historical lines show 14 units and ₱1,400 before the ₱50 discount. |
| Credit Monitoring | ₱240 remaining, made up of ₱140 Product Credit and ₱100 Credit MISC. |
| Sale Remittance | Three eligible Cash records including Cash MISC and the partial void. Valid batch totals ₱1,150. |
| Station inventory | Four units remain. Six SALE movements and two VOID movements. |

## Lock order and database decision

Checkout acquires the shared Customer lock for Credit, then locks Station stock, Products and Station Prices in stable order before allocating the daily O.R. Price updates take the Station lock before Product and Price rows. Production confirmation takes its document lock, then the Station and inventory locks. Payments and remittance lock Orders. Void locks the Order before affected lines and stock. Remittance selections lock Orders in ID order. The race probe uses separate PHP processes and observes two InnoDB waiters before releasing each barrier. The O.R scenario uses different Stations and Products to contend directly on the counter.

Both fixes reuse the current schema and transaction boundaries. The financial test suite and probe use a disposable schema. The current database audit used a read-only transaction.

## MySQL concurrency outcomes

MySQL 8.0.46 reported two blocked InnoDB sessions in each race. Worker response order varies with scheduling.

| Race | HTTP results | Observed outcome |
| --- | --- | --- |
| Two four-unit carts against five units | 201 / 422 | One sale, one movement, one unit left |
| Three- and four-unit carts against ten units | 201 / 201 | Two sales, two movements, three units left |
| Two Stations each adding ₱80 to ₱400 of global debt with a ₱500 limit | 201 / 422 | One sale and ₱480 global exposure |
| Two ₱80 payments against a ₱100 receivable | 201 / 409 | One ₱80 payment and ₱20 remaining |
| Shared Manila-day O.R. counter | 201 / 201 | Two distinct, consecutive O.R. numbers |
| Station Price change and stale checkout | 201 / 409 | Price updated locally and stale checkout rejected |
| Credit Payment and full void | 201 / 409 | Payment succeeded and void was rejected |
| Two full void attempts | 200 / 409 | Stock restored exactly once |
| Cash remittance and full void | 200 / 409 | One operation applied; stock and metadata matched the winner |

Run `php tests/Support/financial-concurrency.php` from `backend` after migrating a fresh, disposable MySQL database named `pos_finance_probe_<32 lowercase hex characters>`. The probe verifies the schema name before writing and requires InnoDB lock-wait visibility in `performance_schema`.

## Read-only financial integrity audit

Development MySQL 8.0.46 contained zero Orders, Order Items, or Credit Payments, and two Station Prices and two Station stock rows. All 16 checks returned zero flags. Checks covered duplicate Order/O.R/payment identifiers, invalid ownership, orphaned lines/receivables/payments, negative stock, overpayment, totals and tender, historical snapshots, remittance links, Station Prices, duplicate active Prices and void line links. Financial-history checks had no records to evaluate. No history repair was run.

## Regression coverage matrix

“Pending” denotes a manual Electron check. “N/A” denotes a database-only race check.

| Scenario | Business rule | Existing test | New or updated test | SQLite | MySQL | Manual | Remaining limitation |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Cash checkout | Server total sets tender/change and stock posting | PosCheckoutApiTest | Reconciliation | Pass | Pass | Pending | Cashier UI |
| Credit checkout | Active Customer and authoritative net receivable | AccountingCreditApiTest, PosCheckoutApiTest | Reconciliation | Pass | Pass | Pending | Credit UI |
| MISC checkout | One classified Order, shared posting path | PosTransactionControlsApiTest | Cash and Credit MISC reconciliation | Pass | Pass | Pending | F8 and printout |
| Senior Discount | Approved count, rounding and ₱1,000/4 example | PosCheckoutApiTest | Reconciliation | Pass | Pass | Pending | POS dialog |
| Station Price and eligibility | Active, approved Product and active local Price | PosItemApiTest, PriceManagementApiTest, ProductionApiTest | Price race | Pass | Pass | Pending | POS visibility |
| Stale Price | Stale payload rejects or saves prior Price when checkout wins | PosCheckoutApiTest | Price race | Pass | Pass | Pending | Cart feedback |
| Insufficient stock | No writes on rejected checkout | PosCheckoutApiTest | Same-stock race | Pass | Pass | Pending | Cart feedback |
| Global credit limit | All Stations share Customer exposure | AccountingCreditApiTest | Cross-Station Credit race | Pass | Pass | Pending | Multi-Station UI |
| Concurrent checkout and Credit | One or both sale commits according to capacity | Sequential cases above | Same-stock and global Credit races | N/A | Pass | N/A | Controlled two-worker load |
| Concurrent payment | No overpayment or duplicate settlement | AccountingCreditApiTest | Payment race | N/A | Pass | N/A | Controlled two-worker load |
| O.R sequence and identifiers | Unique shared Manila-day O.R, separate Order and payment numbers | AccountingCreditApiTest | Counter race | Pass | Pass | Pending | User-facing numbering |
| Full and partial void | Preserve snapshot and restore approved quantity once | PosTransactionControlsApiTest | Reconciliation and repeat-void race | Pass | Pass | Pending | POS void dialogs |
| Discounted and Credit void restrictions | Discounted partial void and paid Credit void remain blocked | PosTransactionControlsApiTest | Payment-versus-void race | Pass | Pass | Pending | POS feedback |
| Sale Remittance | Atomic eligible Cash batch and net partial void | SaleRemittanceApiTest, AccountingStationScopeApiTest | Reconciliation and remittance-versus-void race | Pass | Pass | Pending | Remittance UI |
| Sales Report | Net sales and separate MISC classification | SalesReportApiTest | Reconciliation | Pass | Pass | Pending | Desktop report |
| Daily Reading | Assigned Station, Manila period and distinct categories | DailyReadingApiTest | Reconciliation | Pass | Pass | Pending | Desktop report |
| Cashier Report | Recorded Station and historical Product Sales | CashierReportApiTest | Reconciliation | Pass | Pass | Pending | Desktop report |
| Excel export and receipt data | Scoped export and immutable receipt snapshots | ReportExcelExportApiTest, PosCheckoutApiTest, Electron print tests | Existing suites rerun | Pass | Pass | Pending | Desktop export and printer |
| Station authorization | Recorded Station and role-specific access | AccountingStationScopeApiTest, ManagerStationScopeApiTest, ProductionApiTest, OrderHistoryApiTest | Existing suites rerun | Pass | Pass | Pending | Role-by-role desktop session |

## Verification results

- Focused SQLite and isolated MySQL each passed 114 tests with 1,253 assertions. The new cross-report fixture contributed one test with 46 assertions. The full Laravel Feature suite passed 245 tests with 2,147 assertions.
- Nine real two-worker MySQL races passed. The workbook tests and nine Electron document/print tests passed. PHP Pint, frontend TypeScript, and the Electron production build passed.
- Graphify regenerated after code changed and reported 2,178 nodes, 6,128 edges, and 131 communities.
- Manual Cashier, Accounting, authorized void/remittance, Costing, and Admin workflows remain pending, along with physical printer validation. Automated tests used controlled data.

## Stakeholder decisions and next phase

No decision is required for either fix. MISC reversal, Credit Payment reversal, and collection-specific receipts remain deferred. Phase 10.29N — Navigation & Role UX Reconciliation is next.
