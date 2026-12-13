# Phase 10.29O.6G.3 — Simplified Cash Refund UI and Receipt

## Status and scope

Implemented and verified against isolated data. Developer manual acceptance remains pending. O.6G.4 reporting remains on hold pending feedback and explicit direction. O.6G.5, Audit Logs, System Error Logs, and the release-testing roadmap remain in place. BIR 10.30 and operational Refund activation are on hold.

The starting checkout contained local work from O.6A through O.6G.2 at HEAD af73b6a. The previous verification baseline was 315 SQLite tests, 314 MySQL passes and one engine-specific skip, and 26 frontend and Electron tests. O.6G.3 preserves the local work and changes no migration, package, Void behavior, report calculations, or operating data.

## Refund workspace

- The shared O.R./POS F6/MISC workspace keeps original transaction status, prices, and the original quantity, Void, and remaining columns. The existing Remaining column keeps its Void meaning. The Refund dialog uses the backend's separate Refundable Qty. Historical Refund details show the actual refunded quantities.
- Cash details show Original Sale, Total Refund, and authoritative Refundable Amount when review is permitted. Only recorded Refunds have a status badge, amber for Partially Refunded and green for Fully Refunded. Payout status is separate. The backend's safe message explains unavailable Cash posting.
- Credit and Credit MISC without Refund history omit the workspace, including fully paid Credit. Authorized historic Refund history, payout confirmation and documents remain available when Credit Refund records exist.
- The selection table follows Partial Void conventions and supports direct entry of two-decimal quantities. Full Refund selects all remaining eligible quantities and edits switch to explicit Partial selection. A reason is required. Optional restock starts at zero, hides when off and clears its plan on toggle off. Only eligible Product quantities may be restored.
- The authoritative signed preview lists historical items, prices, Refund quantities, optional restock, Senior Discount and total. The backend now adds remaining economic cents to the signed draft. A changed preview must be reviewed again. The previous reason and selections are preserved after a stale response.
- **Record Refund** creates the pending cash payout. The same dialog advances to **Confirm Cash Handover**, which requires an explicit acknowledgement and handover reference. If Accounting Refund Funds apply, the original remittance stays complete. Closing the dialog leaves the recorded obligation in Refund History. Unremitted Cash remains held according to existing remittance rules.
- History shows processor, date, record status, payout status, details, and one View Details action. Authorized pending payouts open the handover controls directly, with the full record and items expandable. Handover completion displays the Refund Number, cash amount, returned cash and Print Refund Receipt. Historical Credit financial fields remain in the corresponding historical displays.
- A lost Refund response retains the exact in-memory request. An uncertain payout checks the current authorized record and reuses its separate request identity when confirmation is still needed. Session changes clear drafts and outstanding identities. After a restart or session replacement, reconcile from authorized history before attempting a new write. Software cannot verify a physical handover.

## Manual UI feedback

The Refunds header shows status only for partial or full Refunds. The green Refund History and red Process Refund actions are grouped on the right, above the three aligned Cash figures. Process Refund still follows backend eligibility. Refund Qty and Restock Qty show their own exact limits, red borders and the shared shake animation, which respects reduced-motion settings. Invalid values prevent preview and review until corrected. The selection header puts Full Refund on the right in red, the inventory opt-in is bold red, and Restock Qty feedback appears on a single line to the right of the fixed-width input.

## Refund documents

New Cash documents use the established University Homestay header, current authorized Refund record, historical item prices and quantities, explicit Cash totals, applicable allocated Senior Discount, restock, reason, and actual processor. Pending Refund Records show confirmed cash of zero and the outstanding obligation. Confirmed Cash Refund Receipts include actual handover reference, confirmer and timestamp. Historic Credit retains its debt reduction and cash semantics. Typed IPC, fresh bearer-authorized fetch, text escaping, print cancellation and Manila time with Page X of Y are retained.

## Implementation files

