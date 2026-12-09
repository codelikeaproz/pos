# Phase 10.29O.6 — Stakeholder Feedback & Print Standardization

## Stakeholder feedback and scope

Stakeholders confirmed that the existing POS features and workflows align with their needs. They requested a Senior Discount count in Daily Reading and the actual print timestamp and page numbers on printed documents. The approved refinement adds Subtotal and the recorded Senior Discount amount. This phase supports release preparation. Physical printer, recovery, and stakeholder deployment acceptance remain separate.

## Daily Reading

Daily Reading displays Particulars, Count and Amount for Cash / Product Sale, Customer Receivable, MISC, Subtotal, Senior Discounts and TOTAL in that order. Eligible orders are assigned to one category. MISC includes both payment types. Each displayed category equals its existing net amount plus the applicable stored discount, after existing void treatment. The API retains its previous net category amount and adds a pre-discount amount. Subtotal sums the display categories. The Senior Discounts row counts eligible positive-discount orders once and sums their stored order-level amounts. The net TOTAL and sale count remain the authoritative existing values. A discount does not increment the sale count. An empty or undiscounted period still shows the Senior Discounts row with zero values.

The existing eligible population governs the complete query, including original Order Station, original sale time in Manila, and exclusion of full voids. Partial void amounts still reduce the original category. Existing checkout rules prohibit partial voids on Senior-discounted Orders. No allocation policy was introduced. The screen and print use the same structured API response and row formatter.

The original test fixture verifies 188 sales and ₱16,339.00 net with no discounts. The separate illustrative fixture verifies ₱16,724.00 Subtotal less ₱385.00 across 12 discounted Orders equals the same ₱16,339.00 net and 188 transactions.

## Print inventory

| Document | Renderer action | IPC and template | Scope and paper |
| --- | --- | --- | --- |
| Daily Reading | DailyReadingPage | printDailyReading / dailyReading:print / dailyReadingDocument | Admin selected Station, Manager and Costing assigned Station. Driver-default paper. |
| Cashier Report | CashierReportView | printCashierReport / cashierReport:print / cashierReportDocument | Authorized report workspace roles and current Station. Driver-default paper. Cashier F11 has no print action. |
| Credit Monitoring | CreditMonitoringPage | printCreditMonitoring / creditMonitoring:print / creditMonitoringDocument | Admin all Stations, Manager and Accounting assigned Station. Legal Landscape. Laravel fetches all matching rows. |
| POS sale or MISC receipt | OrdersPage receipt preview | printReceipt / receipt:print / receipt document in printing.ts | Authorized current POS checkout. Existing 67 mm content width and driver-default form. |

The inventory found no separate receipt-history reprint action. Printing again from the receipt preview produces a fresh timestamp.

## Print footer, paper and security

Electron captures one actual print initiation timestamp per job. Every page uses the same Manila timestamp, with the full month name and an italic 8 pt bottom-left label. Chromium page-margin boxes supply the actual Page X of Y at the bottom-right. Courier New follows Daily Reading. Reports retain their document-specific layouts. Credit Monitoring preserves its approved Legal Landscape format, bold headings, Station and date filters. The narrow POS receipt breaks its timestamp into lines and keeps the original sale date and Cashier attribution. Daily Reading uses the minimal shared footer.

Print IPC retains restricted preload methods, payload validation, escaped text, isolated print windows, the visible Windows dialog, and failure and cancellation handling. A per-window job guard rejects overlap. Session changes cancel a job that has not reached native print dispatch. A job already handed to the native dialog or spooler may require cancellation there. Printing creates no financial or inventory records.

## Verification and database strategy

The full backend suite passed on SQLite and isolated MariaDB with 280 tests and 3,008 assertions on each. Backend tests preserve the financial regression baseline and cover higher-level totals, Station and date scope, repeated discount amounts, and void handling. Parts A and B require no migration or financial write-path change. Part C includes the optional data backfill described below. The frontend and Electron suite passed 20 tests, including malformed payloads, negative fractional discounts, overlapping requests, obsolete Print jobs and native cancellation handling. TypeScript and the Electron production build passed.

