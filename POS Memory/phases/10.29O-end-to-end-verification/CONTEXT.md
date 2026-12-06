# Phase 10.29O — Final End-to-End Verification

This report records the phase verification baseline. For the later requirement to set a Station selling price before confirming Production, see [[references/production|Production Workflow]].

## Status and environment

The Phase 10.29A–N.3 implementation is feature-frozen. Automated verification passed, and the live Electron walkthrough passed selected checks for all six roles. Deployment preparation is conditional. Stakeholder acceptance, historical upgrade and recovery testing, installation, and required physical printing remain separate gates.

Verification used Windows, PHP 8.2.12 with BCMath, Laravel 12.69.2, Node 22.14.0, Electron 44.4.5, SQLite in memory, and local MySQL 8.0.46. Full MySQL tests, concurrency workers, migrations, seeding, and live acceptance used disposable schemas. The live build used a loopback API and isolated Electron profile. Only read-only checks ran against the configured development database.

## Six-role acceptance

| Role | Landing and authority | Live Electron evidence |
| --- | --- | --- |
| Admin | Dashboard, global authorized scope | Seven KPI cards, Station selector and column, shared five-card Sales Report and Excel action |
| Manager | Dashboard, assigned Station | Seven KPI cards including Active Cashiers, no Station selector or table column, shared report without the existing UI export action |
| Cashier | Cashier Home, assigned-Station POS | Entered POS, added Tilapia, checked F11 visibility and dismissal, and verified the cart survived a blocked checkout request |
| Accounting | Accounting Dashboard, assigned-Station finance | Four KPI cards, Credit Monitoring, five-card Sales Report with Excel action and no Station column |
| Production | Production, assigned Station and own records | Production workspace with variance status and safe redirect when opening Daily Reading |
| Costing | Product Management, assigned-Station operations | Daily Reading and Cashier Report, with denied direct POS navigation returning to Product Management |

Live account switches passed through Logout and Login between roles. The automated route matrix checks sidebar visibility and direct routes. On the live renderer, the probe checked widths and non-overlapping KPI card rectangles at 1366×768 and 1920×1080 emulated viewports for the Admin/Manager dashboards and shared Sales Report. Accounting cards were checked at 1366×768. These checks cover selected page content and layout. Native window resizing, broad dialog layout, and a complete interactive keyboard walkthrough remain pending.

## Integrated two-Station workflow

The live HTTP probe signed in with the six seeded roles. One Product, Tilapia, sold for ₱150/kg at Station A and ₱180/kg at Station B. Station A remained at 10 kg after Draft and submission. Costing confirmed 48 of 50 kg once and recorded −2 kg variance. Stock rose to 58 kg and fell to 55 kg after Cash and Credit checkout. A shared Customer's ₱500 limit rejected a cross-Station sale that would exceed it. Station A Accounting saw ₱300 of receivables and Station B Accounting saw ₱180. A foreign payment was denied. Activating a new Station A Price rejected a stale cart and preserved the posted ₱150 historical line Price.

Full suites cover same-Station legacy Pending Product approval, active Product and Price checks, authorized Production posting, new Product creation, unpriced stock, inventory movements, receipt and O.R. snapshots, Senior count validation, Cash and Credit MISC, full and partial voids, Credit Payments, remittance, and previously reported Delivery records. Current Production product creation follows the existing approved Product workflow. Legacy pending requests still require approval before stock can post. Unpriced confirmed stock can exist and needs a valid active Station Price to sell.

## Report reconciliation

Admin and Manager's seven-card dashboards use active Manila-day sales and role-specific operational metrics. Accounting's four cards use remaining debt, posted payments, distinct Customers, and all-date eligible Cash. Sales Report preserves historical count and separates net regular Cash, regular Credit, and MISC. Daily Reading matches equivalent net sales and counts active Orders. Cashier Report excludes MISC and uses recorded Station ownership and historical Prices. Generated Excel tests verify authorized rows, metadata, summary values, worksheet count and header filter. Manager's existing API export and Admin/Accounting UI export scopes remain intact.