- `frontend/src/features/refunds/RefundWorkspace.tsx`, `RefundDraftDialog.tsx`, `refundSelection.ts`, `refundPresentation.ts`, `refund.css`, and `frontend/src/types/refund.ts`
- `frontend/electron/ipc/refundDocument.ts`
- `backend/app/Services/RefundDraftCalculator.php` adds the signed, server-calculated remaining economic total. Settlement math, stock writes, locking, authorization, and payout rules are unchanged.
- `frontend/tests/refund-workflow.test.mjs`, `frontend/tests/printing-ipc.test.mjs`, and `backend/tests/Support/refund-ui-fixtures.php`

## Verification

- Laravel Feature suite passed **315 SQLite tests / 3,762 assertions** and **314 MySQL tests / 3,757 assertions** with one expected SQLite-specific skip. PHP 8.3 Pint passed for the phase PHP files. Frontend and Electron passed **31 tests**. TypeScript and the production Electron build passed.
- Independent MySQL operations observed real InnoDB contention for Refund, payout, Void, remittance, inventory and authorization races. The final integrity audit found zero anomalies across 24 Refunds, 24 payout obligations and six restoration movements. The disposable MySQL schemas were removed.
- Native Electron connected to the isolated Laravel server. Regular fractional Partial, repeated Partial, Full, Senior Cash, Cash MISC, eligible prior Partial Void with explicit restock, separate remitted funding, closing and resuming pending payout, and lost Refund and payout responses were exercised. Native layout bounds were checked at 1920×1080, 1366×768, and 1024×640. The smallest-size capture was inspected. Accounting showed read-only history. Cashier opened the same history with POS F6 and had no posting or handover control. Admin opened the Annex fixture. Production and Costing preview calls returned HTTP 403. Escape closed the top Refund dialog. A competing recorded Refund invalidated the open preview and the form preserved the reason. A foreign-Station Manager request was denied, and fully paid Credit and Credit MISC preview requests returned HTTP 409.
- Electron generated and verified seven PDF scenarios. The pending Cash Record and confirmed Cash Receipt contain their respective authoritative amounts. Legacy debt-only and mixed Credit documents retained the Credit fields. A 40-line Cash Refund spanned 10 pages, preserving every line. Each page contains actual Manila print time and its Page X of Y. PDFs and IPC tests verify document preparation. Physical Epson output and driver-specific native cancellation remain for release verification.

## Isolated manual test setup

Use two dedicated PowerShell windows from the POS checkout. Only those processes inherit the lab settings. Before switching environments, sign out and quit the normal Electron app so its profile and normal API session stay separate. Prefer signing in with a dedicated Electron profile as shown below.

Run from `backend` in the first window. Use the installed project-compatible PHP.

```powershell
$env:APP_ENV = 'testing'
$env:DB_CONNECTION = 'sqlite'
$env:DB_URL = ''
$env:DB_DATABASE = Join-Path $env:TEMP ('pos-refund-ui-' + [guid]::NewGuid().ToString('N') + '.sqlite')
$env:APP_CONFIG_CACHE = $env:DB_DATABASE + '.config.php'
$env:APP_KEY = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA='
$env:CACHE_STORE = 'array'
$env:SESSION_DRIVER = 'array'
$env:LOG_CHANNEL = 'stderr'
$env:REFUNDS_CASH_BEFORE_REMITTANCE_TESTING = 'true'
$env:REFUNDS_ACCOUNTING_FUNDED_TESTING = 'true'
$env:REFUNDS_COMPLETE_ELIGIBILITY_TESTING = 'true'
New-Item -ItemType File -Path $env:DB_DATABASE
php artisan migrate --force
if ($LASTEXITCODE -ne 0) { throw 'Isolated migrations failed.' }
php tests/Support/refund-ui-fixtures.php
if ($LASTEXITCODE -ne 0) { throw 'Isolated fixtures failed.' }
php artisan serve --host=127.0.0.1 --port=8803 --no-reload
```

