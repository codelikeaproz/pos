# Phase 10.29O.6G.5 — Manual acceptance

Use only the isolated Cash-only Electron lab and simulated cash. The manual lab uses the `cash-only-8811.sqlite` copy, separate from the evidence run. The lab accounts use the password `password`. Log in as `manager@refund.test` for Main Gate Lab unless the scenario specifies another account.

## Before recording a Refund

Open Sales Report → This Month for Main Gate Lab. The starting workbook contains 16 sales and three historical Cash Refunds. Sales before Refunds are ₱6,675.00, Refunds are ₱600.00, and net sales are ₱6,075.00. Export Excel and open Sales Report and Refund Transactions. Open Daily Reading for the same period. In Cashier Report, compare All Cashiers with Cashier Refund Lab (₱6,000.00) and Cashier Two Lab (₱75.00). The Pending Refunds queue starts empty.

## Transactions

Open O.R. Transactions and search the complete O.R. Number. These scenarios assume each Order starts at its baseline. Cash confirmation uses a test reference and the handover acknowledgment.

| O.R. Number | Action and expected amount | Expected status, stock and remittance |
| --- | --- | --- |
| OR-LAB-CASHIER-TWO | Refund the single ₱75.00 unit. Record, reopen from Pending Refunds, and confirm simulated handover. | Full Refund, one pending payout until confirmation. Stock is unchanged with the restock box cleared. The Order is held while pending, and no cash remains to remit after confirmation. Reports attribute the ₱75.00 Refund to Cashier Two Lab. |
| OR-LAB-SENIOR | Select Full Refund and check ₱450.00 after the historical ₱50.00 discount. Leave restock off. | Full Refund. Leaves the original O.R. and Senior discount intact and no cash to remit after confirmation. |
| OR-LAB-VOID | Verify two already-voided units and ₱100.00 Void. Select Full Refund of the remaining eight units for ₱400.00. | Partial Void history is retained. Reports count the Void and Refund once each. No additional stock movement with restock off. |
| OR-LAB-MISC | Refund one unit for ₱50.00 from the ₱500.00 Cash MISC Order. | Partial Refund. Review the MISC reference. A pending payout holds the Order and confirmation leaves ₱450.00 for remittance. |
| OR-LAB-LONG | Select Full Refund for 40 historical lines at ₱50.00 each. Print Refund Record while pending. Confirm simulated handover once and print Refund Receipt. | Review ₱2,000.00, then full Refund and later confirmed payout. Leave restock off. Check all 40 lines, reference, footer and multipage layout. |
| OR-LAB-PARTIAL | Inspect existing ₱50.00 Refund, then preview one more unit at ₱50.00. Test opt-in restock for one unit on that new Refund. | Quantity and amount remaining decrease once. Station Inventory gains one REFUND_RESTOCK movement of one unit if opted in. Cancel the preview if observing the starting totals. |
| OR-LAB-FULL | Open Refund History. | Historical fully refunded ₱500.00. No new Refund quantity or remittance is available. |
| OR-LAB-REMITTED | Check Order Details and existing remittance. | The ₱500.00 original remittance remains complete. New Refund is unavailable. |
| OR-LAB-CREDIT and OR-LAB-CREDIT-MISC | Check Order Details and Credit Monitoring as `accounting@refund.test`. | Posting is unavailable. The original ₱500.00 regular Credit was paid and the ₱500.00 Credit MISC is outstanding. Cash, stock, and Credit totals remain unchanged by viewing these. |
| OR-LAB-ANNEX | Compare visibility for `manager@refund.test`, `annex@refund.test`, and `admin@refund.test`. | Main Gate Manager has no access. Annex Manager and Admin can see the Annex Order. |

For denied entries, relevant menu actions should be absent and the original transaction remains intact. Cashiers `cashier@refund.test` and `cashier-two@refund.test` can only read accessible Refund history for their own Orders at their assigned Station. Accounting can review and print authorized records. Production and Costing cannot access the Refund workspace.

## Restart the isolated lab

Use these PowerShell commands only if the Electron or PHP process has exited. Run the prepared Electron bundle separately from the server shell. A new signing key requires a new preview for any open draft. These commands reuse the disposable SQLite lab and do not run migrations.

```powershell
$labPath = 'C:/Users/User/Documents/Codex/pos-o6g42-ui-verification/g5-acceptance-8247bb00'
$env:APP_ENV = 'testing'
$env:APP_KEY = 'base64:' + [Convert]::ToBase64String([Security.Cryptography.RandomNumberGenerator]::GetBytes(32))
$env:APP_CONFIG_CACHE = Join-Path $labPath 'isolated-config.php'
$env:DB_CONNECTION = 'sqlite'
$env:DB_URL = ''
$env:DB_DATABASE = Join-Path $labPath 'cash-only-8811.sqlite'
$env:REFUNDS_CASH_BEFORE_REMITTANCE_TESTING = 'true'
$env:REFUNDS_COMPLETE_ELIGIBILITY_TESTING = 'true'
$env:REFUNDS_ACCOUNTING_FUNDED_TESTING = 'false'
Set-Location 'D:/Ralph Intern/pos/backend'
php artisan serve --host=127.0.0.1 --port=8811 --no-reload
```

```powershell
$labPath = 'C:/Users/User/Documents/Codex/pos-o6g42-ui-verification/g5-acceptance-8247bb00'
& 'D:/Ralph Intern/pos/frontend/node_modules/electron/dist/electron.exe' "$labPath/manual" "--user-data-dir=$labPath/manual/profile"
```