## MySQL concurrency

Each race observed two independent waiting InnoDB sessions before release.

| Scenario | HTTP | Result |
| --- | --- | --- |
| Insufficient stock and sufficient stock | 201/422 and 201/201 | Correct Order and movement counts; one and three units left respectively |
| Cross-Station Customer credit limit | 201/422 | Only one sale fits the global ceiling |
| Concurrent Credit Payments | 201/409 | One repayment, no overpayment |
| Shared daily O.R. | 201/201 | Distinct consecutive numbers |
| Price change and checkout | 201/409 | Stale cart rejected |
| Payment and full void | 200/409 or 201/409 in separate runs | Exactly one operation applied |
| Repeated void and void versus remittance | 200/409 each | Only one valid operation in each race |
| Duplicate Production confirmation | 200/409 | One 5-unit posting and one movement |
| Concurrent first Production stock | 200/200 | One new 7-unit balance with both movements |

The cases run through the existing `backend/tests/Support/financial-concurrency.php` probe. No write-path code changed in this phase.

## Database, migration and integrity

- The current development ledger matches all 22 checked-in migrations. Physical inspection confirmed Product approval columns and relationships, Station Price relationships, User Station key, Production Date, compatibility tables and two-decimal quantity/monetary fields. Fresh MySQL migrate and seed worked without manual repairs, and all six seeded accounts authenticated.
- The read-only audit counted six users, one Station, two Products, two Orders, three Order Items, zero Credit Payments, two Production records, two Prices, two stock balances and nine movements. Thirteen anomaly queries returned zero flags. The absence of payment rows limits conclusions about existing payment history.
- The canonical baseline uses consolidated creation migrations per Phase 10.29C.1. No general in-place upgrade of a pre-reconciliation, data-bearing schema was exercised. Backup and restore were reviewed as prerequisites and were not executed.

## Security, printing, and network behavior

The live probe reproduced a P1 startup/configuration issue: a configured API on an alternate port was blocked by the old hard-coded renderer connection policy. The Vite build now permits just the configured HTTP(S) API origin in addition to the renderer itself. The focused build-policy test covers a non-default origin and invalid schemes/credentials. The live walkthrough passed with a non-default loopback API port after this fix.

The source and tests cover Sanctum expiry and revocation, password confirmation, role and Station API checks, blocked foreign records, recipient-only notifications, stale session and export isolation, sandbox, context isolation, disabled Node integration, and the typed printing IPC. These are scope-limited checks. Review the actual target with a persistent private APP_KEY, debug disabled, authorized DB credentials, and no development accounts.

Automated Electron tests cover receipt and report rendering, print payload validation, visible-dialog dispatch behavior in the mock, missing printers, driver errors, cancellation and overlapping jobs. The native Windows dialog and physical Epson paper output remain pending. No Epson LX-310 queue was returned in this session, and no print job was sent. Cash drawer activation and Audit Logs remain deferred.

Blocking the checkout request in the isolated Electron session displayed `Unable to connect`, preserved the cart, and withheld the receipt. Outage recovery after the server receives a request remains pending. If connectivity is lost after submission, reconcile Order history before retrying.

## Final acceptance matrix