The unique APP_CONFIG_CACHE path bypasses any cache from the regular checkout. The capabilities are defined in `backend/config/refunds.php`, default to false, and require Laravel environment `testing`. Cash-before-remittance and Accounting-funded flags gate their respective funding and confirmation paths. Complete eligibility enables the expanded scenarios and optional restoration.

Run from `frontend` in the second window. Build against the isolated loopback API and open a dedicated profile.

```powershell
$env:VITE_API_BASE_URL = 'http://127.0.0.1:8803'
npm.cmd run build
if ($LASTEXITCODE -ne 0) { throw 'Isolated Electron build failed.' }
$refundProfile = Join-Path $env:TEMP ('pos-refund-ui-profile-' + [guid]::NewGuid().ToString('N'))
& .\node_modules\electron\dist\electron.exe . "--user-data-dir=$refundProfile"
```

Use password `password` with these synthetic accounts.

| Account | Role | Station |
|---|---|---|
| manager@refund.test | Manager | Main Gate Lab |
| annex@refund.test | Manager | Annex Lab |
| admin@refund.test | Admin | Global |
| cashier@refund.test | Cashier | Main Gate Lab |
| accounting@refund.test | Accounting | Main Gate Lab |
| production@refund.test | Production | Main Gate Lab |
| costing@refund.test | Costing | Main Gate Lab |

Manager or Admin opens **O.R Transactions → View Details → Process Refund**; **MISC Orders → View Details** covers MISC. POS users can use **F6 → View Details → Refund History** according to authorization. Accounting and Cashier use their respective authorized read-only history. Use **Pending Refund Payouts** or **Refund History → View Details** to revisit a pending payout.

| Search Order | Fixture |
|---|---|
| LAB-PARTIAL | Try 1.25, then 0.75 as a repeated partial |
| LAB-FULL | Regular Cash with all 10 units remaining |
| LAB-SENIOR | Regular Cash with a ₱50 historical Senior Discount |
| LAB-MISC | Cash MISC with original payer and reference |
| LAB-VOID | Two units voided. Full Refund covers eight units. Try 1.25 restock |
| LAB-PENDING | Already recorded 1-unit Refund with a ₱50 pending payout |
| LAB-REMITTED | Completed-remittance state, requiring separately authorized funding |
| LAB-CREDIT / LAB-CREDIT-MISC | Fully paid Credit sale and unpaid Credit MISC |
| LAB-ANNEX | Station isolation |
| LAB-LONG | 40 historical lines for print pagination |

To restore the normal setup, stop the lab API with Ctrl+C, quit the lab Electron instance, and close both dedicated shells. These actions discard their temporary flag values. Open fresh shells and run the normal backend and Electron commands. If using built output, rerun `npm.cmd run build` in a fresh frontend shell so it uses the normal API settings. The isolated SQLite file and profile can be removed by their exact paths after testing. The regular `.env`, cache, and MySQL data require no reset.

## Evidence and next step

Graphify refreshed to 2,791 nodes, 7,943 edges, and 151 communities.

- O.R. Transaction Details (`refund-ui-o6g3/01-or-transaction-details.png`)
- Process Refund (`refund-ui-o6g3/02-process-refund.png`)
- Senior Discount review (`refund-ui-o6g3/03-senior-discount-review.png`)
- Cash Handover (`refund-ui-o6g3/04-cash-handover.png`)
- Refund Completed (`refund-ui-o6g3/05-refund-completed.png`)
- Refund History (`refund-ui-o6g3/06-refund-history.png`)
- Pending Refund Record (`refund-ui-o6g3/pending.pdf`)
- Confirmed Cash Refund Receipt (`refund-ui-o6g3/ordinary.pdf`)

The automated evidence is from the implemented local application and synthetic financial fixtures. The isolated API and Electron profile were stopped after verification, and the normal frontend build was restored. Review the generated screenshots and Electron PDFs, then provide feedback before O.6G.4. Stakeholder cash funding and handover approval, hardware verification, and manual acceptance remain outstanding.
