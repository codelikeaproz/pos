# Phase 10.29O.6G.4.1 — Financial UI Simplification and Refund Lab Reset

## Scope and developer feedback

The developer accepted the Cash Refund workflow and requested simpler Accounting and Sales screens plus a reset of the old test environment. The earlier presentation exposed funding-specific Cash cards, historical collection reconciliation, and technical sales payout indicators. The earlier lab included historical Credit Refunds. The baseline was 315 SQLite tests, 314 MySQL passes with one skip, and 33 frontend tests.

## Revised screens

Accounting shows Outstanding Receivables, Collections Today, Monthly Collections, Unremitted Cash, Customers With Balance, and Cash Refunds This Month. Collections are gross recorded Credit Payments. The new monthly value sums confirmed Cash and Cash MISC payouts from both existing funding categories by Manila confirmation date. A notice appears only for open obligations and links to the authorized O.R. pending queue. Cash and historical obligations are identified separately. The standalone historical Credit collection reconciliation and funding-specific cards were removed from routine presentation.

Sales keeps four KPIs and uses Total Net Sales. The three Sales Adjustments indicators are Senior Discounts, Void Sales and Refunds with count. The reconciliation shows Sales Before Refunds, Less: Refunds and Total Net Sales. Senior Discounts and Voids are already reflected in the basis. The primary Excel summary follows the same terminology, while applicable technical totals live on Payout Reconciliation. Authorized Refund details retain actors, cash handover, and historical adjustments. Credit Monitoring, Sale Remittance, and the accepted Refund workflow keep their existing financial behavior.

Runtime source changes are confined to the Accounting dashboard contract/controller, Accounting and Sales pages and Sales CSS, the existing pending-queue entry point, and the Sales workbook exporter. The aggregate uses the existing confirmed Cash funding totals, and the pending Cash breakdown is computed inside the existing Station-scoped report snapshot. No financial write paths, migrations or packages changed.

## Earlier Admin and Manager Dashboard refinement

The shared Sales Overview now labels its first KPI Today's Net Sales. Refunds Posted Today shows the economic amount and the count of posted Refunds. Sales Before Refunds displays the authoritative before-Refund amount and recorded Senior Discounts as its supporting text. Admin and Manager use the same layout and their existing Station scope. The four-column desktop grid places the first four sales KPIs above the two Refund-related cards, with the existing responsive layout used at narrower widths.

The values come from the existing Dashboard response. Economic Refunds continue to use their actual Manila posting date. Senior Discounts are already reflected in the Sales Before Refunds basis. No other Dashboard cards, financial formulas, roles, or operational gates changed. The manual acceptance lab keeps its existing SQLite file and profile.

Native Electron checked both roles at 1920×1080, 1366×768, and 1024×640. Main Gate showed ₱5,200 net, ₱5,500 before Refunds, ₱300 in two Refunds, and ₱100 in Senior Discounts. The Admin filter displayed zero for an empty Station in a disposable copy. A request for that Station by the Manager returned the Manager's assigned-Station totals. All 33 frontend tests, TypeScript, the Electron production build, and git diff --check passed. The updated Electron app was reopened with the existing manual fixture.

Admin dashboard (`refund-acceptance-o6g41/dashboard-kpi-verification/admin-dashboard-1366.png`) · Manager dashboard (`refund-acceptance-o6g41/dashboard-kpi-verification/manager-dashboard-1366.png`) · Admin empty Station (`refund-acceptance-o6g41/dashboard-kpi-verification/admin-dashboard-zero-refunds.png`)

## Previous lab reset and safety

The O.6G.3 lab used loopback port 8803 with its own Electron app-handover-layout profile, and the O.6G.4 reporting lab used port 8804 with its separate Electron app/profile. Both startup scripts used APP_ENV=testing, DB_CONNECTION=sqlite, an unset DB_URL, and an independent configuration cache path. Their old files shared the basename pos-refund-ui-187f96bc638847249ab2e7e13c7b9d42.sqlite but were in distinct lab directories. Their live process command lines bound to their respective lab router paths. Read-only SQLite inspection found 14 Orders and two Refunds in O.6G.3, and 15 Orders and eight Refunds in O.6G.4, including two historical Credit Refunds. Test users and both lab Stations were verified. The regular POS .env pointed to MySQL uh_pos_2026 under APP_ENV=local.

Both old labs were stopped and their isolated SQLite files renamed with the .retired suffix so their old launchers cannot reuse the data. The old evidence and scripts, automated historical coverage, and normal database configuration remain available. No operational database was touched.

## Fresh Cash-only lab

Backend **http://127.0.0.1:8804**. Database **pos-refund-o6g41-clean.sqlite**, isolated SQLite under the O.6G.4.1 evidence directory. Laravel uses XAMPP PHP with SQLite support, and the database path and flags are process-specific. The Electron build and user-data directory are dedicated to this lab.