An isolated Windows Electron run verified the six Daily Reading rows and screen-to-print parity for Admin, Manager and Costing, each on one page. Manager Cashier Report fit on one page. A Legal Landscape Credit Monitoring report of 35 rows produced three pages. Visual QA checked all three pages for complete O.R numbers, repeated headings, the same italic Manila timestamp, page counters and final-only total. A real test checkout produced an example receipt, and a synthetic 25-line receipt exercised a longer document. On the simulated 2.8 × 4.5-inch form, the receipts produced two and five pages respectively with actual page counts. The physical Windows printer driver, continuous receipt paper and Epson hardware were not exercised. No physical job was sent.

## Roadmap

- O.7A Audit Log Foundation
- O.7B Financial Transaction Logging
- O.7C Inventory & Production Logging
- O.7D Administrative & Security Logging
- O.7E Audit Logs UI & Authorization
- O.7F Audit Log Integrity Verification
- O.8A Comprehensive System Testing
- O.8B Performance & Recovery Testing
- O.8C Hardware & Deployment Verification
- O.8D Final Acceptance & Release
- 10.30 BIR Fiscal Compliance remains on hold.


## Part C — Item Name standardization

The shared Item form immediately uppercases Item Names for Product Management, corrections and inline Production entry. It preserves caret position and composed text input. Laravel normalizes the same field before validating create and update requests, and the Item model enforces uppercase on writes. Punctuation, spaces within names, Item Codes, Units, role permissions and existing approval behavior are preserved.

The development schema audit was read-only. It found a UTF-8 `items.name` column with a 255-character limit and no unique name index. All six development Item Names would change, with zero names that exceeded the normalized length and zero collisions among their uppercase forms. Duplicate names remain allowed. The active development records were preserved during verification.

The current `php artisan items:normalize` command preflights both Item Codes and Item Names for valid UTF-8 and normalized length, checks for duplicate normalized codes, and updates the two master fields in one transaction. It keeps Product IDs, relationships, approval and activation metadata, timestamps, prices, inventory and historical snapshots. Running the normalization again is safe. The command cannot reconstruct original casing. For databases that must retain their data, review the target's counts and retain a backup before running the command. Fresh builds use the original `items` table migration and the model write rule. No extra migration, table, or column is needed.

New transactions capture the normalized Product master name. Existing Order, Production and Spoilage line snapshots remain intact. The complete Item search query stayed in place and mixed-case searches were verified against the uppercase master.

Isolated Electron verified lowercase entry, bulk mixed-case text insertion, immediate uppercase display, saving, reload, editing and case-insensitive search. The saved Product was visible as uppercase in Price, Station Inventory, Production and POS. A Manager’s inline Production request used the same normalization and remained eligible for its existing approval action.

Part C verification passed with 283 tests and 3,048 assertions each on SQLite and isolated MariaDB, 20 frontend/Electron tests, TypeScript, the Electron production build, PHP Pint and Git whitespace checks. The backfill tests exercised repeated runs, duplicate names, rejection of an oversized uppercase result before any record changes, case-insensitive search, historical OrderItem names, and a new checkout using the normalized name.

Development rebuild follow-up. The requested migrate:fresh --seed succeeded on local electron_pos with 22 migrations, six seeded users and zero seeded Items. The independent Item Name backfill is an Artisan command. The final SQLite suite passed with 283 tests and 3,051 assertions after the command change.

### Item Code and Manager Production follow-up

The Item form and Laravel uppercase Item Codes before saving, with uniqueness and the existing 100-character limit validated after normalization. Legacy Item Codes can be normalized with the same command as Item Names. Any duplicate code aborts the transaction. No schema change is required.

Managers use New Product in the Production draft. An active Product is saved with the Manager and assigned Station and selected into the draft immediately. Quantity entry, submission, Station Price and Production Confirmation still govern inventory posting. Existing pending requests use the existing approval workflow.

The review follow-up blocks the workspace from the start of sign-out and cancels print jobs that have yet to reach Windows. Successful inline Product creation reloads Available Products using the current search. The legacy `items:normalize-names` command still updates names only.