| Module and scenario | Expected | Automated | MySQL | Live Electron | Hardware | Stakeholder | Evidence and remaining issue |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Login, logout, role routes | Correct landing and role restrictions | PASS | PASS | PASS | NOT APPLICABLE | PENDING | Six live roles; expired-session behavior tested automatically |
| Station and Production | Authorized draft, confirmation, variance, exactly-once stock | PASS | PASS | PENDING | NOT APPLICABLE | PENDING | Real HTTP lifecycle and Production screen verified. Manual editing dialogs pending |
| POS and Accounting scope | Station Price and stock, global credit ceiling, isolated receivables | PASS | PASS | PENDING | NOT APPLICABLE | PENDING | Two-Station live HTTP, POS and Credit Monitoring verified. Full payment dialog walkthrough pending |
| Dashboard and Sales Report | Correct scoped KPIs and row presentation | PASS | PASS | PASS | NOT APPLICABLE | PENDING | Live cards, scope controls, columns and checked viewports |
| Financial lifecycle and reporting | Exact discounts, credits, voids, remittance and reports | PASS | PASS | PENDING | NOT APPLICABLE | PENDING | API reconciliation, workbook inspection and live report screens verified |
| Notification and session isolation | Recipient and account boundaries | PASS | PASS | PENDING | NOT APPLICABLE | PENDING | Live sign-out and sign-in checked. Notification deep-link interaction pending |
| Print software and physical output | Valid jobs and readable paper | PASS | NOT APPLICABLE | PENDING | BLOCKED | PENDING | Mocked IPC evidence; target Windows dialog and physical Epson output needed |
| Clean install and legacy upgrade | Reproducible install and safe upgrades | PASS | PASS | PENDING | NOT APPLICABLE | PENDING | Fresh seeded API and built Electron startup passed. Installer and legacy upgrade pending |

## Stakeholder decisions and deferred work

| Policy | Current rule or release decision |
| --- | --- |
| Customer credit-limit editing | Admin and Accounting may edit one global limit. Manager cannot change it. |
| Customer activation | The current Admin, Accounting, and Manager endpoint changes global activation. Inactive Customers can settle existing debt. Obtain operator sign-off on this workflow during acceptance. |
| Confirmed stock without an active Price | Stock can post. POS checkout requires an active price for the selling Station. |
| Historical Daily Reading after a void | Regenerating the report reflects later recorded voids on the original Manila sale date. It retains the historical sale snapshots. |
| Pending operational decision | Confirm the release and workstation rollout scope, including which target Stations require Epson paper output. |

Cash drawer execution, broader Audit Logs, the legacy Delivery role and receiving workflow, Privilege and Privilege Assignment, Monthly End Inventory, and Inventory Reconciliation remain deferred. See [[references/deferred|Deferred work]].

## Deployment blocker register

| Gate | Severity and evidence | Owner / required evidence | Deployment impact |
| --- | --- | --- | --- |
| Stakeholder sign-off | Acceptance gate; controlled walkthrough is not sign-off | POS owner and role operators confirm approved workflows | Required for go-live approval |
| Workstation packaging and configuration | Deployment prerequisite; production bundle only | Deployment owner verifies workstation install, production endpoint and configuration | Required before workstation rollout |
| Backup, rollback, legacy upgrade | Deployment prerequisite; clean install verified, historical upgrade and recovery pending | Database administrator validates backup and restore and rehearses any applicable upgrade on a protected copy | Required before touching a data-bearing target |
| Physical Epson output | Hardware gate; no matching queue, no authorized print job | Site operator verifies driver, queue, paper, receipt and Daily Reading output | Blocks any rollout that requires printed output |

Feature implementation **Complete**. Automated verification **Passed**. Database readiness **Partial** for historical upgrades, clean install verified. Security **Passed within tested scope** after the origin fix. Live Electron **Partial** with six role walkthroughs and selected automated UI checks. Physical printing **Blocked in this session**. Stakeholder acceptance **Pending**. Deployment preparation **Conditional**.

## Final automated results

- Full Laravel Feature suite on SQLite and isolated MySQL each passed **252 tests with 2,349 assertions**, up one regression case from the phase brief baseline.
- Eleven genuine concurrent MySQL checks passed, including nine financial and two Production cases.
- All **12 frontend/Electron tests**, Pint, TypeScript, Electron build, and `git diff --check` passed.
- Graphify refreshed to 2,216 nodes, 6,211 edges, and 145 communities.

No new workflow is activated. Retain the established global Customer policy, unpriced stock behavior and authoritative snapshot rules. Obtain the operational evidence above before authorizing rollout. Keep this change set uncommitted and unpushed for review.