REFUNDS_CASH_BEFORE_REMITTANCE_TESTING, REFUNDS_ACCOUNTING_FUNDED_TESTING and REFUNDS_COMPLETE_ELIGIBILITY_TESTING are true only in the lab process. Advancing the lab's simulated accounting-funded flow does not establish actual institutional funding.

All accounts use development password `password`. Admin has global scope and no direct Station assignment. Manager, Accounting and Cashier use Main Gate Lab.

| Role | Email |
| --- | --- |
| Admin | admin@refund.test |
| Manager | manager@refund.test |
| Accounting | accounting@refund.test |
| Cashier | cashier@refund.test |

| Original O.R. | Fixture |
| --- | --- |
| OR-LAB-PENDING | Untouched ₱500 Cash sale of ten ₱50 Snack Packs. Use one unit for the pending scenario. |
| OR-LAB-CASH-REMITTED | ₱500 regular Cash sale already remitted; test separate funding when authorized. |
| OR-LAB-SENIOR | ₱500 gross, ₱100 historical Senior Discount, ₱400 before Refunds. |
| OR-LAB-PARTIAL-VOID | ₱700 regular Cash with two ₱100 units voided through the existing API. Five units remain. |
| OR-LAB-REFUND-100 | ₱500 original regular Cash, ₱100 confirmed Refund. |
| OR-LAB-REFUND-200 | ₱600 original regular Cash, ₱200 confirmed Refund. |
| OR-LAB-MISC | Untouched ₱500 Cash MISC for Full or Partial Refund. |
| OR-LAB-MISC-REMITTED | ₱500 Cash MISC included in the completed remittance. |
| OR-LAB-CREDIT-A | ₱500 ordinary Credit outstanding. |
| OR-LAB-CREDIT-B | ₱500 ordinary Credit outstanding. |
| OR-LAB-CREDIT-PAID | ₱500 Credit fully paid. Payment history exists. |

Fixture setup used Station prices, historical Order Items, the existing Void, payment, Refund preview, posting, payout confirmation and remittance APIs. There are eleven Orders, two confirmed Refunds, zero pending payouts and zero historical Credit Refunds. The illustrative totals were matched exactly.

| Summary | Clean values |
| --- | --- |
| Accounting Dashboard | ₱1,000.00 outstanding, ₱500.00 today and monthly collections, ₱2,700.00 unremitted Cash, two customers with balance, ₱300.00 confirmed Cash Refunds this month |
| Sales Report | ₱3,000.00 Cash/Product, ₱1,500.00 recorded Credit, ₱1,000.00 MISC, ₱100.00 Senior Discounts, ₱200.00 Void Sales, ₱5,500.00 before Refunds, ₱300.00 from two Refunds, ₱5,200.00 Total Net Sales |
| Credit Monitoring | ₱1,500.00 total Credit, ₱500.00 paid, ₱1,000.00 outstanding |
| Sale Remittance | ₱4,000.00 after Voids, ₱1,000.00 across two completed Orders, ₱300.00 confirmed deductions to other Orders, ₱2,700.00 eligible |

## Pending manual scenario

As Manager, open O.R. Transactions, find OR-LAB-PENDING, and record a one-unit Partial Refund for ₱50. For optional restock, explicitly select only the quantity eligible to return. Close the handover dialog before confirming cash. The Dashboard should show one ₱50 pending Refund, confirmed monthly Cash Refunds should remain ₱300, and Sales should show ₱5,150.00 with three posted Refunds. Eligible Cash drops to ₱2,200.00 while the ₱500 Order is held. After confirmed handover, the notice clears, monthly confirmed Cash Refunds rise to ₱350.00 and the Order becomes eligible for ₱450.00 if otherwise eligible. Total eligible Cash then becomes ₱2,650.00. The verification scenario runs against a copy; the live manual scenario remains untouched.

## Restart and safe cleanup

From the local `refund-acceptance-o6g41` evidence directory, run `.\start-backend.ps1` without initialization, then `.\start-electron.ps1`. The local `.\stop-lab.ps1` script verifies process identities before stopping the lab. Keep the SQLite fixture for subsequent manual verification.

## Native evidence

The clean lab passed native Electron checks at 1920×1080, 1366×768 and 1024×640. Accounting showed six cards and no pending alert. Sales showed the simplified three indicators and matched the downloaded workbook's numeric ₱5,200.00 total. Credit Monitoring, Sale Remittance and Refund History remained accessible. On the separate pending copy, native Electron displayed the ₱50 notice and opened the authorized pending queue from its action. The live lab was restored to two confirmed Refunds with zero pending and the window was opened in front.

