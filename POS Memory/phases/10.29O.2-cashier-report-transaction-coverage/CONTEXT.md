# Phase 10.29O.2 — Cashier Report Transaction Coverage Reconciliation

## Status, goal, and baseline

Implementation complete. The report now covers the eligible product sales a Cashier processed through regular and MISC Orders. This decision supersedes the earlier MISC exclusion. Historical phase records retain the rules under which their work was verified. The starting revision was `8f074af`, which already included Phase 10.29O.1 keyboard navigation and related Price search work. Its recorded baseline was 254 Laravel Feature tests with 2,400 assertions and 15 frontend/Electron tests.

## Transaction coverage and query

| Transaction | Treatment |
| --- | --- |
| Regular Cash, regular Credit / Utang, Cash MISC, Credit MISC | Include eligible historical Order Items and the existing net Order contribution to the cashier Total |
| Fully voided Order, unposted Order, or Order without item lines | Exclude from the Cashier Report population |
| Credit Payment, remittance, Production, spoilage, and inventory movement | Keep out of item sales |

The previous backend filtered both item rows and cashier totals to `SALE`. The two aggregations now use one eligible Order query with an authorized recorded Station, original Manila reporting period, and posted `SALE` or `MISC` Orders. Item rows retain the historical code, name, Unit, and selling Price grouping within the recorded Cashier and Station. Compatible snapshots merge across transaction types and payment methods. Current Product definitions and Prices are never used for historical repricing. MISC uses actual item lines.

## Amounts, Senior discounts, and voids

Item quantity is stored sold quantity less recorded item void quantity. Item Amount is the sum of stored line subtotals less recorded void amounts. This preserves checkout rounding at the line boundary. Zero remaining quantities do not produce rows. The cashier Total retains the existing sum of stored net Order totals less recorded void amounts. Order-level Senior discounts therefore affect Total without being allocated to products. The Total can differ from the visible line sum. The default report uses these existing amounts. An item-value grand total would be a separately approved report change. The report remains read-only, and MISC reversal is outside this phase.

## Shared screen, F11, and printing

The page and F11 share `CashierReportView` and the same API. The screen and existing authorized Windows print output retain Item Code, Item Name, Qty with Unit, Price, and Amount. Printing passes the displayed response through the existing typed IPC, without another report query. Cashier F11 remains read-only and has no print action. Existing session guards, outstanding-request cancellation, and POS keyboard handling remain in use.

## Station and role access

Admin selects a Station. Manager, Accounting, Costing, and Cashier use their authenticated Station; a missing required Station returns 409. Cashier F11 retains its existing Station-wide summary. Costing can select eligible historical Cashiers, including inactive or transferred Cashiers with sales in that Station and period. Foreign IDs cannot extend the response. Production and guests remain denied.

## Other reports and database

Daily Reading retains mutually exclusive net Cash / Product Sale, Customer Receivable, and MISC categories. The stakeholder fixture retains 166 Cash / Product Sales at ₱10,359.00, 20 Customer Receivables at ₱5,350.00, and two MISC Orders at ₱630.00, for 188 transactions and ₱16,339.00. Sales Report, Dashboards, Excel, Credit Monitoring, and remittance retain their existing logic. Production and the financial write paths are unchanged. The existing Order, Order Item, and item-void tables support the report without migration or added packages.

## Verification

| Check | Result |
| --- | --- |
| Focused SQLite and isolated MySQL report and scope tests | 27 tests and 488 assertions each |
| Full SQLite and isolated MySQL Laravel Feature suite | 255 tests and 2,454 assertions each |
| Frontend/Electron | 15 passed, including mocked print IPC, POS keyboard state, and session isolation |
| Formatting and build | PHP Pint, TypeScript, Electron production build, and Git whitespace check passed |
| Graphify | 2,245 nodes, 6,292 edges, 143 communities |

Checkout fixtures verify the 15-cup Rice example at ₱15.00, centavo rounding across grouped fractional lines, historical Prices, Senior discounts, repayments, full and partial voids, and Station/Cashier isolation. The four-sale fixture produced ₱225.04 in item rows and a ₱216.04 net Total due to a stored ₱9.00 discount. Repeated reads did not change the reported amounts or create stock movements.

The Windows Electron walkthrough used a disposable MySQL schema and separate Electron profile. Admin switched Stations and date periods. Costing saw the same local rows and its authorized print action. Daily Reading retained its separate MISC amount. Cashier F11 matched the corresponding shared-page rows, kept the cart intact, and restored focus on Escape. Print content was verified through mocked dispatch. No physical print job was sent.

## Known gaps and handoff

Physical printing and operational acceptance still require the target hardware and users. Previous concurrency probes were not rerun because the phase changes only report reads. Keep the established item amounts and net Total in operator acceptance. See [[references/cashier-report]] and [[phases/10.29O-end-to-end-verification/CONTEXT]] for the release gates. The changes remain uncommitted and unpushed for review.