- Accounting Dashboard (`refund-acceptance-o6g41/accounting-dashboard-1366.png`)
- Sales Report (`refund-acceptance-o6g41/sales-report-1366.png`)
- Credit Monitoring (`refund-acceptance-o6g41/credit-monitoring-1366.png`)
- Sale Remittance (`refund-acceptance-o6g41/sale-remittance-1366.png`)
- Pending notice from the verification copy (`refund-acceptance-o6g41/pending-refund-notification.png`)
- Cash-only Sales Excel (`refund-acceptance-o6g41/cash-only-sales.xlsx`)

## Automated checks and acceptance

SQLite passed 316 Laravel Feature tests with 3,789 assertions. MySQL passed 315 tests with 3,784 assertions and one expected SQLite-only skip. All 33 frontend/Electron tests passed. TypeScript, the Electron build, PHP 8.3 Pint and git diff --check passed. Graphify indexed 2,800 nodes, 7,975 edges and 155 communities. The MySQL report snapshot probe confirmed independent Refund, payout and Credit Payment commits respect snapshot boundaries. The disposable InnoDB fixture audit found zero anomalies across 23 Refunds, 23 payout obligations and six restock movements.

Developer financial UI acceptance remains pending. Operational Refund funding and capabilities, physical printer validation, O.6G.5, Audit Logs, System Error Logs and BIR remain on hold. No commit, push or deployment was made.
## Current Dashboard and Sale Remittance refinement

Manual feedback identified that Senior Discounts and remittance reconciliation crowded the KPI supporting text. Admin and Manager Sales Overview now displays seven cards in a four-column desktop grid: Today’s Net Sales, Cash / Product Sale, Customer Receivable, MISC, Refunds Today, Sales Before Refunds, and Senior Discounts. Sales Before Refunds shows “After Discounts and Voids.” Refund counts follow their Manila posting date. Senior Discounts is already reflected in the underlying sales amount.

Admin, Manager, and Accounting use “Cash Ready for Remittance” with “Awaiting turnover to Accounting.” The figure comes from eligible Orders. Pending payout obligations that block remittance appear conditionally, with cash owed to customers and temporarily unavailable remittance shown separately. The dashboard endpoints add `heldCashOrderCount` and `pendingHeldCashPayout`. Multiple outstanding payouts can belong to one held Order, and the held value reflects earlier confirmed payouts and Void adjustments. The existing Pending Refund Payouts workspace is the navigation target. Admin carries the selected Station, while Manager and Accounting remain restricted to their assigned Station.

Accounting retains six cards, including confirmed Cash Refunds This Month by Manila handover date, and surfaces pending cash obligations outside current remittance separately. Historical pending payouts retain authorized access. Sale Remittance shows “Less: Applicable Confirmed Cash Refunds” for eligible selected Orders and preserves the existing confirmation workflow and historical remittances.

The manual SQLite lab at `http://127.0.0.1:8804` uses `pos-refund-o6g41-clean.sqlite`. Electron was restarted with the current build and existing profile. No lab fixture reset or reseed was performed. The pending payout exercise uses a disposable SQLite copy, and operational Refund capabilities remain disabled. Manual acceptance is pending before O.6G.5.

Native Electron verified all three Dashboards and the Sale Remittance breakdown at 1920×1080, 1366×768, and 1024×640. Admin selected a synthetic empty Station and saw zero Refunds and Senior Discounts. In the disposable pending scenario, a new ₱100 Refund reduced ready cash from ₱2,700 to ₱2,200 and temporarily held ₱500. Handover brought ready cash to ₱2,600, hid the notice, and preserved net sales at ₱5,100. The pending notice opened the authorized O.R. queue at the selected Station. The wide Sale Remittance grid uses horizontal scrolling in smaller windows.

Automated checks passed with 317 SQLite tests and 3,831 assertions, 316 MariaDB tests and 3,826 assertions with one SQLite-specific skip, 33 frontend tests, PHP Pint on the modified backend files, TypeScript, the Electron production build, the MariaDB snapshot probe, and git diff --check. The MariaDB concurrency probe passed, and the ledger audit found no anomalies in two synthetic Cash Refunds and their confirmed payouts. Graphify refreshed to 2,807 nodes, 8,010 edges, and 147 communities.

Admin (`refund-acceptance-o6g41/dashboard-kpi-verification/refinement-admin-1366.png`) · Manager (`refund-acceptance-o6g41/dashboard-kpi-verification/refinement-manager-1366.png`) · Accounting (`refund-acceptance-o6g41/dashboard-kpi-verification/refinement-accounting-1366.png`) · Sale Remittance (`refund-acceptance-o6g41/dashboard-kpi-verification/refinement-remittance-1366.png`) · Disposable pending Refund (`refund-acceptance-o6g41/dashboard-kpi-verification/refinement-pending-cash-refund.png`)
