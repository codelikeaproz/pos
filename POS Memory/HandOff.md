## Phase 10.29O.7D — Administrative and Authentication Audit Logging

O.7A through O.7D are accepted. [[phases/10.29O.7E-audit-logs-ui-read-export/CONTEXT|Phase 10.29O.7E]] implements the Audit Logs workspace, authorized reads and Excel export. Use its isolated acceptance lab for developer review. O.7F remains the next Audit Logs phase pending that review. BIR Phase 10.30 remains on hold.

The Audit Logs toolbar now matches Sales Report. Use Search, Period and Admin Station, with custom dates shown on demand and Export Excel in the header. The detail dialog follows O.R. Transaction Details, and Employee cells show the name alone.

Open **System → Logs**. The sidebar and page heading use Logs. Licensed local previews use Shield Checkmark for System, Document Log for Logs, and Broom Sparkle for Spoilage. Their fallbacks are Lucide Shield Check, Lucide Clipboard List, and the free Jiggicons Broom, respectively.

SQLite passed 347 tests. Isolated MySQL 8.0.46 passed 346 tests with one SQLite-only skip. Seven new administrative contention scenarios passed, and the Refund integrity audit found zero anomalies.

## Station icon, Refund pagination, and report printing

Accounting can open Reading under Reports and print the assigned Station's figures. The Station selector remains Admin-only. Credit Monitoring, Daily Reading, and Cashier Report use matching 7.5 pt Courier New for the generated timestamp and page numbering. See [[references/accounting|Accounting]] and [[references/printing|Printing]].

Station Management uses the licensed Online Store icon in the local preview and a free Home icon in production. Refund Transactions and Today’s Refunds have independent page and row-size controls. Totals still use the full applicable filter or Manila day. See [[references/role-workspaces|Role workspaces]] and [[references/reporting|Reporting]].

The developer reviewed the restarted isolated Electron lab and approved these refinements. The full SQLite suite passed 339 tests and 4,408 assertions. All 48 frontend tests, TypeScript checks, and the Electron build passed. The lab confirmed Accounting Reading access for the assigned Station.

## Sidebar and Sale Remittance refinements

The sidebar uses the selected Jiggicons for local development, with free animated fallbacks for production. See [[references/role-workspaces|Role workspaces]] for the mapping and licensed preview setup. The red Remit action spans the selected-Order summary below its totals. See [[references/accounting|Accounting]] for the existing remittance rules.

The sidebar lab uses a copy of the existing fixture database and a separate Electron profile. Set the renderer API base to the lab server origin. The client adds the API path. The lab sign-in check, all 48 frontend tests, and all 339 backend SQLite tests passed. The default backend test command uses the tracked Feature suite.

## Phase 10.29O.7C.1 — Concurrent Duplicate Item Code Error Handling

The Product create endpoint returns the existing Item Code validation response when the database rejects a concurrent duplicate. See [[phases/10.29O.7C.1-concurrent-item-code-error-handling/CONTEXT|Phase 10.29O.7C.1]]. O.7C and O.7C.1 were accepted in the O.7D authorization.

## Phase 10.29O.7C — Operations Audit Logging

Product, Price, Production, authorized stock adjustments and Spoilage record audit events. See [[phases/10.29O.7C-operations-audit-logging/CONTEXT|Phase 10.29O.7C]] for coverage and verification. SQLite passed 336 tests. MySQL passed 335 tests with one expected SQLite-only skip. The developer authorized O.7C after O.7B. O.7D was authorized and is recorded above.

## Phase 10.29O.7B — Financial Transaction Audit Logging

Checkout, Credit payments, ordinary Voids, Refund recording, cash handover and remittance use the same transaction for the business writes and audit entry. See [[phases/10.29O.7B-financial-transaction-audit-logging/CONTEXT|Phase 10.29O.7B]] for payloads and coverage. SQLite passed 333 tests. MySQL passed 332 tests with one expected skip, 44 concurrency scenarios and a Refund integrity check. The developer subsequently authorized O.7C.

## Phase 10.29O.7A — Audit Log Foundation

The foundation and its verification are recorded in [[phases/10.29O.7A-audit-log-foundation/CONTEXT|Phase 10.29O.7A]]. The developer accepted O.7A and authorized O.7B.

## Phase 10.29O.6H — Application stability and sidebar navigation

The developer accepted [[phases/10.29O.6H-application-stability-sidebar-refinement/CONTEXT|Phase 10.29O.6H]] and reported no regressions. Phase 10.29O.7A — Audit Log Foundation is next. The [[references/deferred|Deferred Work Register]] records the remaining release gates.

The approved cleanup removed unreferenced frontend components, styles, and helpers, plus the unrouted Tax Configuration controller and request. A separate cleanup removed eight unused inverse relationship methods on `User`, `Item`, and `TaxSetting`. Database tables, foreign keys, and registered routes were preserved. The legacy tax model and stored data remain available for historical compatibility.

- [[references/role-workspaces|Role workspaces]] covers the Windows title bar, workspace branding, and silent Jiggicons.
- [[references/pos-keyboard|POS keyboard and layout]] covers the larger POS typography, footer shortcuts, the F6 layout, and dotted shortcut entry. [[Database Schema]] contains the one-time shortcut column conversion for existing development databases.
- [[references/reporting|Reporting]] covers dashboard Refund pagination. [[references/printing|Printing]] records the report footer wording. [[references/refunds|Refunds]] and [[references/production|Production]] document the compact reference formats.
- [[references/application-errors|Application errors and recovery]] records the current fallback and approved later error-handling requirements.

The follow-up regression checks passed 323 Laravel feature tests and 48 frontend tests. PHP 8.3 Pint, TypeScript checking, and the Electron production build also passed. Existing development databases must apply the documented shortcut column conversion before saving dotted codes.

## Phase 10.29O.6G.5 — Final Cash-only Refund acceptance

[[phases/10.29O.6G.5-cash-refund-final-acceptance/CONTEXT|Phase 10.29O.6G.5]] records the preview expiry, role and Station verification, financial reconciliation, MySQL ledger audit, and the isolated lab. Operational Refund activation remains gated.

## Phase 10.29O.6G.4.2 — Unremitted Cash Refunds and Cashier Report

The revised Sales Report Excel export has two sheets, Sales Report and Refund Transactions. The lab workbook opened normally in Microsoft Excel 16 and reconciled 16 recorded sales and three Refunds to ₱6,675.00 before Refunds and ₱6,075.00 net. The phase context records the workbook, screenshots, compatibility changes, and manual acceptance status.

The developer accepted the final report print layout on December 15, 2026. Credit Monitoring, Daily Reading, and Cashier Report use the 28 mm CMU logo, 12 pt Arial identity text, a light gray 0.5 px line with a 1.5 px gap, and a dashed closing line above italic *Nothing Follows*.

The full Cashier Report opens on All Cashiers and can display and print an individual cashier within the authorized Station and period. The Admin Dashboard shows Void Sales for full and partial voids on orders from the current Manila business date. The latest verification covered 319 backend tests, 42 frontend tests, and all three Electron print buttons.

Sales Report uses eight equal KPI cards and a primary Export Excel button with its icon. O.R. Transactions uses a text-only primary Pending Refunds button. Its yellow count comes from the authorized queue total and updates after posting or cash handover.

Operational listings and POS F6/F7 now place the record count and date range above the table. All Dates displays the full matching range within the existing authorization and filters. When no records match, the summary displays All Dates. Sales Report, Cashier Report, and Daily Reading use the same on-screen date wording.

The six date-filtered sidebar lists open on This Month so their selected dates are visible even when empty. Period dates use uppercase month abbreviations. Sales Report, Cashier Report, and Daily Reading show selected dates while waiting for report results or required Station selection.

New Cash Refunds require unremitted regular Cash or Cash MISC. Historical Accounting-funded payouts and exact authorized replays remain available under the existing policy. Cashier Report, POS F11, and printed output retain the item sales table and financial summary. See [[phases/10.29O.6G.4.2-unremitted-cash-refunds-cashier-report/CONTEXT|Phase 10.29O.6G.4.2]] for the rules, verification, and Refund Lab.

The on-screen Sales Report shows eight Refund Transactions columns and the filtered Total Refunds across all pages. Sale Remittance shows confirmed Refunds beside Cash Amount. Pending Refund orders remain outside selection. Detailed payout evidence remains in authorized Refund History.

O.6G.4.1 now shows seven Admin and Manager Sales Overview cards, including Refunds Today, Sales Before Refunds, and Senior Discounts. All three Dashboards use Cash Ready for Remittance. A conditional warning distinguishes cash due to customers from the remaining value of held Orders. Accounting also shows separate pending payouts outside current remittance. The clean manual lab was reused.

## Phase 10.29O.6G.4.1 — Financial UI and clean testing lab

[[phases/10.29O.6G.4.1-financial-ui-simplification-lab-reset/CONTEXT|Phase 10.29O.6G.4.1]] supersedes the earlier KPI and sales summary presentation and both old manual labs. Developer financial UI review remains pending before O.6G.5.

## Phase 10.29O.6G.4 — Cash-only Refund reporting

O.6G.3 manual UI acceptance was reported by the developer. Read [[phases/10.29O.6G.4-cash-only-refund-reporting-reconciliation/CONTEXT|Phase 10.29O.6G.4]] for the financial presentation changes, scope, and isolated verification.

Refund History rows stay on one line. View Details opens the authorized pending handover directly. Closing leaves the payout pending.

Manual feedback applied in O.6G.3. The Refund summary is aligned, the green Refund History and red Process Refund buttons are right-aligned in the header, and each invalid quantity shows its own limit. The dialog puts Full Refund at the right in red and Restock Qty feedback inline. O.6G.4 remains pending.

## Phase 10.29O.6G.3 — Simplified Cash Refund UI and Receipt

The shared Cash-only workflow records the Refund and confirms cash handover in two explicit stages of one dialog. Pending payouts can resume from Refund History. The isolation procedure and verification evidence are in [[phases/10.29O.6G.3-simplified-cash-refund-ui-receipt/CONTEXT|Phase 10.29O.6G.3]]. O.6G.4 awaits developer feedback and explicit direction.

## Phase 10.29O.6G.2 — Cash-only Refund backend

New Refunds are restricted to eligible Cash and Cash MISC. Legacy Credit history, payout obligations and balances are preserved. See [[phases/10.29O.6G.2-cash-only-refund-backend/CONTEXT|Phase 10.29O.6G.2]] for the backend contract and isolated verification. The subsequent UI work is recorded above.

## Phase 10.29O.6G.1 — Cash-only Refund architecture

The revised scope allows new Refunds for eligible Cash and Cash MISC and preserves historical Credit data and ordinary Void rules. The read-only local audit found zero Refund records. Runtime behavior and operational gates are unchanged at this design checkpoint. See [[phases/10.29O.6G.1-cash-only-refund-architecture/CONTEXT|Phase 10.29O.6G.1]] for rules, source impact, and regression boundaries. O.6G.2 is next and requires explicit direction. Audit Logs and BIR remain on hold.

## Phase 10.29O.6F — Refund security and final verification

New Refunds require a signed, current settlement preview. Sensitive writes recheck current authorization and bearer session in the transaction. See [[phases/10.29O.6F-refund-security-final-verification/CONTEXT]] and [[references/refund-security-verification]] for evidence and limitations. O.7A remains pending explicit direction.

---

# University HomeStay POS

## Phase 10.29O.6E — Refund financial reporting and reconciliation

Period reports recognize posted Refunds separately from confirmed cash payouts. Current balances, remittance and pending obligations retain the recorded Station. See [[phases/10.29O.6E-refund-financial-reporting-reconciliation/CONTEXT]] for the report basis, release boundaries and verification. O.6F records the final technical verification.

## Phase 10.29O.6D — Refund UI and receipt printing

O.R. and MISC transaction details share a Refund workspace with backend-calculated previews, authorized history, optional restock, and separate payout confirmation. Refund documents print through the existing Electron dialog using the current authorized record. Operational capability gates remain in place. Next is O.6E reporting and reconciliation. See [[phases/10.29O.6D-refund-ui-receipt-printing/CONTEXT]].

## Phase 10.29O.6C.4 — Complete Refund eligibility and inventory restoration

The test-only backend adds deterministic historical discounts, Cash/Credit MISC, remaining eligibility after a valid Partial Void, and atomic explicit restock. Full Void, inconsistent discounted Partial Void history, incompatible Units, and inactive/unapproved Product restock are denied. Existing financial-only refunds can proceed with zero restock when otherwise eligible. Next is O.6D Refund UI and receipt printing. See [[phases/10.29O.6C.4-complete-refund-eligibility-inventory/CONTEXT]].

## Phase 10.29O.6C.3 — Collected Credit and remitted Cash

The isolated accounting-funded path reuses Cash Refund obligations and handover confirmation. It preserves original payments and completed remittances. Credit balances deduct debt reductions, and confirmed payouts are separate from pending obligations and historical collections. Operational funding and authority remain gated. Next is O.6C.4 complete eligibility. See [[phases/10.29O.6C.3-collected-credit-remitted-cash-refunds/CONTEXT]].

## Phase 10.29O.6C.2 — Cash Refunds before remittance

The test-only Cash Refund workflow records a separate pending payout obligation. The actual operator confirms handover with a separate request UUID and accountability reference. Pending payouts hold the affected remittance, and confirmed payouts reduce its amount. Operational Cash mutations remain disabled pending stakeholder approval. See [[phases/10.29O.6C.2-cash-refunds-before-remittance/CONTEXT]].

## Phase 10.29O.6C.1 — Debt-only Credit Refunds

Admin and assigned-Station Managers can post eligible debt-only Credit Refunds when explicitly enabled for isolated verification. The mutation defaults to disabled. Global Credit limits, payment limits, Credit Monitoring and Void account for the adjustment. Cashiers can view their own in-Station Refund history. The O.6C.1 restrictions are temporary. Continue with Cash before remittance after payout rules are confirmed. See [[phases/10.29O.6C.1-debt-only-credit-refunds/CONTEXT]].

## Phase 10.29O.6C — Refund review and posting hold

Refund eligibility and history now have Station-scoped GET endpoints. The internal draft calculator supports proposed full and partial amounts, including default-zero restock quantities. The user directed that all posting stay disabled, including debt-only Credit refunds. Resume the approved processing slice in O.6C before starting Refund UI and receipt printing. See [[phases/10.29O.6C-refund-processing-inventory-integration/CONTEXT]].

## Phase 10.29O.6B — Refund database and backend foundation

The additive Refund tables and internal eligibility and preview services are in place. Review uses the original Order Station, historical line amounts, recorded Void adjustments, previous Refunds, and retained Credit Payments. No Refund route or financial posting is active. Next is O.6C — Refund Processing & Inventory Integration, subject to the decisions and verification recorded in [[phases/10.29O.6B-refund-database-backend-foundation/CONTEXT]] and [[references/refunds]].

SQLite passed 293 Feature tests. Isolated MySQL 8.0.46 passed 292, with one existing SQLite-specific test skipped. The populated upgrade preserved the historical fixtures, and four concurrent connections received distinct Refund numbers.

## Phase 10.29O.6A — Refund planning

The Refund design and acceptance matrix were prepared for policy review. The O.6A baseline Laravel Feature suite passed with 285 tests and 3,080 assertions. See [[phases/10.29O.6A-refund-business-rules-architecture/CONTEXT]] and [[references/refunds]].

## Product Unit labels

Product Add and Edit uppercase the readable Unit label while typing and when saving. The shared Unit field offers default and previously saved units in one uppercase list and accepts new custom units. The Product table shows uppercase labels. Editing keeps the legacy internal Unit code, and Production accepts casing-only changes while retaining the unit recorded on each historical line.

Verified with 285 Laravel Feature tests and 3,080 assertions. PHP Pint, TypeScript, the Electron production build, and Git whitespace checks passed.

## Phase 10.29O.6 — Stakeholder Feedback & Print Standardization

Part C of [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]] requires uppercase Item Codes and Item Names. The shared form uppercases both fields immediately and Laravel normalizes them before validation and on save. The `items:normalize` command updates existing Item master codes and names in place and stops if codes would collide. Historical snapshots and Product identity are preserved. The legacy `items:normalize-names` command still updates names only.

Daily Reading presents pre-discount amounts after applicable voids, Subtotal, the count and amount of stored Senior Discounts, and the unchanged net TOTAL. Daily Reading, Cashier Report, Credit Monitoring and POS receipts share a Manila timestamp and actual page numbering in Courier New. See [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]].


## Phase 10.29O.5 — Credit Monitoring Print Report

Credit Monitoring supports Legal Landscape printing of filtered rows. The ten-column report and the on-screen table both use the Order’s recorded Station in place of Order No. Electron fetches authorized data from Laravel. The print footer uses Manila time and page numbers. See [[phases/10.29O.5-credit-monitoring-print/CONTEXT|Phase 10.29O.5]].

## Phase 10.29O.4G — Full Manager Operational Authority

Production draft follow-up includes current-revision checking, explicit removal of unfinished drafts, protection against empty saves and duplicate clicks, and a solid red confirmation action. The draft columns now live in the original item_deliveries migration. The requested local clean rebuild and seed succeeded. The isolated Electron walkthrough verified editing quantity 20 to 10, submission, empty-save protection and draft removal.

[[phases/10.29O.4G-full-manager-operational-authority/CONTEXT|Phase 10.29O.4G]] supersedes the earlier O.4A–O.4F restrictions on Product creation, editing and approval, Production takeover and confirmation, global Customer Credit Limit editing, and local Production notifications. The earlier phase records describe their original behavior.


Managers can perform the supported Cashier, Accounting, Production and Costing operations under their own account. Operational and financial records remain scoped to the assigned Station. Global Product and Customer master operations are explicitly authorized. Managers may directly create approved Products in Product Management, create approved Products directly in Production, approve eligible legacy local requests including their own, and edit or change the active status of global Products. Station Price remains separate.

Managers can continue another employee’s local draft and confirm their own eligible submission. Continue Draft saves the takeover actor and timestamp on the first successful Manager edit or submission, and keeps the original recorder. Submission records the actual submitter. Draft edits use the draft revision and row lock. Confirmation keeps existing validation for approved active Products, compatible units, exactly one active positive Station Price, and notes for quantity variances. Only confirmed quantities post to stock.

Managers can set a shared Customer Credit Limit and use existing activation controls. Customer Management displays Station outstanding, while POS uses global credit capacity. Submission notices reach active local Costing users and Managers. Confirmation and variance notices reach the original recorder and active local Managers with recipient deduplication.

Admin-only system operations and protected accounts remain governed by the existing role boundary. Six roles, sixteen Manager modules and eight Manager Dashboard cards are retained. BIR Phase 10.30 remains on hold.


## Phase 10.29O.4F — Manager Authority & Security Verification

The verification phase checks the 16 Manager modules, backend authority, Station isolation, session revocation, financial reports, and transaction locking. Refer to [[phases/10.29O.4F-manager-security-verification/CONTEXT|Phase 10.29O.4F]] and [[references/manager-authority-verification]] for evidence and acceptance classification. The unapproved policy exceptions and deployment gates remain open. BIR 10.30 stays on hold.

## Phase 10.29O.4E — Manager Navigation & Dashboard Reconciliation

The Manager workspace now has 16 sidebar modules. The Dashboard has eight cards, including Active Cashiers and assigned-Station Pending Production. Daily Reading supports scoped historical dates, Refresh and Print. Cashier Report printing and existing operational actions remain available. See [[phases/10.29O.4E-manager-navigation-dashboard/CONTEXT|Phase 10.29O.4E]]. Next is O.4F Manager Authority & Security Verification.

## Phase 10.29O.4D — Manager Accounting Operations

Managers can record partial and full repayments of their Station’s Credit and Credit MISC Orders in shared Credit Monitoring. Payment history names the Manager who recorded it. Manager Customer Management shows Station outstanding and the POS picker uses global credit capacity. The global credit-limit edit policy remains pending. See [[phases/10.29O.4D-manager-accounting-operations/CONTEXT|Phase 10.29O.4D]]. Next is O.4E Manager Navigation & Dashboard Reconciliation.

## Phase 10.29O.4C — Manager Production & Costing Operations

Managers can create pending Product requests, approve eligible requests from other Users at their Station, and manage their Station’s Prices. They can create, edit and submit their own Production drafts and confirm another recorder’s eligible submission at their Station. Existing Price, unit and variance checks govern confirmation. The original recorder receives the result. See [[phases/10.29O.4C-manager-production-costing/CONTEXT|Phase 10.29O.4C]] for verification and open policies. Next is O.4D Manager Accounting Operations.

## Phase 10.29O.4B — Manager User Management

The shared User Management page now lets Managers list, filter, create, edit, reset passwords, reassign roles and change status for Cashier, Accounting, Production and Costing Users at their assigned Station. The server enforces Station assignment and protects Admin, Manager and foreign accounts. Staff role changes revoke existing tokens and preserve the User ID and historical actor references. See [[references/user-management]] and [[phases/10.29O.4B-manager-user-management/CONTEXT]]. The next phase is O.4C Manager Production and Costing Operations.

## Phase 10.29O.4A — Manager Role and Authority Revision

The Manager target is assigned-Station administration and authorized operational coverage for absent Cashier, Accounting, Production, and Costing staff, using the Manager’s own account. Existing Cashier Management still manages only own-Station Cashiers. This phase records the endpoint and workspace inventory and tightens staff mutations and existing Customer credit-limit protections. See [[phases/10.29O.4A-manager-authority-revision/CONTEXT]] for verification and open decisions. Phase 10.29O.4B covers subordinate User Management after review.

## Phase 10.29O.3 — Cashier Report Summary

Each Cashier Report group shows Subtotal, Senior Discounts, and the existing net Total on the shared page, in F11, and on authorized print output. Discount amounts come from stored eligible Orders and count once per Order. Daily Reading displays both dates in the Cashier Report format and retains its original categories and totals. See [[phases/10.29O.3-cashier-report-summary/CONTEXT]].

## Phase 10.29O.2 — Cashier Report Transaction Coverage

The shared Cashier Report, F11, and authorized print output include historical item rows from regular Cash, regular Credit / Utang, Cash MISC, and Credit MISC. The five columns and net cashier Total retain their existing semantics. Daily Reading, Sales Report, Dashboards, and financial writes retain their own rules. See [[phases/10.29O.2-cashier-report-transaction-coverage/CONTEXT]] for verification.

## Phase 10.29O.1 — POS Keyboard Navigation & Focus Management

POS starts at Product Search. The primary Tab route goes through Available Items, Current Order, Mode of Payment, and Pay. Arrow keys move through eligible rows, F9 makes the quantity flow keyboard-first and focuses Pay after a valid save, and F3 selects Cash and focuses Pay. F4 follows Customer selection. Cash amount confirmation and checkout require separate actions. Completed receipt and New Order flows return to Product Search.

See [[references/pos-keyboard|POS Keyboard Shortcuts]] for operation and [[phases/10.29O.1-pos-keyboard-navigation/CONTEXT|Phase 10.29O.1]] for verification and open checks.

## Production confirmation price requirement

Confirm Production is disabled until each line has exactly one active selling price above zero at the record's Station. Laravel enforces the same rule before posting stock. Already-confirmed records retain their history. Set a valid Station price for existing unpriced stock to make eligible products available in POS. POS shortcut assignment is optional for ordinary search and sale.

## Production product corrections

Costing Product Management shows the assigned Station's Shortcut Code before Item Code. Production Product Requests begins with Item Code. Production can edit Product details it entered at that Station while the Product is active and has no manual approval. Costing retains Station-scoped shortcut assignment. See [[references/production]].

## Phase 10.29O — End-to-End Verification

The Phase 10.29 feature set is stable in automated verification. React, Electron, Laravel and MySQL retain the six-role and authenticated Station boundaries, Station Price and inventory authority, and immutable financial history. The full suite passed on SQLite and MySQL, all eleven real MySQL races passed, and the isolated Electron build passed sign-in and selected workspace checks for all six roles. The renderer now permits the configured HTTP(S) API origin in its content security policy.

Deployment preparation is conditional. Obtain stakeholder acceptance, approve the workstation delivery and rollback plan, rehearse backup restoration and any applicable legacy upgrade on a protected copy, and verify physical Epson output if it is part of go-live. Cash drawer and Audit Logs remain deferred. See [[phases/10.29O-end-to-end-verification/CONTEXT]] for the acceptance matrix, environment, results, and owners of open items.

## Phase 10.29N.3 — Shared Sales Report KPI & UI Refinement

Sales Report shows Total Sales with its recorded transaction count, Cash / Product Sale, Customer Receivable, MISC, and Sales Adjustments. The report and Excel share one filtered backend summary. Admin retains the Station column. Manager and Accounting use assigned-Station context. See [[phases/10.29N.3-shared-sales-report-refinement/CONTEXT]].

## Phase 10.29N.2 — Admin & Manager Dashboard Refinement

Admin and Manager share four Sales Overview cards and three Operational Attention cards. Admin sees Pending Production and Manager sees enabled Cashier accounts at its Station. Sales reconcile with Daily Reading, while the sales table retains regular sale history and void status. See [[phases/10.29N.2-admin-manager-dashboard/CONTEXT]].

## Phase 10.29N.1 — Accounting Dashboard KPI Refinement

Accounting Dashboard shows Outstanding Receivables, Collections Today with the month-to-date amount, Customers With Balance, and Unremitted Cash Sales. The existing API computes each value within the authenticated Station for Accounting. See [[phases/10.29N.1-accounting-dashboard-refinement/CONTEXT]].

## Phase 10.29N — Navigation & Role UX Reconciliation

Sidebar and protected route guards share role metadata. Costing lands on Product Management and opens Production with Pending Confirmation selected. Accounts missing a required Station see an assignment message with account controls available. Late responses from a prior token cannot end a replacement session or deliver its predecessor's export. See [[references/role-workspaces]] and [[phases/10.29N-navigation-role-ux/CONTEXT]].

Price, Product Management, and User Management use Status column arrows to sort all matching records before pagination. The up arrow puts Active first, the down arrow puts Inactive first, and clicking the selected arrow restores the default order.

Costing now opens Product Management after sign-in. The former workspace URL redirects to Product Management for Costing.

## Phase 10.29M — Sales, Credit & Discount Regression

Added a shared checkout-to-report reconciliation fixture and an isolated MySQL concurrency probe. Sale Remittance now rejects a batch containing a fully voided Order under the existing lock. See [[phases/10.29M-sales-credit-discount-regression/CONTEXT|Phase 10.29M results and coverage]]. Next is Phase 10.29N — Navigation & Role UX Reconciliation.

## Phase 10.29L — Costing Cashier Report Access

Costing now sees Cashier Report under Reports, with assigned Station context and a Cashier filter. Existing report calculations, recorded Station ownership, historical item snapshots, and POS F11 behavior are preserved. See [[phases/10.29L-costing-cashier-report/CONTEXT|Phase 10.29L context]]. Next is Phase 10.29M — Sales, Credit & Discount Regression.

## Phase 10.29K — Accounting Station-scope reconciliation

Accounting uses its assigned Station for financial reads, payments, remittance, and exports. Shared Customer identities and credit limits remain global. Accounting sees Station outstanding balances without the global available-credit figure. See [[phases/10.29K-accounting-station-scope/CONTEXT|Phase 10.29K context]]. Next is Phase 10.29L — Costing Cashier Report Access.

## Daily Reading period filters and POS refresh

Daily Reading now loads automatically for Today, This Week, This Month, or an inclusive custom range. The printed snapshot shows the selected period. POS keeps the same cart-preserving inventory refresh behind an icon with an accessible label and tooltip.

## Phase 10.29J — Daily Reading Printing

Print Daily Reading uses the loaded authorized report and the visible Windows printer dialog. Electron Main validates and renders a monochrome PHP report using the selected driver's page size. Print dispatch does not open the cash drawer or write operational data. See [[phases/10.29J-daily-reading-printing/CONTEXT|Phase 10.29J context]]. Manual Electron and physical output verification remain pending. Next is Phase 10.29K.

## Phase 10.29I — Daily Reading

Admin and Costing can review Cash / Product Sale, Customer Receivable, and MISC counts and net amounts for one Station and Manila date. The report is computed and read-only. See [[references/daily-reading]] and [[phases/10.29I-daily-reading/CONTEXT|Phase 10.29I context]]. Next is Phase 10.29J — Daily Reading Printing.

## Phase 10.29H — Production Notifications & History

Production and Costing use recipient-owned notices with bulk read, unread counts, current Production links, and session-scoped refresh. Submission with no active Costing recipient remains pending for Admin review. Confirmation distinguishes exact and variance outcomes within the existing atomic posting transaction. The notification schema and historical Delivery records remain intact. See [[phases/10.29H-production-notifications-history/CONTEXT|Phase 10.29H context]].

Manual Electron verification is pending. Next is Phase 10.29I — Daily Reading.

## Current status — Phases 10.29E through 10.29G

- **10.29E — Production Entry.** Implemented. Production records quantities in Station-scoped drafts and submits them to Costing.
- **10.29F — Costing Production Confirmation & Pricing.** Implemented. Costing verifies quantities and variance, reviews Product details, and manages Station selling prices.
- **10.29G — Production Inventory Posting & POS Availability.** Implemented. Confirmation posts verified quantities atomically. POS enforces Station stock and price eligibility, and Refresh Items preserves the cart.

### Additional changes requested after phase implementation

- **Product catalog and approval.** Product Requests and the draft picker share the active approved catalog, including items created by Costing. New Production Products are eligible immediately. Production enters Item Code, Item Name, and Unit and supplies the quantity in the draft. Existing Pending Products keep their legacy approval path. The Production role’s Product Requests table omits the Approval column.
- **Station POS shortcuts.** Review Product requires a whole-number shortcut. The additive `station_item_shortcuts` migration enforces uniqueness within each Station. POS search and the shortcut directory use the cashier’s Station.
- **Price entry.** Costing can add an optional first Station price in Add Item. Add Price shows the selected item’s active Station price and disables a duplicate amount. Its Product picker shows item names. Production review can set a missing price, while changes to an existing price go through Price Management.
- **UI consistency.** Sidebar filter bars align search on the left and dates on the right. The Production Draft aligns Station with date and search with the red New Product action. Production and Costing reuse the Unit datalist. Confirmation uses compact quantity inputs, a red Match Reported Quantities action, and Product names without codes. The final confirmation dialog shows the posting message and any pricing warning. Product approval and price activation use check icons.
- **Development migration consolidation.** The two temporary migration files were removed after consolidating Product approval and Production Date in the original table definitions. The Station shortcut table is a separate additive migration for the later shortcut change.

Latest verification passed with **231 Laravel tests and 1,875 assertions**, Pint, TypeScript, and the Electron production build. Local MariaDB is reachable, and the Station shortcut migration is applied. Manual Electron walkthrough and Phase 10.29H — Production Notifications & History remain pending.

## Phase 10.29G Handoff — Production Inventory Posting & POS Availability

Development schema consolidation removed the two temporary Phase 10.29E migrations. Product approval is defined in the original Items migration and Production Date is defined in the original Item Deliveries migration. An earlier MariaDB startup failure blocked the reset at the time. The current migration ledger is reachable and shows all migrations applied, including the later Station shortcut table.

Production posting and POS checkout coordinate through Station and balance locks. The MariaDB probe passed same-record, shared-balance, first-balance, and checkout races. Run future concurrency probes on a dedicated MariaDB instance, because the earlier probe's temporary schema was on the shared XAMPP instance. POS can refresh Station items while keeping the cart. Manual Electron verification remains pending. See [[phases/10.29G-production-inventory-pos/CONTEXT|Phase 10.29G context]]. Next is Phase 10.29H.

## Phase 10.29F Handoff — Costing Production Confirmation & Pricing

Costing starts in Pending Confirmation at its assigned Station. The Production detail links Product corrections, explicit approval, and explicit Station Price changes to existing endpoints and preserves entered quantities during review. Confirmation checks active approval, units, confirmed quantities, and variance notes before posting stock. Unpriced approved stock can enter inventory and remains unavailable at POS until priced.

See [[phases/10.29F-costing-confirmation-pricing/CONTEXT|Phase 10.29F context]]. Next is Phase 10.29G.

## Phase 10.29D Handoff — Delivery-to-Production domain refactor (2026-12-03)

Production is now the active runtime domain. Laravel uses `ProductionController`, `Production`/`ProductionItem`, Production requests/resources, `/api/productions`, canonical states, reported/confirmed payload terms, `PRD-*` numbers, same-Station Costing confirmation, and `PRODUCTION` inventory movements. React uses `/productions`, Production types/service/page, Production navigation, updated notifications, and no Manager receiving UX. Production Station is server-authoritative; Draft/submission remain stock-neutral; confirmation retains locking, exact variance, rollback, note validation, and exactly-once posting.

The physical `item_deliveries`/`item_delivery_items` tables and legacy columns remain intentionally unchanged as a compatibility storage layer. This preserves historical IDs, `DEL-*` identifiers, snapshots, actors, notifications, and `DELIVERY` movements without a risky contraction migration. Old stored statuses translate at read time; no history is rewritten. Product approval and Station Price behavior remain separate.

Verification passed: focused Production API 10 tests / 91 assertions; full Laravel Feature suite 223 tests / 1,736 assertions; PHP 8.3 Pint; frontend TypeScript; Electron production build; MySQL migration status; physical MySQL compatibility-table/role/Station audit; and `git diff --check`. The live database currently contains zero Production/history rows and zero movements, so preservation is proven by the legacy-row compatibility test rather than live historical records. Manual Electron walkthrough remains pending. Next: Phase 10.29E — Production Entry.

## Phase 10.29C.1 Handoff — MySQL schema and Station assignment reconciliation (updated 2026-12-03)

The previously reported MySQL drift was no longer present when this phase began: physical inspection found all five Product approval columns and restrictive foreign keys, the required Station Price schema and index, and complete Station assignments. The database contained canonical disposable development data only. The stakeholder then confirmed the project remains in development and explicitly selected migration consolidation plus `migrate:fresh --seed`.

Product approval metadata now lives directly in `create_items_table`. The temporary `2026_12_02_000000_reconcile_item_approval_schema` migration was removed before commit. The development MySQL database was rebuilt from the consolidated migrations and canonical seed data; no Station was invented. Product approval behavior remains unchanged: fresh Products default Approved with nullable historical actors, while Production API creation starts Pending.

MySQL `migrate:fresh --seed` passed using the consolidated migration set. Post-rebuild inspection confirmed five approval columns, three restrictive approval foreign keys, Station Price constraints/index, one seeded User for each active role, zero Delivery users, and zero non-Admin users without a Station. The full Laravel suite passed with **241 tests / 1,943 assertions**; Pint, TypeScript, Electron production build, migration status, Graphify refresh, and `git diff --check` passed. No business behavior, package, commit, or push was introduced. See [[phases/10.29C.1-mysql-schema-reconciliation/CONTEXT|Phase 10.29C.1 context]]. Next: Phase 10.29D — Delivery-to-Production Domain Refactor.

## Phase 10.29C Handoff — Product approval and Station availability (2026-12-02)

Product identity remains global while Production-created requests carry creator and request Station metadata and start Pending. Costing may approve only own-Station Pending requests; Admin may approve globally. Costing/Admin creation starts Approved. Approval is separate from active status and creates no Price, inventory, movement, or Production confirmation. Product deletion is unavailable; Admin activation/deactivation preserves history.

Price options/writes, POS listing/shortcuts, Item Delivery selection/submission, and checkout now reject Pending Products. Checkout keeps Station-specific Price and stock authority and rechecks approval under its existing lock. Production sees its own requests and can edit only Pending ones; Costing sees all Approved Products and its own Station's Pending queue. The rollout gap recorded during this phase was reconciled by Phase 10.29C.1 through consolidated migrations, a development MySQL rebuild, and physical schema verification. See [[phases/10.29C-product-approval/CONTEXT|Phase 10.29C context]].

Automated verification: 240 Laravel feature tests / 1,939 assertions, Pint check, frontend TypeScript check, and Electron production build passed. `git diff --check` passed and Graphify was refreshed. Manual Electron role walkthrough remains pending; live MySQL schema rollout is completed by Phase 10.29C.1. No commit or push performed. Next: Phase 10.29D — Delivery-to-Production Domain Refactor.

## Phase 10.29B Handoff — Station-specific selling price (2026-12-02)

Selling-price authority is now `Price.station_id + Price.item_id`. Admin can filter, create, and reactivate history for any explicit Station. Costing receives its Station from the authenticated account, sees only that Station's history, and cannot broaden scope through query parameters, request payloads, or direct Price IDs. Manager, Cashier, Accounting, and Production remain denied.

POS listings and checkout select exactly one active Price for the signed-in POS Station. Missing or conflicting own-Station Prices make a Product unsellable; there is no cross-Station fallback. Stale-cart comparison includes Station, so another Station's price change does not invalidate the cart. Successful Order Items preserve the actual Station selling price as an immutable snapshot. Product Management no longer accepts or presents a global price.

Because the project remains in development, the Station foreign key and composite lookup index were folded directly into `create_prices_table`; nullable legacy `items.price` and `items.is_active` are defined directly in `create_items_table`. The two temporary `2026_12_02` forward migrations were removed, and the real development database was successfully rebuilt with `migrate:fresh --seed`.

## Phase 10.29A Handoff — Role and Station-scope architecture revision (2026-12-02)

Active roles are now Admin, Manager, Cashier, Accounting, Production, and Costing. `users.role` remains the only authorization authority. Admin remains global; `StationAccessService` treats every other role as Station-scoped and returns 409 when its Station is missing. Admin User Management requires Station for every non-Admin role, retains final-active-Admin protection, removes Delivery from role choices, and preserves Manager own-Station Cashier-only management.

The active Delivery role is replaced by Production without renaming or deleting the Delivery domain. The development database was rebuilt with Production and Costing directly in seed data, so no legacy role-transition migration remains. Existing Delivery-domain table names and relationships remain unchanged. At Phase 10.29A, Product approval, Daily Reading, and deep Accounting Station-query reconciliation were deferred; Product approval was subsequently implemented in Phase 10.29C.

## Sole active Admin role-lock follow-up 2026-11-26

Admin User Management now identifies the sole active Admin in its list response. Editing that account disables the Role selector and explains that another active Admin is required before the role can change. With two or more active Admins, Role remains editable. The existing transaction and locked backend last-Admin rejection remains authoritative against manipulated requests and concurrent changes.

## POS Available Items row selection follow-up 2026-11-26

Positive-stock Available Items rows are now pointer- and keyboard-selectable. Clicking a row, or pressing Enter/Space while it is focused, adds one unit through the existing validated cart path; repeated activation increments the same cart line. Zero-stock rows remain non-interactive. Shortcut, exact-code, and Enter-based item entry are unchanged.

## Phase 10.28G Handoff — Delivery notifications and history 2026-11-26

The existing operational notification system is retained and hardened. A successful submission creates one recipient-owned notification for every active Manager assigned to the target Station; no Manager is not an error. A successful receipt creates one notification for the original sender inside the receipt transaction. Rejected duplicate transitions create no duplicate notification, unread totals and mark-read remain recipient-specific, and notification navigation continues through normal Delivery authorization.

Delivery history is scoped before search, filters, counts, and pagination. Delivery sees only sender-owned records including Drafts. Manager sees only Pending/Received records targeting the authenticated Station and cannot discover or open sender-private Drafts. Admin remains global; Cashier and Accounting remain denied. Finalized detail now includes Item Code, sender/receiver, submitted/received timestamps, overall and per-Item notes, actual received quantity, signed variance, and result. No migration was required. See [[phases/10.28G-delivery-notifications-history/CONTEXT|Phase 10.28G context]].

Notification navigation was moved from the sidebar to a compact navbar bell for Manager and Delivery. The bell displays the current user's unread count and opens the five latest records in a dialog. Read/Unread is shown separately from the live Delivery state, so completed work clearly displays Received or Received with Variance instead of relying on the historical submission title. View All Notifications opens the full-width protected history page. Notification actions remain brand green because red is reserved for destructive/error actions. Pending Receipt column widths now prioritize Receiver Note over Quantity Received.

## Delivery global-scope User Management follow-up 2026-11-25

User Management now presents Delivery as a global role with no Station selector and submits `station_id = null`. Backend create/update already enforced null even when a manipulated Station ID was sent; regression coverage now proves both paths. Delivery destination continues to come from each Draft, not the User account. No migration was required.

UI follow-up: the global Station scope is shown as a full-width red-tinted notice. Delivery profiles omit Station entirely. Admin profiles show `Access Scope: Global Access`, and applicable Station/access cards span the full profile-detail width.

## Phase 10.28F Handoff — Delivery variance and inventory posting review 2026-11-25

Delivery variance is now consistently derived as `quantity_received - quantity_sent` using integer hundredths. Negative is SHORT, zero is MATCH, and positive is OVER. SHORT/OVER—including zero received when sent is positive—require meaningful Item-level notes. The pending receipt table provides a live preview, while the backend remains authoritative for variance, result, and final Delivery status.

Receipt locks the frozen target Station before existing Station balances, safely serializing first receipt assignment. Only positive physical received quantities increase `station_items.quantity` and create exactly one positive DELIVERY movement per Item. Zero receipt creates neither a balance row nor a zero movement. No ADJUSTMENT movement represents Delivery discrepancy. Existing atomic rollback and duplicate-finalization protection remain intact. No migration was required.

Focused verification passed with **62 tests / 638 assertions** and the full Laravel suite passed with **214 tests / 1,826 assertions**. Pint, frontend TypeScript, Electron production build, migration status, Graphify refresh, and `git diff --check` passed. Manual Electron MATCH/SHORT/OVER/ZERO walkthrough remains pending. See [[phases/10.28F-delivery-variance-inventory/CONTEXT|Phase 10.28F context]]. No commit or push was performed.

## Phase 10.28E Handoff — Delivery send and receiving workflow 2026-11-25

Item Delivery now has one explicit active lifecycle: `DRAFT → PENDING_RECEIPT → RECEIVED | RECEIVED_WITH_VARIANCE`. Draft create/edit remains stock-neutral. Submission locks and revalidates the target Station, nonempty lines, positive quantities, and active Items before freezing the record and notifying eligible Managers. Receipt confirmation remains Admin or target-Station Manager only and atomically stores actual quantities, derives the final state, posts actual stock and matching DELIVERY movements, records receiver metadata, and notifies the sender.

Duplicate submissions and receipts are rejected; finalized records are immutable. A simulated movement-write failure verifies complete rollback and safe retry. The Item Delivery UI uses consistent title-case states, explicit send/receive confirmation dialogs, loading guards, and authoritative detail reload after mutation failure. No migration was required.

Verification passed with **45 focused tests / 408 assertions** and **211 full Laravel tests / 1,777 assertions**. Pint, frontend TypeScript, Electron production build, migration status, Graphify refresh, and `git diff --check` passed. Manual Electron send/receive walkthrough remains pending. See [[phases/10.28E-delivery-send-receive/CONTEXT|Phase 10.28E context]] and [[references/delivery|Delivery Workflow]]. No commit or push was performed.

## Phase 10.28D Handoff — Delivery role access boundary 2026-11-25

Delivery remains a normal, non-Station-bound User with `users.role = delivery`. The existing Item Delivery implementation already enforced the target architecture: sender-owned list/search/pagination and direct details, own Draft edit/submit, no sender mutation after submission, Admin global access, target-Station Manager receiving, recipient-owned notifications, and stock posting only during approved receipt confirmation.

The Delivery sidebar is now grouped under Operations and the Item Delivery page uses sender-only wording. Focused negative coverage verifies authentication without a Station, inactive login denial, narrow Station/Item lookup, foreign Draft and submitted-record IDOR protection, sender-scoped pagination/search, receipt denial, zero inventory effect, and denial from unrelated modules. No migration or workflow redesign was required.

Verification passed with **29 focused tests / 213 assertions** and **204 full Laravel tests / 1,694 assertions**. Pint, frontend TypeScript, Electron production build, migration status, and `git diff --check` passed. Manual Electron role walkthrough remains pending. See [[phases/10.28D-delivery-role-access/CONTEXT|Phase 10.28D context]]. No commit or push was performed.

## Phase 10.28C Handoff — Manager operational access 2026-11-25

Manager operational access was reconciled to authenticated Station scope. Station Inventory, Spoilage, Credit Monitoring, and Sale Remittance now use the shared Station guard, including missing-Station denial. Manager Station selectors were removed from Station Inventory, Spoilage, and O.R Transactions; Dashboard and Item Delivery show assigned Station context. Manager navigation names Cashier Management, and the Accounting Dashboard frontend route matches backend role access. The established Customer Credit Limit and Credit payment restrictions remain in force.

The final reconciliation also moved direct O.R/MISC and Sales Report detail authorization onto `StationAccessService`. A Manager without a Station now consistently receives 409 even on direct detail URLs, while foreign-Station records remain concealed with 404. The focused direct-detail regression passed with **16 tests / 186 assertions**.

Search/filter presentation is also standardized across the operational sidebar pages. Transaction History, O.R Transactions, Credit Monitoring, Spoilage, Station Inventory, and Cashier Report follow the Sale Remittance layout with search or Period on the left and secondary filters grouped on the right, plus responsive stacking for narrow windows. Frontend TypeScript and the Electron production build passed after this UI-only change.

The Manager Report Spoilage modal displays the assigned Station in a disabled dropdown. This preserves the form layout without allowing Station changes; server-side Station enforcement remains authoritative.

Focused tests passed (59 / 570 assertions); the non-export backend suite passed (197 / 1,622). TypeScript, Electron build, and migration status passed. Manual role walkthrough and sandbox-limited Excel workbook reopening remain pending. See [[phases/10.28C-manager-operational-access/CONTEXT|Phase 10.28C context]]. No commit or push was performed.

## Phase 10.28B Handoff — Manager Cashier management 2026-11-24

Manager User Management is now explicitly Cashier-only and own-Station-only. `StationAccessService` denies a Manager without a Station before list/options/create or direct target operations. Existing server-forced Cashier role and Manager Station behavior remains authoritative against manipulated requests. Direct foreign Cashier, Admin, Manager, Accounting, and Delivery IDs cannot be shown, edited, deactivated, or reactivated. Deactivation revokes tokens and preserves history; User deletion remains unavailable.

The Manager UI is labeled Cashier Management and presents Role: Cashier plus the assigned Station as read-only context; Admin retains editable global Role and Station controls. Focused security coverage was added in `ManagerUserManagementApiTest`.

Verification passed with **53 focused tests / 279 assertions** and **197 non-export backend tests / 1,622 assertions**. The unchanged Excel-download test reached its file response but remained blocked by generated-file readability in the managed Windows sandbox. Pint, frontend TypeScript checking, Electron production build, migration status, Graphify refresh, and `git diff --check` passed. Manual Electron role walkthrough remains pending. See [[phases/10.28B-manager-user-management/CONTEXT|Phase 10.28B context]]. No commit or push was performed.

## Phase 10.28A Handoff — Manager Station scope foundation 2026-11-24

Manager remains the fixed `users.role = manager` role and requires one valid Station during User creation or role transition. `StationAccessService` now also protects the general Order list/detail and void paths: authenticated Manager Station scope overrides manipulated query parameters, foreign-Station Order IDs return 404, and a legacy Manager without a Station receives 409 instead of an unscoped result. Existing Dashboard, POS, inventory, Spoilage, Delivery receipt, Credit, O.R/MISC, remittance, and report scoping was retained. No migration or permission framework was added.

Focused verification passed with **66 tests / 587 assertions**; the full Laravel suite passed with **185 tests / 1,565 assertions**. Pint, TypeScript, Electron build, migration status, and `git diff --check` passed. The development-data audit found no Manager without a Station. Manual Electron role walkthrough remains pending. See [[phases/10.28A-manager-station-scope/CONTEXT|Phase 10.28A context]]. No commit or push was performed.

## Phase 10.26A Handoff — Privilege retirement finalized 2026-11-24

Privilege and Privilege Assignment are absent from active navigation, frontend routes/pages/types/API clients, backend routes/controllers/resources, User relations, authentication payloads, User Management, My Profile, tests, factories, and seeders. The final unused `Privilege` model, icon registrations, and profile CSS selector were removed. `users.role` remains the sole authorization authority for the already implemented Admin, Manager, Cashier, Accounting, and Delivery roles; this cleanup does not change any role scope.

The committed `privileges` and `user_privilege` migrations remain unchanged and their tables are legacy/inert. Active code does not read or write them. The current-user test deliberately asserts that no `privileges` field is returned. See [[phases/10.26A-privilege-removal/CONTEXT|Phase 10.26A context]].

## Phase 10.27 Handoff — 2026-11-24

Monthly End Inventory and its dependent Inventory Reconciliation workflow are removed from the active application. The sidebar entry, React route/page/service/types, Laravel routes/controller/requests/resource/models, Monthly End Excel exporter, and feature coverage are gone. Admin and Manager no longer have an active count, finalization, reconciliation, or Monthly End export path.

The clean development migration that created `monthly_end_reports` and `monthly_end_report_items` was removed on 2026-11-26. No forward drop migration was added and no destructive database rebuild was run automatically. Existing local tables remain until the developer explicitly runs a clean rebuild. Phase 10.22B and 10.22C documentation remains historical design evidence and is marked stakeholder-deferred.

Operational inventory behavior is unchanged: `station_items.quantity` remains authoritative, confirmed Delivery adds stock, SALE and Spoilage subtract stock, and VOID restores stock through the existing movement ledger. No replacement physical count, manual adjustment, or reconciliation workflow was introduced. See [[phases/10.27-monthly-end-removal/CONTEXT|Phase 10.27 context]] for the exact removal and verification record.
## Development Handoff

## Phase 10.26 Handoff — 2026-11-24

Phase 10.26 adds Manager and Delivery roles while making `users.role` the only active authorization authority. Privilege UI/API/business paths are removed; legacy privilege tables remain deprecated and inert. Managers are server-scoped to their assigned Station across Dashboard, POS, Station Inventory, Spoilage, Credit read-only history, O.R/MISC, remittance, active reports, Customer basic management, and own-Station Cashier management. Manager User writes are forced to Cashier and the Manager's Station. Phase 10.27 subsequently removed Monthly End access.

Item Delivery is now a two-party receiving workflow. Delivery/Admin senders create editable Drafts and submit them without changing stock. A target-Station Manager or Admin confirms actual quantities; SHORT/OVER notes are mandatory, and only confirmation posts actual received quantity to Station Inventory and a DELIVERY movement. Persistent recipient-scoped notifications connect submission to Manager review and confirmation back to the sender.

Delivery modal follow-ups use a cleaner Draft structure: Available/Selected Items remain side by side below Target Station, Available checkboxes stack as block rows, Item Code is hidden from the selection UI, and Sender Note is below the item area. Pending Receipt now uses a single aligned table for Item, Sent Quantity, Quantity Received, and row-level Receiver Note, with the Overall Receiver Note below it.

The existing Item Delivery create migrations now own the receiving schema directly; the temporary receiving alter migration was removed under the clean-development migration policy. A clean MySQL migration/seed passed and now provides all five role logins. The full Laravel suite passed with **193 tests / 1,654 assertions**; Pint, TypeScript, Electron production build, and Graphify passed/refreshed. Manual role/receiving checks remain in [[phases/10.26-operational-roles-delivery/CONTEXT]]. No commit or push was performed.

## Phase 10.25 Handoff — 2026-11-17

Phase 10.25 is implemented and stakeholder-accepted after manual logic testing on 2026-11-23. POS F8 preserves the current item cart and collects required Reference Number, Organization/Payer, and Description. Applying those details classifies the same authoritative checkout as a MISC Order. Amount is calculated from cart Items; Cash or Credit / Utang, Senior discount, current Prices, stock deduction, Inventory Movements, Station/cashier snapshots, shared O.R numbering, receipt preview, and printer output all reuse the existing Order flow.

POS F11 opens a current-Station Cashier Report. Admin/Accounting have a full report page with required Station selection. Manila Today is the default with Yesterday, This Week, This Month, and Custom Range. The refined report renders every matching cashier's Product table in one continuous report without cashier pagination, using Item Code, Item Name, net Qty with Unit, historical Price, net Amount, and actual Product Total. Summary KPI columns, View actions, detail modals, Order lists, payment-method breakdowns, and MISC rows/totals are removed. Inactive and transferred Users remain visible when their persisted Product Orders match the selected Station and period. MISC Order history still supports selectable rows per page.

Sales Report includes MISC as a separate category. `Product Sales` and `MISC` are displayed independently, while `Total Sales` is their combined final amount after voids. The redundant Gross and Net labels were removed from the screen and Excel transaction tables; rows now show Type, Void, and Amount.

The Sales Report no longer displays a Cash Sales KPI or Excel summary row because it commonly duplicates Total Sales. Credit / Utang remains visible so unpaid-sale exposure is still immediately identifiable; Payment Method filtering and transaction MOP continue to identify Cash rows.

Visible transaction wording is simplified across receipts, Order/O.R history, MISC history, and Order details. Normal transactions show `Total` or `Amount`; only transactions with a void show the audit-friendly `Original Total`, `Voided`, and `Final Total`. Internal stored/calculated total and void values remain unchanged.

Item voiding now uses a checklist with an editable quantity for every selected Order Item. Multiple selected quantities are validated and restored atomically under one reason; full transaction void remains a separate action. The Alt+Z Product Shortcut Directory gives Item Name and Item Code separate columns and keeps the Available stock warning on one line inside the horizontally scrollable table.

Cashier POS history is now owner-scoped as well as Station-scoped. F6 O.R Transactions and F7 Current Station Transactions list and open only Orders created by the authenticated Cashier; another Cashier's Order at the same Station returns 404 and cannot be voided through the API. An Admin operating POS retains the current-Station overview across Cashiers.

F6/F7 use a dedicated wider transaction modal so the table retains its standard text size and spacing without horizontal scrolling. Fixed columns keep identifiers, dates, Station, Cashier, status, and amounts on one line; unusually long values use an ellipsis rather than wrapping.

Void controls are presented only in F7 Current Station Transaction details. F6 and standalone O.R Transaction details remain read-only. The checklist uses compact row heights, compact Void Qty inputs, and aligns the `Void Items` action directly beneath the Void Qty column.

The Void Items confirmation uses an aligned Item/Qty summary and a compact required Reason field. Reason remains mandatory because every irreversible inventory restoration must retain an auditable explanation.

MISC Order history uses the same compact eye-only View action as the other transaction tables, with an accessible label and tooltip.

This entry records the original Phase 10.25 handoff. Current Cashier Report coverage, assigned-Station access, and Windows printing are documented in [[references/cashier-report]]. Cash MISC appears in Sale Remittance and Credit MISC contributes to Customer debt and Credit Monitoring. MISC void/reversal/refund and Cashier Report export remain deferred.

The clean development migration adds `orders.transaction_type` plus nullable MISC audit fields directly to the existing Orders definition and removes the obsolete `misc_collections` table; no forward alter migration was created. The clean MySQL migration/reseed completed and restored development logins. All **200 Laravel tests / 1,695 assertions** passed, and Pint, frontend TypeScript checking, and the Electron production build passed. Graphify was refreshed. Manual Electron F8/F11 keyboard, Cash/Credit MISC checkout, and receipt-printer validation remains for stakeholder acceptance; full verification status is recorded in [[phases/10.25-misc-cashier-report/CONTEXT]].

## Current continuation baseline (2026-11-16)

- `main` is synchronized with `origin/main` at `4f48795`; the working tree was clean before this POS Memory reconciliation.
- Phase 10.23A is the latest completed functional phase: Accounting role/dashboard, normalized Customers, Credit Limits, immutable partial Credit payments, derived balances/status, and automatic daily O.R Numbers are active.
- Latest follow-ups are complete: Monthly End Inventory visual refinements, standardized Toast notifications, mascot application branding, Electron zoom lock, Login readability, footer copyright, shared Admin page-size refresh fixes, and saved custom-unit suggestions.
- Current verification: 192 Laravel tests / 1,600 assertions pass; frontend TypeScript and the Electron production build pass.
- Remaining work is limited to explicitly deferred items, including VAT/BIR expansion, payment reversal/collection-specific receipt policy, generic inventory adjustment/reconciliation reversal, advanced reports, Cash Drawer execution, and remaining printer/drawer hardware validation.
- No next numbered phase is approved in POS Memory. Start the next phase only from a new stakeholder phase brief, then update the relevant canonical documents, phase context, HandOff, deferred register, and Graphify.

## Desktop UX and Product Management polish (2026-11-10)

Session changes kept in ICM/POS Memory track (Obsidian docs + regenerable root Graphify). No units master table and no commit of `frontend/graphify-out/`.

### Login and Electron readability
- Electron Main locks visual zoom to 100% and resets zoom after load so View/Ctrl+/- cannot shrink the desktop UI.
- Login card capped near 480px with slightly larger brand/title/subtitle; 50/50 slideshow split unchanged.

### Shared footer
- Non-POS footer: `Copyright © 2026 Software Development Department. All Rights Reserved.`
- POS operational footer unchanged.

### Admin pagination
- Rows-per-page 20/50/100 now refetch because `pageSize` is in refresh dependencies on Product Management, Stations, User Management, and Transactions.

### Product Management units
- `GET /api/items` meta `used_units` returns distinct saved `units_backup` values (unfiltered by search).
- Unit suggestions merge fixed defaults with `used_units`; custom units such as `pieces` appear after save.
- Unit field keeps Electron’s native `<datalist>` suggestion UI; free-text entry remains.
- Focused Item Management API coverage includes `used_units`; frontend typecheck passed.

### Graphify / ICM
- Removed accidental tracked `frontend/graphify-out/` and ignore that path.
- Canonical Graphify remains repo-root `graphify-out/`; only `GRAPH_REPORT.md` is tracked. `graph.html` / `graph.json` stay local and regenerable via `graphify .`.
- Obsidian POS Memory and ICM routers remain the authority for business context.

## Toast Notification Standardization (2026-11-09)

- Standardized Toast component with consistent design following POS Memory branding
- Added close button (X) for manual dismiss on all toast notifications
- Added support for warning and error tones (previously only success/info)
- Updated styling: white background with 4px colored left border instead of full colored backgrounds
- Tones use POS Memory colors: Success (green #067647), Info (blue #2f6f9f), Warning (orange #b54708), Error (red #b42318)
- Added optional title parameter to showToast(message, tone, title) for structured messages
- Increased toast width from 320px to 380px for better content display
- Kept bottom-right positioning and 2.8-second auto-dismiss behavior
- Backward compatible - existing showToast(message) calls continue to work
- Added CSS module type declaration to assets.d.ts to fix TypeScript lint error
- No API, database, or business logic changed; purely UI/UX improvements

## Monthly End Inventory UI Improvements (2026-11-09)

- KPI summary cards now stretch to full modal width (changed from 5-column to 4-column grid)
- Result badge color: "Over" changed from warning (orange) to success (green) to align with positive outcomes
- Variance values now display in POS Memory brand yellow (#ffc600) for better visibility
- Reconciliation preview modal restructured as a table with headers (Item, Variance, Current, Result) for clarity
- Removed "Finalized" timestamp from detail modal meta section (kept "Finalized By" for accountability)
- Removed "Created" timestamp from detail modal meta section (kept "Created By")
- Removed "Uncounted" KPI from summary since this status is already visible in the table's Result column
- Added CSS module type declaration to fix TypeScript lint error for CSS imports
- No API, database, inventory logic, or variance/finalization behavior changed; these are purely visual/layout improvements
- Verification: frontend TypeScript checking passed

## Phase 10.23A — Accounting/Credit UI and payment-time corrections (2026-10-27)

- Removed the accidental second O.R Number placeholder column from O.R Transactions; the table now shows the current generated O.R value once.
- Credit Monitoring now hides employee numbers in the Customer column, restores the derived Age column, aligns actions to the right, and uses an eye action to open read-only payment history for PAID rows. Other outstanding rows retain Record Payment.
- POS F4 Customer selection now shows Customer name, Available Credit, and Credit Limit only; employee/customer ID is no longer shown in the result row.
- Corrected Credit Payment datetime handling: desktop entry defaults to Manila time, the backend converts Manila input to UTC for persistence, and payment history renders in Manila time. Added a regression assertion for this conversion.
- New payment numbers are dash-free `PAYYYYYMMDD######`; existing immutable numbers are not rewritten.
- Renamed the O.R-only daily counter table to `official_receipt_sequences` and documented its checkout-concurrency purpose in the owning migration. It does not generate Order, delivery, spoilage, or Credit Payment numbers.
- Verification: focused Accounting/Credit backend tests, frontend TypeScript, Electron production build, `git diff --check`, and Graphify refresh passed. Manual Electron display verification remains.

## Mascot application branding (2026-10-27)

- The supplied `MascotLogo.webp` is the renderer tab icon, while `MascotLogo.ico` is the native Electron BrowserWindow icon. Both public copies are included in development and production renderer output; the temporary PNG mascot copy was removed.

## User Account Deactivation (2026-10-26)

- Replaced User deletion with Admin-only Deactivate/Reactivate actions and visible Active/Inactive status.
- Added `users.is_active` with a safe default of active directly to the original Users creation migration, then rebuilt and seeded the development database from the clean migration set.
- Deactivation revokes all tokens and inactive Users receive the generic invalid-credentials login response. Historical records and foreign-key identities remain intact.
- Self-deactivation and deactivation or demotion of the final active Admin are blocked with HTTP 409.

## Phase 10.23H.5 — Reorder Point Activation and Low-Stock Threshold (2026-10-26)

- Restored `items.reorder_point` directly in the original Items creation migration as `DECIMAL(12,2) NOT NULL DEFAULT 10.00`; removed the uncommitted drop migration and rebuilt/seeded the development database from the clean migration history.
- Kept Reorder Point internal with database default `10.00`; Product Management has no threshold input or column and rejects submitted threshold values. Editing is reserved for a future dedicated Stock Threshold configuration UI.
- Dashboard, Station Inventory, POS Available Items, and POS Station Inventory now share the Item-level threshold: zero or less remains red Out of Stock; positive stock at or below the threshold remains soft-yellow Low Stock.
- Inventory quantities, movement behavior, checkout validation, reconciliation, exports, taxes, authentication, and User Management are otherwise unchanged.

The Phase 10.23H notes below describe the immediately preceding implementation and are superseded only where they say the reorder point was removed or Low Stock was fixed at 10.

## Phase 10.23H — Security, Data Integrity, and Code Health (2026-10-26)

- Completed the two-decimal quantity contract across backend validation/arithmetic/casts/resources, frontend fixed-point helpers and inputs, reports, and regression fixtures. Third fractional digits are rejected.
- Added 100-row limits to checkout, delivery, spoilage, physical-count, reconciliation, and remittance batches.
- Configured 12-hour Sanctum token expiry. Self-service and Admin password changes revoke all tokens for the affected User; the current frontend session returns to Login after a self password change.
- Serialized final-Admin demotion/deletion with row locks and return HTTP 409 when a User is referenced by historical records.
- Changed Sales Excel export from an eager full result set to bounded lazy chunks.
- Added a forward migration removing the dead Item reorder point and removed its active backend/frontend/test contracts. Low Stock remains fixed at 10.
- Removed the Login slideshow Pause/Play by stakeholder request, kept automatic rotation disabled for reduced-motion users, removed automatic live announcements, and use overlapping image layers for a flicker-free crossfade without redundant JavaScript preloading.
- Verification: 185 backend tests / 1,534 assertions pass; Pint, frontend typecheck, and Electron production build pass.
- Local database inspection confirmed all active quantity columns at scale 2, zero third-decimal conflicts, one Product with a zero reorder point, and two Users. Migration batch 2 removed `items.reorder_point`; the Product and Users were preserved. No database reset or reseed was performed.
- No commit or push was created for this phase.

### Phase 10.23UI — Sidebar Profile and Navigation (2026-10-22)

Replaced the expanded Admin sidebar identity block with a navbar avatar, name, System Role, and chevron trigger. The accessible dropdown closes on outside click or Escape and displays email, explicit System Role, informational Privilege badges, Station, My Profile, and Logout. Existing Admin modules are grouped under Main, Inventory & Products, Sales & Transactions, Reports, and Administration; Spoilage is now visible in its existing authorized route. Route guards and `users.role` authorization are unchanged.

My Profile provides an Edit icon for every authenticated Admin and Cashier. `PATCH /api/current-user` validates and updates only the signed-in User's name, unique email, sex, and optional password with matching confirmation, then refreshes frontend auth state. The User model hashes changed passwords. System Role, Privileges, and Station are not editable through this self-service endpoint. Focused authentication coverage passed with 13 tests and 74 assertions.

The non-POS header now uses the supplied CMU HomeStay logo beside the fixed `University HomeStay POS` name, removes dynamic page titles, and places the authenticated profile menu at the right edge. My Profile uses a separated avatar/name/email identity row and left-aligned two-column metadata cards, while dropdown actions share consistent label and icon sizing. Logout remains inside this shared profile menu for Admin and Cashier users; the standalone header and Cashier Home Logout actions are removed. A compact brand-green institutional footer spans beneath the sidebar and content on every non-POS page; the POS route keeps its existing operational footer.

The POS masthead now uses the shared brand-green token instead of a separate hard-coded green and displays the supplied HomeStay logo beside `CMU HomeStay`.

The Login card now centers the supplied HomeStay logo and `University HomeStay POS` name above the existing sign-in form. Authentication behavior is unchanged.

Desktop Login now uses a responsive balanced 50/50 split: `LoginSlideshow` cycles the three supplied local images on the left every five seconds with an 800ms opacity crossfade, centered cover image placement, separate captions, and clickable keyboard-accessible indicators. Its overlapping layers avoid source-swap flicker, it cleans up its timer, resets timing after manual navigation, and respects reduced-motion preferences. The existing card remains centered on the right, narrow screens retain the single-column card layout, and authentication, navbar, and footer behavior are unchanged.

Removed the unused 3.2 MB `pos-food-hero.png` asset after confirming it had no source references.

Cashier Home uses the same centered logo and product-name treatment above its existing cashier details and Open POS action.

The desktop Admin sidebar is 260px wide and keeps navigation labels on one line so long module names remain readable without reducing text size. The mobile layout remains responsive.

Added required `users.sex` (`male` or `female`) directly to the clean users creation migration, User model/resource, validation, factory, development seed, frontend types, User Management form, and table. The supplied lightweight `maleprofile.webp` and `femaleprofile.webp` assets are selected from that persisted value. The development database was rebuilt successfully and seeded with Administrator and POS Operator accounts using `male`.

Verification passed: 178 Laravel tests with 1,492 assertions, Pint, frontend TypeScript checking, Electron production build, and `git diff --check`. User Management coverage includes accepted persisted sex and invalid-value rejection. No authorization middleware, route permission, Privilege relationship, checkout, inventory, tax, or report behavior changed.

### Phase 10.22D — Excel Report Export (2026-10-22)

Implemented Admin-only `.xlsx` exports for Sales Report and finalized Monthly End Inventory/Reconciliation. Sales screen and export reuse the same validated filters and Order query, while export deliberately ignores `page` and `per_page` and includes every match. The workbook contains filter metadata, persisted summary values, historical transaction rows, numeric currency cells, Manila date/time cells, and a clear empty-result message.

Finalized Monthly End detail now exports frozen report metadata and Item snapshots, server-derived variance/result, and reconciliation status, signed adjustment, actor, timestamp, and movement reference. Draft reports return validation failure. Both endpoints are read-only and protected by Sanctum plus Admin middleware.

Added `openspout/openspout` 4.28 for PHP 8.2-compatible server-side workbook generation. React uses the authenticated API client and browser Blob download; no Node renderer access or Electron security change was required. Phase 10.22D adds no migration, PDF, CSV, report printing, queue, or background job.

Verification passed: focused export coverage passed with 2 tests and 20 assertions; the complete Laravel suite passed with 177 tests and 1,486 assertions; Pint, Composer validation, frontend TypeScript checking, Electron production build, and `git diff --check` passed. Graphify was refreshed to 2,112 nodes, 5,284 edges, and 119 communities and resolves the new frontend export functions, workbook service, and export tests.

### Phase 10.22B.1 — Modal Escape Fix (2026-10-21)

The Monthly End Inventory detail modal now ignores its close handler while the Finalize confirmation is open. Pressing Escape closes only the confirmation and keeps the underlying report detail open. This is a frontend-only interaction fix with no API, database, inventory, variance, draft, or finalization behavior change.

### Phase 10.M1 — Developer Context Architecture (2026-10-21)

Added layered developer context without changing application behavior: root `AGENTS.md` and `CONTEXT.md`, a POS Memory router, six concise domain references, and phase contracts for completed Phases 10.21, 10.22A, and 10.22B. Confirmed stakeholder requirements and canonical POS Memory remain above source and Graphify in the documented authority order; phase and reference files route to their owners instead of copying full rules.

Obsidian, Graphify, and ICM are explicitly retained as complementary layers: Obsidian visualizes the linked POS Memory vault, ICM routes selective context, and Graphify maps source structure. POS Memory routers, references, phases, and canonical documents use Obsidian wikilinks so the new nodes remain connected in the vault graph. Vault context files use descriptive unique names instead of repeated `CONTEXT.md` labels so Obsidian shows `POS Memory Context`, `Phase 10.21 Tax Context`, `Phase 10.22A Sales Report Context`, and `Phase 10.22B Monthly Inventory Context` as distinct nodes.

Graphify 0.9.93 is installed through isolated `pipx` and registered project-locally for Codex under `.codex/`. A code-only local graph generated 1,679 nodes, 4,619 edges, and 112 communities without an API key or semantic document extraction. `GRAPH_REPORT.md` is retained as the compact human artifact; the approximately 2 MB `graph.json`, approximately 2 MB `graph.html`, caches, and manifests are reproducible and ignored. No Cursor configuration was added because the repository had none.

The global Codex config did not contain `multi_agent = true`; it was left unchanged because this side phase avoids overwriting user-global configuration. Graph extraction succeeded locally without it. The root README still contains an older statement that domain APIs beyond login are not fully implemented; treat that as stale setup text until a dedicated README refresh is requested.

No Laravel, React feature, Electron runtime, migration, package manifest, business rule, or database state was changed by Phase 10.M1.

Validation passed: all 17 expected routing, integration, and graph artifacts exist; Graphify diagnostics found 1,679 verified nodes, 4,619 valid edges, no missing or dangling endpoints, and no duplicate edges; known checkout, Sales Report, Monthly End Inventory, and printing nodes resolve to current source. Frontend TypeScript checking, Laravel application loading, relative-path/privacy checks, and `git diff --check` passed.

### Phase 10.22B — Monthly End Inventory (2026-10-21)

Implemented the Admin-only Monthly End Inventory module with Station, Month, Year, and Status filters plus 10/20/50/100 server pagination. Creating a report snapshots all assigned Station Items, including zero-stock, inactive, and unpriced Items, with historical code, name, unit, and two-decimal System Count. The database enforces one report per Station and period.

Draft detail supports searchable Physical Count entry and distinguishes blank Uncounted values from a valid zero. The API derives Variance and Short, Match, Over, or Uncounted results and summary counts. Finalize first requires every Item to be counted, records the responsible Admin and timestamp, and makes the report read-only.

No Monthly End Inventory counting action changes `station_items.quantity` or creates `inventory_movements`. Inventory Reconciliation is implemented by Phase 10.22C and finalized-report Excel export by Phase 10.22D; formal printing remains deferred. Sales Report retains the requested native date inputs and Windows-controlled date display.

Verification passed: 171 backend tests with 1,434 assertions, Pint, frontend TypeScript checking, Electron production build, and `git diff --check`. The Phase 10.22B migration was applied successfully to the development database and is recorded as run.

### Phase 10.22A — Sales Reports (2026-10-21)

Implemented the Admin-only Sales Report page and `GET /api/reports/sales`, with This Month as default and Manila-aware Today, Yesterday, Monday-based This Week, and inclusive Custom Range. Station, Cash/Credit Payment Method, and debounced Order/Customer/Cashier/Station search feed one filtered Order query used by both SQL summary aggregation and the newest-first server-paginated table. Admin page sizes are 10, 20, 50, and 100.

Custom Range uses native date inputs with calendar pickers; their displayed date order follows the Windows regional format while the API continues receiving ISO date parameters. Dashboard KPI cards share the Sales Report card border, spacing, label size, and compact value size.

Low-stock follow-up: the system uses one fixed rule—positive Station stock from 1 through 10 is Low Stock, while zero or negative stock is Out of Stock. Dashboard, Station Inventory, POS Available Items, and the POS Station Inventory dialog share this rule. Low-stock rows are yellow and out-of-stock rows are red. Product Management has no threshold control or Low Stock column.

Summary values use persisted Order fields: Total/Cash/Credit from `total_amount`, Transactions from Order count, and Senior Discounts from `discount_amount`. `GET /api/reports/sales/{order}` and the existing Order detail UI preserve Order Item names/codes/prices, Cash/Change behavior, tax snapshots, legacy-null handling, and the discounted-order `Pending accounting rule` fallback. Cashiers, including those with business Privileges, receive 403.

No migration or report table was added. Report GETs do not modify Orders, Order Items, Station inventory, Inventory Movements, remittance, Credit state, or Tax Settings. Credit / Utang is recorded Credit sales and is not an Accounting Office balance.

Deferred: Senior Discount VAT Exempt Sales decision; VAT Registered operation and VAT/BIR features; Accounting O.R Number and Credit settlement integration; Monthly End Inventory (10.22B); Inventory Reconciliation (10.22C); exports, formal report printing, charts/comparative analytics; Cash Drawer work and remaining physical printer validation.

Verification passed: 164 backend tests with 1,356 assertions, Pint, frontend TypeScript checking, Electron production build, and `git diff --check`.

### Phase 10.21 — Non-VAT / Tax Foundation (2026-10-21)

University HomeStay is configured as `NON_VAT`. The new singleton `tax_settings` table defaults to `NON_VAT` and `12.00`, records the last Admin through nullable `updated_by_id`, and exposes compact Admin-only read/update endpoints and `/tax-configuration` UI. `VAT_REGISTERED` is reserved and rejected; changing the reference rate never changes checkout totals.

The Tax Configuration screen presents VAT Calculation as plain uppercase status text rather than a button-like badge: `INACTIVE` is red and `ACTIVE` is green.

New Orders snapshot `tax_status_snapshot`, `vat_rate_snapshot`, and nullable `vat_exempt_sales`. Normal undiscounted Cash and Credit / Utang sales store VAT Exempt Sales (X) equal to the authoritative final `total_amount`; Amount Due is that same total. Checkout remains atomic and server-authoritative. No VAT is added, and Prices, Senior Discount, Cash/Change, Customer requirements, stock deduction, SALE movements, Sale Remittance, Credit Monitoring, and Dashboard behavior are unchanged.

The HTML receipt, physical 32-column print, O.R details, F6, and F7 display persisted tax snapshots. Existing Orders keep null fields and display an unavailable legacy fallback. Senior-discounted Orders snapshot status/rate but keep `vat_exempt_sales` null and display a pending accounting-rule fallback because the stakeholder has not confirmed whether the basis is pre-discount subtotal, Amount Due, or another value.

The clean development schema defines the nullable Order tax snapshot fields directly in `2026_09_27_050000_create_orders_table.php`; `2026_10_21_000000_create_tax_settings_table.php` creates only the singleton configuration. Focused coverage includes defaults, Admin access/update, Cashier denial, invalid rates, rejected VAT activation, unchanged Non-VAT Cash/Credit totals, persisted snapshots, later-setting isolation, and unchanged Senior Discount totals.

Verification passed: 159 backend tests with 1,281 assertions, Pint, frontend TypeScript checking, Electron production build, and `git diff --check`. The development database was rebuilt from the clean migrations and seeded; its Tax Configuration default is `NON_VAT` / `12.00`.

Deferred: actual VAT charging or extraction, `VAT_REGISTERED` operation, product Vatable flags, mixed classifications, zero-rated sales, VAT payable/output/input VAT, VAT reports, BIR workflows, and the Senior Discount VAT Exempt Sales accounting basis.

### Phase 10.20A — Admin Dashboard and Cashier landing (2026-10-11)

Implemented the Admin-only operational Dashboard with Station-scoped persisted Order KPIs, all-time unremitted Cash, low/out-of-stock counts, and a filtered/paginated Today’s Sales table. View opens the existing read-only historical Order detail. Admin login lands on Dashboard; a Cashier-privileged, Station-assigned End User lands on POS; Cashier POS exit goes to minimal Cashier Home and Admin POS exit returns to Dashboard. Nonempty carts require exit confirmation. The header now provides a compact profile dropdown and read-only My Profile; the sidebar identity block and Dashboard Quick Access/Current User modules were removed.

Added `GET /api/dashboard` behind Admin middleware and focused dashboard API coverage. Stations do not currently have an active flag, so all existing Stations appear in the filter. Unremitted Cash intentionally spans all dates; other sales KPIs and rows are Manila-today only. Checkout, inventory mutation, Sale Remittance, O.R Transactions, and Senior Discount were not altered. Verification: 153 backend Feature tests / 1,235 assertions passed; Pint passed using installed PHP 8.3; frontend TypeScript passed; Electron production build passed; `git diff --check` passed. No Playwright or live visual test was run at the user’s request; no commit or push was made.

Authorization boundary: the dashboard API enforces Admin on the backend. Cashier privilege and Station assignment control frontend POS landing and routing; the existing POS backend continues to enforce authentication and Station scope, not the business Cashier privilege. Enforcing that privilege on POS APIs would be a separate authorization change and requires updating legacy POS test fixtures and access policy.

Phase 10.20A.1 polished the existing frontend without changing dashboard definitions or routing. The sidebar moved from 276px to 232px; Today’s Sales uses a dedicated 1100px wide table with nowrap rules and panel-local scrolling; empty sales avoid the wide-table treatment. Existing KPI and table data remain visible with subtle section-level refresh feedback. Primary KPIs now use restrained green icon hierarchy, operational metrics use the existing warning/danger tokens, filters align as one compact row, Cashier Home is centered and branded, and the profile menu is separated into identity, metadata, and accessible icon actions.

Phase 10.20A.2 removed all Dashboard KPI icons and the Today’s Sales search field, including its state, debounce effect, and frontend request parameter. Cards now use only label, value, and supporting text, with restrained warning/danger borders for operational attention. The remaining filters are Station at dashboard level and Payment Method at table level. The dedicated 1100px table, nowrap rules, scrolling, pagination, refresh stability, profile UI, Cashier Home, and role-aware flow remain unchanged.

Phase 10.20A.3 refined the existing profile surfaces without changing authentication, field derivation, opening, or logout behavior. The trigger uses a small profile icon, bounded user name, and Lucide chevron. The final minimalist treatment removes circular avatar decoration, heavy shadow, and the nested modal card: the dropdown uses a plain identity row, aligned metadata, divided icon actions, and restrained destructive Logout hover; My Profile uses one flat identity row followed by an aligned five-row detail list.

The Admin sidebar identity area was subsequently restored at the user's request. It again shows the previous logo/profile image box followed by Username, System Role, and Privileges above the module navigation. The compact 232px sidebar width and header profile dropdown remain in place.

The account controls were then simplified further at the user's request. Sidebar Logout is restored at the bottom, and the header profile trigger and dropdown were removed entirely. The Admin sidebar is now the sole account surface, retaining its identity summary and Logout; Cashier Home retains its own Logout action. Role, Privilege, Station, email, My Profile, and the profile modal remain absent from the header. Authentication and logout behavior are unchanged.

### Phase 10.20A.4 — Cashier Home UI Simplification

Cashier Home was simplified without changing authentication, authorization, routing, POS exit behavior, or logout behavior. The centered 420px card now uses one left content edge, subtle text-only University HomeStay POS branding, a stronger text-only page title, a labeled white Cashier Information box with compact 42px rows, and text-only Open POS and Logout buttons. All decorative, cart, and logout icons were removed from this screen. TypeScript, the Electron production build, and `git diff --check` passed. Desktop sizing was verified from the responsive layout rules; no live visual test was run at the user's request. No commit or push was made.

### Phase 10.20A.5 — Login UI Refinement

The Login surface now uses a centered 400px plain card, text-only University HomeStay POS branding, a Sign in title, and the compact “Enter your account details to continue.” subtitle. The decorative mark and gradient background were removed, spacing and typography use the shared design system, and Email, Password, and Login retain identical control widths and heights. The password field has an accessible 18px state-based visibility toggle: Eye for visible text and EyeOff for masked text, with Show/Hide action labels, tooltips, keyboard focus treatment, and sufficient text padding. Authentication, errors, loading, Enter submission, autocomplete, role-aware routing, and session behavior are unchanged. TypeScript, the Electron production build, and `git diff --check` passed. Responsive desktop behavior was verified from the centered max-width layout rules; no live visual test, commit, or push was performed.

### Consignee and Consignment Account removal (2026-10-09)

Consignee Management and Consignment Account Management were removed from the active application after business reconciliation found no current operational use. Their React pages, routes, services, types, Laravel endpoints, controllers, requests, resources, models, tests, and schema definitions are no longer part of the maintained product. The development database is reconciled separately without deleting ordinary User accounts.

User Management remains required and unchanged in purpose: `users` supplies authentication, Admin/Cashier roles, optional Station assignment, cashier identity, delivery and spoilage actors, privileges, and remittance accountability. Customer Management also remains separate and is the supported identity for Credit / Utang sales.

If confirmed business requirements later need Consignees or Consignment Accounts again, treat that as a newly scoped feature. Reconfirm the real workflow, ownership, fields, authorization, lifecycle, and reporting needs before introducing fresh schema/API/UI. Do not restore the old screens speculatively, repurpose Customers, or create duplicate credential records outside `users`.

The local development database contained zero Consignees and zero Users linked through `consignee_id`. Its empty `consignees` table, `users.consignee_id` column/foreign key, and matching migration ledger row were removed in place; both existing User accounts were preserved. Verification passed: 151 backend Feature tests with 1,203 assertions, Pint, frontend TypeScript checks, Electron production build, and `git diff --check`. Live visual testing was not performed. Historical Phase 10.5 and 10.6 notes remain as implementation history and are superseded by this current-state entry.

### Phase 10.20D AQ405A Cash Drawer Integration — Architecture complete, controller execution deferred (2026-10-08)

The cash drawer is confirmed as an AQ405A passive 12V RJ11 unit. It requires a compatible active USB drawer-trigger/controller; the controller model, Windows device type, driver, and documented command remain unknown. The drawer must not connect directly to a PC or the EPSON LX-310, and no pinout, voltage application, command bytes, or protocol may be guessed.

A narrow `openCashDrawer()` preload IPC intent routes to Electron Main and currently returns `not_configured` without hardware access. The successful checkout handler invokes it only when the returned Order says `paymentMethod === 'cash'`, and an Order-number set prevents repeated requests for the same completed sale. Credit / Utang and every failure path invoke it zero times.

Drawer opening runs independently after the Order commit and does not gate receipt printing, inventory refresh, or sale validity. Missing configuration or device failure produces separate hardware feedback confirming the sale completed. Receipt printing and reprinting never open the drawer. The cashier manually pushes the drawer closed; software has no close command and the key is not part of normal POS operation. No manual action is exposed. If required later, manual opening starts Admin-only and must call this same Electron service.

### Phase 10.20P.2 Variable Receipt Feed Calibration — Code complete, hardware feed follow-up remains (2026-10-08)

Commits `8f966da` (`fix(printing): calibrate receipts for narrow paper`) and `344b5ec` (`fix(printing): refine LX-310 receipt output`) began the work completed on 2026-10-08. Current physical calibration uses a 67 mm print canvas and 32-column layout with regular 10 pt Courier New, 1.25 line height, a 2 mm top margin, zero side/bottom margins, no padding, uppercase headings, and `PHP` money text. The receipt preview subtitle reads `Sale Receipt`, and the temporary Test Print button plus its IPC surface are removed.

Calculated Electron page heights did not change the blank interval and could produce blank jobs. Printing therefore uses the selected printer driver's default paper form and printable-area margins. A leading calibration line is retained because the LX-310 clips the first physical line. The visible institutional header now prints Central Mindanao University, University Homestay, Musuan Peak, Musuan, Maramag, Bukidnon, and TIN 621-400-000 on separate centered lines. The remaining large interval between jobs is a driver or printer form-feed limitation; test the driver's short custom form and hardware page-length settings before approving a separate raw ESC/P phase.

### Phase 10.20P.1 Windows Printer Compatibility status — Code-complete, physical verification required (2026-10-07)

Print Receipt discovers installed Windows printers and passes the completed Order snapshot through preload IPC to Electron Main. Main validates it and prints a dedicated monospaced document through a hidden sandboxed BrowserWindow and the normal Windows print dialog. Rapid clicks are disabled during a job. The temporary development Test Print action and its IPC surface have been removed.

Any printer exposed by Windows can be selected; EPSON LX-310 is the first physical test device rather than a required model. Its first successful receipt exposed left-edge clipping with the 48-column profile. Current calibration defaults are 32 columns, regular 10 pt Courier New, 1.25 line height, a 67 mm print canvas with a 2 mm top margin, zero side/bottom margins and no padding, driver printable-area margins, two trailing feeds, and `PHP` money text. Record the selected driver, paper, feed behavior, wrapping, and a 30+ item receipt.

Raw ESC/P, silent printing, saved printer configuration, print logs/state, expanded reprint UI, Cash Drawer integration, and O.R generation are absent. Add raw ESC/P only if hardware tests show the Windows driver cannot provide stable density, feed, or form handling.

### Current development status (2026-10-07)

The API-only backend no longer carries Laravel's unused welcome page, web route, frontend asset pipeline, sample console command, generated example tests, database queue migration, or Sail/Pail development packages. Queue execution defaults to synchronous operation, and `composer dev` starts only the Laravel API server. The Electron React application remains the sole frontend build.

Unreferenced React placeholders, the unused health client/type, and the unused Station assignment form were removed. Consignee create and update now reuse the same request because their validation contracts are identical. The development database queue tables were confirmed empty, then `jobs`, `job_batches`, `failed_jobs`, and their migration ledger row were removed without refreshing or resetting other data.

The unused vendor master-data module has been removed from the database schema, Laravel API, React application, navigation, automated coverage, and project documentation. Its empty development table and migration ledger entry were also removed without refreshing or resetting the remaining database.

The desktop POS now stays within the application viewport. Available Items and Current Order own their scrolling when their contents exceed the available height, while the action footer remains visible. Responsive layouts at 1150px and below retain normal page scrolling.

The preceding commit `4c9d2ec` (`feat(pos): complete receipt and table usability phases`) contains the completed Phase 10.19.3 HTML thermal receipt and Phase 10.19.4 semantic table, sorting, pagination, and compact-action work documented below.

The preceding commit `d60b26d` (`fix(db): standardize quantity precision to two decimals`) changes six creation-migration columns to `DECIMAL(12,2)`: Item reorder point, Station Item quantity, Order Item quantity, Inventory Movement quantity change, Delivery Item quantity, and Spoilage Item quantity. It does not reconcile an already-created database and does not yet update the Laravel `decimal:3` casts, three-decimal request validation, frontend parser/messages, or related tests. Therefore the schema change is committed, while end-to-end two-decimal precision standardization remains a follow-up.

### Phase 10.19.4 status — Complete (2026-10-06)

Product and Price tables now use shared compact Active and Inactive badges with green and red semantic tones. Inactive Price history records also use a subtle red full-row background. Sale Remittance uses the same shared component for green Remitted and amber Not Remitted statuses; Remitted rows are subtly green while Not Remitted rows retain their normal background. Admin Station Inventory and both POS inventory tables use a subtle red full-row highlight for low and out-of-stock records while retaining the explicit stock label.

Admin Station Inventory, POS Available Items, and POS F12 now share the same stock-state presentation. Out of Stock is red and takes precedence at zero; Low Stock is amber for a positive balance at or below the Product's configured reorder point; normal stock remains calm plain text. POS Add remains disabled only at zero stock, so low-stock Items remain sellable. Credit status, Delivery history, and Spoilage history were not reinterpreted.

POS F7 Station Transactions presents the Date Remitted cell as a green badge when a remittance timestamp exists and an amber Not Remitted badge otherwise. Remitted records also use the shared subtle green full-row background; Not Remitted records retain the normal row background. The stored timestamp and Manila date formatting remain unchanged.

Sale Remittance Status has accessible up/down controls matching the existing Customer sort controls. Up places Not Remitted first, down places Remitted first, and selecting the active direction again restores the default newest-first order. Status sorting runs in the API before pagination.

All paginated administration modules now expose a shared Rows per page selector for 10, 20, 50, or 100 records, defaulting to 10. Changing size returns to page 1 and retains each module's search, date, station, and sort filters. Sale Remittance clears page-scoped selections, and Privilege Assignment blocks size changes while assignments are unsaved. POS Available Items, Customer selection, F6, F7, and F12 use a fixed 15 rows per page with no selector.

Table icon actions now use a compact 26px square control. This removes the extra row height previously visible in O.R Transactions while preserving the Eye action and accessible label.

### Phase 10.19.3 status — Complete (2026-10-06)

The successful Order dialog is now **Receipt Preview**. Its HTML receipt is fixed at 52 mm content width for a 58 mm-class thermal roll, uses compact 9–13px mostly regular typography, and grows vertically with its content. The centered receipt sits on an off-white preview surface capped at 70vh; long Orders scroll in the preview without cropping or changing receipt width.

Metadata shows Station, compact Manila Date, wrapping transaction number, Cashier, Customer or Walk-in, and Cash or Credit / Utang payment method. Each Item uses a wrapping name line followed by quantity × persisted Unit Price and a right-aligned persisted subtotal. Discount rows appear only for a discounted Order. Cash shows persisted Cash Received and Change; Credit omits both. The footer is a compact thank-you message.

The redundant Done action was removed. The header X remains the close action, and the footer now provides a Printer icon plus **Print Receipt**. Printing invokes the standard renderer print dialog; receipt-only CSS hides application chrome, removes the preview height limit, and preserves the narrow dynamic receipt. Exact continuous-roll output still depends on the future thermal printer and driver configuration. No PDFx, direct printer API, Electron print IPC, silent printing, Cash Drawer work, checkout changes, or O.R Number generation was added.

### Phase 10.19.1 status — Complete (2026-10-05)

POS Ctrl+D opens a compact Senior Citizen discount dialog with Customer and Senior counts, live Initial Price / Discount / Final Total preview, Apply Discount, and Remove Discount. Empty carts are rejected with POS feedback. The saved count configuration remains in the unfinished Order and automatically recalculates after Item, quantity, or Price changes.

Checkout validates positive whole-number Customer/Senior counts and limits Seniors to the total Customer count, recalculates the authoritative subtotal from locked active Prices, calculates the discount in integer cents with a Subtotal cap, validates Cash and computes Change from the final total, and stores `customer_count`, `senior_count`, `subtotal_amount`, `discount_amount`, and final `total_amount`. One Senior name/ID is required regardless of Senior count. Credit checkout supports the same discount. Order Item snapshots and inventory quantities remain unchanged.

Receipt preview and read-only F7/F6/standalone transaction details show persisted Subtotal, Senior Discount, Customer/Senior counts, and Total when discounted. Sale Remittance, Credit Monitoring, and O.R Transactions continue using final `orders.total_amount`. Physical printing and Accounting Office O.R Number integration remain deferred.

### Phase 10.19 status — Complete (2026-10-05)

Historical scope note: statements in this Phase 10.19 record about unavailable O.R Numbers and deferred receipt printing describe the October 5 baseline and are superseded by Phase 10.23A plus the current Printing rules.

The O.R Transactions sidebar module is active and Admin-only. It reads completed Cash and Credit / Utang Orders directly, displays `orders.order_number` as Order Number, reserves a separate unavailable O.R Number field for Accounting Office integration, supports debounced search across Order number, Customer, Station, and Cashier, filters inclusive Manila calendar dates, optionally filters Station, and paginates 10 rows.

The compact read-only detail dialog reuses Order and Order Item historical snapshots and shows OR Number, Manila date/time, Customer or Walk-in, Station, Cashier, Mode of Payment, Item lines, Total, and Cash Received / Change for Cash Orders. No new table or migration was added.

POS F6 opens the O.R Transactions dialog without leaving POS or changing the unfinished Order. Its list and detail endpoints derive Station scope from the authenticated User and return 404 for another Station's Order. F7 remains Current Station Transactions and F12 remains Station Inventory. Physical receipt printing remains deferred.

Focused backend coverage verifies Admin authorization, read-only routes, Cash and Credit inclusion, Walk-in and Customer display, authoritative totals, all supported search fields, Manila date boundaries, invalid date ranges, pagination, snapshot details, inventory immutability, and POS Station isolation.

#### Phase 10.19 UI follow-up

Historical scope note: the unavailable-placeholder and do-not-generate instructions below were superseded by the confirmed Phase 10.23A O.R contract.

- POS F7 Current Station Transactions now includes **Date Remitted**, formatted in Manila time when `orders.remitted_at` exists and displayed as **Not Remitted** when it is null.
- O.R Transactions now show separate **Order Number** and **O.R Number** columns and fields. Order Number uses `orders.order_number`; O.R Number displays an unavailable placeholder because its authoritative value belongs to the future Accounting Office integration.
- O.R Transactions and Credit Monitoring provide accessible A–Z and Z–A controls beside the Customer header. Sorting is applied by the backend before pagination so it covers the full filtered result set.
- Do not add an `or_number` column or generate values until the Accounting Office contract confirms the O.R Number source, lifecycle, format, uniqueness, and treatment of Cash versus Credit Orders.

### Phase 10.18.1 status — Complete (2026-10-05)

UI cleanup: modal forms and confirmations that already provide a header X no longer repeat a Cancel button in the footer. Their Save, Submit, Confirm, or destructive primary action remains. Unsaved-change prompts retain their distinct Keep Editing and Discard Changes choices.

Delivery and Spoilage confirmation/completion dialogs now share an organized summary design: a reference number where available, bordered labeled fields in a responsive grid, and a separate confirmation notice describing the inventory effect.

Date/time reconciliation: Transaction History, Order details, Credit Monitoring, Sale Remittance, Item Delivery, and Spoilage tables and dialogs now use one shared `Asia/Manila` formatter rather than the computer's local timezone. Transaction History date filters also convert Manila calendar-day boundaries to UTC, matching Credit Monitoring and Sale Remittance and preventing records near midnight from appearing under the wrong date.

MySQL timezone correction: the MySQL and MariaDB connections now explicitly use UTC. Delivery and Spoilage use `TIMESTAMP` columns, and an inherited `+08:00` database session previously converted a stored UTC instant to Manila time before Laravel interpreted it as UTC, causing the frontend to add another eight hours. Existing timestamps remain unchanged; they now serialize as their correct UTC instant and display once in Manila time, matching the POS clock.

Transaction references now use compact identifiers without separators: `ORDYYYYMMDD######`, `DELYYYYMMDD######`, and `SPLYYYYMMDD######`. Their date segment uses the Manila calendar date. Existing local Order, Delivery, and Spoilage references were converted in place without changing record IDs.

Product Management now owns product definitions only. The obsolete global `items.quantity` field was removed from the schema, model, API resources and validation contract, React types, Product form, and Product table. Item create/update explicitly rejects a submitted quantity and does not create or change Station stock or Inventory Movements.

`station_items.quantity` is the sole current inventory balance, independently scoped by Station and Item. Item Delivery remains the supported stock-entry workflow; POS checkout and Spoilage remain the supported deduction workflows. Each keeps its Station balance change and matching DELIVERY, SALE, or SPOILAGE movement atomic. Station Inventory and F12 remain read-only. Active `prices.amount` remains the selling-price authority, and historical detail snapshots remain unchanged.

The original Item creation migration no longer defines `items.quantity`. The existing local development schema was reconciled by dropping only that obsolete column; no value was copied or merged into a Station. Before reconciliation, the database contained one Item with global quantity `20.000` and one Station balance totaling `9.000`, confirming that the two values were already inconsistent. The authoritative Station balance remains `9.000`. No refresh, reset, wipe, or extra migration was required.

Regression coverage proves one product can be delivered as 20 units to Station A and 10 to Station B, then sold by 3 at A and spoiled by 2 at B, leaving independent balances of 17 and 8. The ADJUSTMENT movement type and existing backend compatibility remain; Product Management exposes no adjustment control.

### Phase 10.18 status — Complete (2026-10-01)

Sale Remittance now lists completed Cash Orders with backend search, Manila date filters, and ten-row pagination. Admins can select individual/current-page eligible Orders, review an integer-cent preview total, confirm, and submit an atomic batch. The backend locks rows deterministically, calculates the authoritative total, records server time and authenticated Admin, and prevents double remittance. Credit Orders, Order snapshots, and inventory remain untouched. Sale Remittance is enabled in the Admin sidebar; O.R Transactions remains deferred.

Verification passed: focused Sale Remittance tests **5 tests, 35 assertions**; full Laravel suite **153 tests, 1,158 assertions**; frontend TypeScript checking; Electron production build; Pint; and `git diff --check`. The disposable development database was rebuilt and seeded from the consolidated migrations; all migrations are applied. No commit or push was made.

### Phase 10.17 status — Complete (2026-10-01)

Privilege Management and Privilege Assignment now use the existing Admin authorization boundary. New `privileges` and `user_privilege` tables model business classifications independently from `users.role`. Users may hold multiple Privileges, assignments are explicitly saved and transactionally synchronized, and assigning a Privilege named Admin does not grant Admin access.

The Admin sidebar entries are enabled. Privilege Management provides live search, ten-record pagination, Add, and icon-first Edit without deletion. Privilege Assignment provides searchable paginated Users, all available Privileges, multiple checkbox selection, explicit Save, and confirmation before switching Users with unsaved changes. Sale Remittance remains Coming Soon.

Verification passed: focused Privilege tests **8 tests, 46 assertions**; full Laravel suite **148 tests, 1,122 assertions**; frontend TypeScript checking; Electron production build; Pint; and `git diff --check`. Both Phase 10.17 migrations are applied locally with nothing pending. No commit or push was made.

### Phase 10.16.1 status — Complete (2026-10-01)

Form usability follow-up: fixed the shared Modal focus lifecycle that caused parent-controlled fields to lose focus after each keystroke. Modal opening now focuses the first enabled body control once, supports an explicit initial-focus ref, uses a ref for the current close callback, preserves focus through rerenders/AJAX refreshes, and restores the opener on close. This applies across Product, Customer, Price, Delivery, Spoilage, POS quantity, and other shared dialogs.

Manual quantity entry is limited to two decimal places in Product, POS quantity editing, Item Delivery, Spoilage, and the retained Station assignment form. Database columns, ledger arithmetic, and backend compatibility remain `DECIMAL(12,3)` so existing `1.125` history is not rounded or migrated. Raw Delivery/Spoilage `.000` displays now use the shared clean formatter.

Spoilage UI follow-up: Report Spoilage uses the compact multi-item selection structure. Station and selectable Manila Incident Date appear first, followed by Item search, Available Station Items on the left, and Selected Spoilage Items with editable quantities on the right. Available Items use individual checkboxes plus Select All/Unselect All; selection remains synchronized with the selected table. Remarks and Submit remain below. Submission still calls the existing atomic Phase 10.14 API, which derives the reporting User, validates current Station stock, writes immutable snapshots and negative SPOILAGE movements, and rolls back on failure.

Incident Date is now selectable for delayed Spoilage reporting. The UI defaults it to today's Manila date and prevents choosing a future date; the API validates the same rule and persists a selected past date. SPL numbering uses the selected Manila calendar date directly, avoiding a UTC midnight date shift. Requests from older clients that omit Incident Date retain the server-time behavior.

MySQL identifier fix: Item Delivery and Spoilage use 32-character unique number columns. Their temporary insert identifiers now use `PENDING-` plus 24 random characters, fitting the existing schema exactly before replacement with the final `DEL-YYYYMMDD-######` or `SPL-YYYYMMDD-######` number. The former `PENDING-` plus UUID value was 44 characters and failed on MySQL before the final-number update; SQLite tests had not enforced the declared VARCHAR length. No migration was required.

Responsibility revision: **Station Inventory is a read-only stock monitoring module. Item Delivery is the supported workflow for introducing Item stock into a Station.** Station Inventory contains Station selection, Search, pagination, View Spoilage, and Description, Item Code, Qty, Sold, Spoilage, and Remaining Qty. Assign Item, Edit, Remove, Status, and Actions were removed. View Spoilage opens the existing Spoilage Management history scoped to the selected Station. Existing backend inventory mutation behavior and tests remain available for a future authorized adjustment workflow.

Item Delivery remains authoritative for stock entry. It creates a missing StationItem or increases an existing balance, writes positive DELIVERY movement history, and commits the header, Item snapshots, stock changes, and movements atomically. The dialog now follows the compact legacy structure: Station and Receiver, Item search, Available Items on the left, Selected Delivery Items with editable Qty on the right, review, and submit. History remains read-only with an Eye details action and compact snapshot table.

Responsibility-boundary verification passed: focused Delivery, Station Inventory, F12, Price/checkout integration, and checkout rollback coverage passed (**40 tests, 348 assertions**); the full Laravel suite passed (**139 tests, 1,068 assertions**). Frontend TypeScript checking, Electron production build, Pint, and `git diff --check` passed.

Price UI follow-up: the Price history table now shows only Item Code, Item Name, Price, and Status; Date and Action were removed from the table. Adding a Price remains the page's supported active-price change workflow, while the existing historical activation API remains unchanged.

Reconciled the implemented application with the compact density of the legacy HomeStay UI. Shared tables now use compact 12–13px typography, narrow rows, and regular-weight body data; shared inputs, buttons, badges, pagination, and dialogs are smaller while retaining accessible focus and responsive behavior. Conventional table actions are compact Lucide icons with accessible labels and titles. Product activation/deactivation uses CircleCheck/CircleOff rather than Delete. Destructive confirmations and primary form actions retain clear text.


Admin Station Inventory columns are Description, Item Code, Qty, Sold, Spoilage, and Remaining Qty. Qty is calculated with decimal database arithmetic as `Remaining + Sold + Spoilage`, so the displayed columns always reconcile while DELIVERY, signed ADJUSTMENT, and pre-ledger opening balances remain reflected through authoritative Remaining. Sold is absolute recorded SALE, Spoilage is absolute recorded SPOILAGE, and Remaining is `station_items.quantity`. F12 remains Item, Code, Unit, Sold, Spoilage, and Remaining.

Final reconciliation verification: focused inventory, Delivery, Spoilage, checkout, Price, and Customer/Credit coverage passed (**48 tests, 524 assertions**). The full Laravel suite passed (**139 tests, 1,070 assertions**); frontend TypeScript checking, Electron production build, Pint, migration status, and `git diff --check` passed. All existing migrations are applied and no migration was added.

Historical limitation: movement summaries begin with the current movement ledger. Pre-ledger balances were not reconstructed, Orders were not replayed, and missing history was not fabricated. A row can legitimately show zero recorded Delivered/Sold/Spoilage with a nonzero Remaining balance. No migration or database architecture change was introduced.

Verification: the full Laravel suite passed with a temporary test-only application key (**139 tests, 1,068 assertions**). Focused Station Inventory and POS inventory coverage passed (**16 tests, 133 assertions**). Pint, frontend TypeScript checking, the Electron production build, and `git diff --check` passed. The source-level visual audit covered implemented tables and dialogs; a live browser walkthrough could not be performed because local browser access was denied by the environment. No commit or push was made.

### Phase 10.16 status — Complete (2026-10-01)

Cash and Customer-linked Credit / Utang checkout are complete through the shared atomic Order workflow. Cash uses F3 and a focused Cash Received text dialog; Credit uses F4 and searchable Customer selection. The payment panel shows read-only totals, and Pay performs the checkout. Both methods retain server-side active-Price resolution, stale-price protection, Station stock locks, OrderItem snapshots, stock deduction, and SALE movements. Credit stores null Cash Received and Change and appears in Credit Monitoring.

The cashier remains inside POS for F7 Station Transactions, F9 quantity editing, F10 New Order, and F12 read-only Station Inventory; Esc exits POS. Available Items uses Station-scoped debounced AJAX name/code search, exact-code Enter, pagination, visible stock with unit, and icon-only Add. Current Order separates Item Code and uses icon-only quantity and remove actions. Quantity editing supports Backspace, Enter-to-update, one-unit arrow steps, and up to three fractional digits.

Successful payment opens an on-screen receipt preview with CMU HomeStay, Station, transaction number, snapshot Item lines, quantity × Unit Price, line prices, Total Price, Credit Customer when applicable, and the thank-you message. Receipt printer commands, Cash Drawer hardware, Discount, O.R Transactions, and F8 Credit Transactions remain deferred.

Latest verification for the POS follow-up: frontend TypeScript checking, Electron production build, focused POS API tests (9 tests, 61 assertions), and `git diff --check` passed. The earlier complete Phase 10.16 backend run remains recorded below as 136 tests and 1,043 assertions. Manual receipt-printer verification is unavailable because hardware integration has not started. These changes are uncommitted.

### POS item search layout update — 2026-10-01

- Replaced the generic post-payment summary with an on-screen receipt preview: CMU HomeStay and Station, transaction number, item name, quantity × snapshot Unit Price, line price, Total Price, and a thank-you message. Credit receipts include the Customer. This prepares the display structure for future printing without adding printer integration.

- Refined POS tables: Item names are regular weight, and Current Order now has a separate Item Code column. The Change Quantity field uses a decimal text input so Backspace edits normally; up/down controls step by one while preserving fractional quantities. POS displays integers as `2`, common fractional values as `1.50` or `2.50`, and keeps three-decimal precision where needed.

- Simplified the Available Items results into a Name, Item Code, Available, Unit Price, Action table with a plus-only Add control. Available shows quantity and unit together, such as `8 bottle`; zero-stock Add remains disabled with a tooltip. Current Order actions are pencil and trash icons with item-specific accessible labels and tooltips. Search, pagination, and exact-code Enter remain in place.

- Follow-up: restored Available Items to the left column and removed the food image. The AJAX name/code search and paginated results remain there; exact-code Enter and disabled zero-stock Add remain available. The cart and payment stay on the right, and the clock stays in the footer.
- Simplified POS dialogs by removing footer Cancel/Close actions where the header X already closes them. Change Quantity focuses and selects its input so a cashier can type and press Enter to update; the Update button remains.

- Moved the debounced AJAX Item search above Customer. The left column now contains only the food image, and the live Manila clock moved into the footer.
- The focused search shows a paginated dropdown of sellable Items, with name, code, Station stock, Price, and Add. Typing searches names or codes; Enter adds one exact-code match. Exact code matches rank first in the existing POS items response, even when many names also match. Zero-stock Items stay visible but cannot be added.
- Adding an Item clears the search. Escape or clicking outside closes the dropdown. Search errors remain near the field so the cart and payment area remain usable. Checkout, F12 Station Inventory, and database schema are unchanged.

### Development log — 2026-10-01 (POS F3/F4 payment controls)

- Replaced Cash/Credit radio buttons with plain-text F3 Cash and F4 Credit / Utang controls in the POS payment panel. Mode of Payment is the main heading; F3 and F4 align with Total Amount and Cash Received. The corresponding keys open Cash Received or the existing Customer selector while the POS is active. The heading and Pay show no icons. The shared application top bar is hidden only on POS; the POS masthead remains.
- Cash entry now happens in a dialog with one ordinary text input, Order Total, and live Change. There is no on-screen keypad. Confirming a valid amount returns to the POS; the panel shows read-only Cash Received and Change. Pay remains a separate action. Missing or insufficient Cash Received reopens the dialog before checkout.
- Cancelling a payment dialog preserves the previous method. Confirming Cash clears the selected Customer; selecting Credit clears the confirmed cash amount. Existing checkout API, stock and Price safeguards, and F7/F9/F10/F12/Esc behavior remain in place. No database migration was added.

The 2026-09-30 log below describes the previous radio-button UI and is retained as phase history.

### Development log — 2026-09-30 (Phase 10.16 and POS follow-up)

- Added Credit / Utang to the existing POS checkout. Cash remains valid for Walk-in sales; Credit requires an existing Customer and stores null Cash Received and Change. Both methods share server-side Price validation, Station stock locking, Order Item snapshots, stock deduction, and SALE movements in one database transaction. Credit sales appear in read-only Credit Monitoring; Accounting Office settlement is outside this POS.
- Reworked the POS screen using the existing green/yellow branding: a full-width cashier layout, food image, Station/User masthead, order and payment area, live Manila clock, and bottom action strip. The sidebar is hidden while POS is open and returns on Exit POS. Exit or New Order confirms before discarding an unpaid cart.
- Kept Cash/Credit radio buttons as the payment controls. Choosing Credit opens searchable Customer selection immediately; Credit becomes active after selection. Cancelling an initial selection returns to Cash; cancelling a later change keeps the selected Customer. Removed F3/F4 payment shortcuts.
- Added working bottom-bar actions and keyboard shortcuts: F7 shows current-Station completed Orders with search, date filters, pagination, and read-only details; F9 edits quantity directly for one line or offers a line picker for several; F10 starts a new Order with the existing confirmation; F12 shows searchable, paginated, read-only Station stock; Esc exits POS. Opening F7 or F12 does not clear the cart.
- Added authenticated `GET /api/pos/station-inventory`. The server derives the Station from the signed-in User, returns a 409 if none is assigned, and includes all assigned stock, including inactive or unpriced Items. `GET /api/pos/items` remains the separate sellable-Item source. F7 reuses the Orders list/detail APIs; Admin POS requests its current Station explicitly, while Cashier Orders are server-scoped to the assigned Station.
- Defined Credit-compatible nullable Cash Received and Change in the original `create_orders_table` migration for this clean development database. The POS dialog work adds no migration. Ctrl+D Discount, F6 O.R Transactions, and F8 Credit Transactions remain deferred and have no visible shortcut buttons.
- Last verification for the implementation: 136 Laravel tests and 1,043 assertions passed; frontend type checking, Electron build, Pint, and `git diff --check` passed; Laravel showed no pending migrations. Manual UI walkthrough was not recorded. This documentation update does not rerun those checks. No commit or push was made for this phase.

Notes for earlier phases below record the state *at that time*; use this log and the current-state sections above them for the latest POS behavior.

### POS shortcut and dialog update

The POS keeps the cart visible while F7 opens current-Station read-only transaction history and details, F9 opens quantity editing (or a line picker for multiple cart items), and F12 opens searchable read-only Station inventory. F10 keeps the existing New Order confirmation; Esc keeps the Exit POS confirmation for an unsent cart. F3/F4 shortcuts were removed: selecting Credit by radio button opens the Customer dialog immediately, and cancelling without a selection returns to Cash. The inventory dialog includes inactive and unpriced assigned Items via a new authenticated Station-scoped read endpoint. Ctrl+D Discount, F6 O.R Transactions, and F8 Credit Transactions are not displayed or implemented in this phase.

### Phase 10.16 current-state note

**Complete.** POS supports Cash and Credit / Utang in one checkout transaction. Cash requires confirmed Cash Received, calculates Change, and allows Walk-in Orders. Credit requires a Customer selected through the searchable, paginated Customer dialog; the backend validates the ID before writes. A Credit Order has `payment_method = credit`, a Customer FK, and null Cash Received/Change. Both payment methods use the same StationItem and Item locks, active Price and stale-price checks, OrderItem snapshots, stock deduction, and negative SALE movements. Successful Credit Orders appear in Credit Monitoring from Orders. The original `create_orders_table` migration defines nullable Cash Received and Change fields; the development schema already matches it. Credit Monitoring Total is recorded Credit sales, not outstanding balance. Customer Balance is unavailable without Accounting Office settlement data; this POS does not settle Credit. The current cashier UX and receipt-preview follow-ups are summarized at the top of this handoff. Earlier phase notes below are historical.

### Phase 10.15 current-state note

Customer Management is now Admin-only and supports list/search/pagination and adding a name plus address. Customers are separate from Consignees. The Balance column is intentionally unavailable because the connected Accounting Office settlement source is not modeled here. `orders.customer_id` is nullable for cash/Walk-in and has a restrictive Customer FK; Order model writes require a Customer for `payment_method = credit`. There is no credit checkout endpoint or UI yet, so Credit Monitoring will show records only when credit Orders exist through a future supported workflow or existing connected data. Credit Monitoring is Admin-only, read-only, filtered by search and inclusive Manila dates, and shows Utang, calendar-day Age, and a fixed-cent Total Amount across all matching rows. The total is recorded credit sales, not outstanding balance. Accounting Office owns settlement; this POS does not pay or settle credit. The sidebar order and cash checkout remain unchanged. Earlier phase notes below are historical.

### Phase 10.14.1 current-state note


### Phase 10.14 current-state note

Spoilage Management now has Admin-only list, detail, options, and create APIs plus a Station-scoped cart and read-only history screen. Multiple Items may be recorded under one unique `SPL-YYYYMMDD-######` number with optional reason and Item identity snapshots. The backend locks StationItem rows before Item rows, rechecks stock, and atomically deducts `station_items.quantity` with negative `SPOILAGE` movements. Insufficient current stock returns 409; the UI preserves the cart and refreshes availability. Inactive Items with positive Station stock remain eligible. Price is not required; `items.quantity` is not updated. Withdrawal, Receiving, and advanced movement history UI remain deferred. Older phase notes below are historical.

### Phase 10.13 current-state note

Item Delivery now has Admin-only list, detail, options, and create APIs plus a management screen with a cart, confirmation, and read-only history. Each delivery has a unique `DEL-YYYYMMDD-######` reference, Station, authenticated delivering User, Station-assigned End User receiver, and Item details with code/name/unit snapshots. A transaction increases `station_items.quantity` and records positive `DELIVERY` movements; first-time assignments use Station serialization and the StationItem uniqueness constraint. `items.quantity` is not updated and no Price is required. POS Orders remain separate. Delivery history cannot be edited or deleted. Receiving, Withdrawal, Spoilage, and movement history UI remain deferred. Older phase notes below are historical.

### Phase 10.12 current-state note

Price Management now provides Admin-only `GET /api/prices`, `POST /api/prices`, `POST /api/prices/{price}/activate`, and `GET /api/price-item-options`. The UI lists price history with live search and pagination, adds a new active Price, and confirms historical activation. Parent Item row locking serializes activation. There is no Price delete endpoint.

New POS listings and checkout use the active `prices.amount`; `items.price` remains a legacy column for initial Item creation/backfill and is not synchronized after Price changes. Checkout requires each line's displayed `expectedUnitPrice` and returns 409 plus current prices when it is stale. The cart remains for review and Pay must be pressed again. `order_items.unit_price` remains the sale snapshot; `station_items.quantity` remains authoritative stock and SALE/ADJUSTMENT movement behavior remains unchanged. The Phase 10.11B notes below are historical.

### Phase 10.11B current-state note

Schema foundation adds `items.is_active`, `prices`, and `inventory_movements`. Item Management writes price history on price changes; checkout still reads transitional `items.price`. Checkout and POS listings reject inactive Items; historical Order Items remain readable. New sales and Admin balance edits write SALE and ADJUSTMENT movements atomically with `station_items.quantity`, which remains authoritative. Earlier Orders are not replayed. `items.quantity` is transitional. Delivery, Receiving, Spoilage, Withdrawal, and Price Management screens remain future phases. POS Orders and Item Deliveries are separate business records.

Older next-phase and deferred-feature statements below describe their original phases rather than current implementation status.

> Current project state, decisions, completed discovery, open questions, and next steps.

### Project Documentation

- [[Architecture]]
- [[PRD]]
- [[Rules]]
- [[Requirement]]
---

# 1. Project Direction

The project will be developed using:

Electron
+
React
+
TypeScript
+
Laravel
+
MySQL

The system will initially target Windows desktop computers.

# 2. Current Development Direction

The team decided to slow down development and first understand the existing POS before implementing additional features.

The objective is:

> Rebuild and modernize the existing University HomeStay POS workflow instead of immediately creating a much larger POS platform.

---

# 3. Existing System Screens Reviewed

The following screens have been reviewed from the existing application:

- Login
- Main Dashboard
- Employee
- Items
- Station
- Orders / POS
- Consignee
- Consignment

---

# 4. Existing Dashboard

The current dashboard contains:

```
Employee
Items
Station
Orders
Consignee
Consignment
```

These modules are considered part of the initial baseline.

---

# 5. Employee Screen Observed

Fields:

```
Name
Email
Password
Confirm Password
Station
```

Actions:

```
Search
Add
Update
Delete
```

The employee is associated with a station.

---

# 6. Items Screen Observed

Fields:

```
Description
Item Code
Price
Quantity
Unit
```

Actions:

```
Search
Add
Update
Delete
```

Items are used by the POS order screen.

---

# 7. Station Screen Observed

Fields:

```
Station Name
Location
Description
```

Actions:

```
Search
Add
Update
Delete
```

Example existing stations include:

```
Main Station
Sugbahan
```

---

# 9. Consignee Screen Observed

Fields:

```
Name
Contact Number
```

Actions:

```
Search
Add
Update
```

The current interface does not display a Delete button.

Example:

```
Name       Contact Number
-------------------------
lorie      099123213
```

---

# 10. Consignment Screen Observed

The current screen displays:

```
Name
Email
Password
Confirm Password
Station
Consignee Name
```

It also provides:

```
Add Consignee
Search
Add
Update
Delete
```

The displayed table contains user-like information:

```
Name
Email
Password
Station ID
```

### Important Pending Question

The actual business purpose of the Consignment module has not yet been confirmed.

Do not finalize the Laravel `consignments` database structure until the supervisor/end user explains what this module represents.

---

# 11. POS Screen Observed

The existing POS includes:

```
University HomeStay POS
Station
User
Item Search
Item List
Order List
Transaction Number
Total Amount
Mode of Payment
Cash
Change
Pay
New Order
Change Quantity
View Transactions
```

The primary workflow is:

```
Search Item
 ↓
Add Item
 ↓
Change Quantity
 ↓
Calculate Total
 ↓
Enter Cash
 ↓
Calculate Change
 ↓
Pay
```

---

# 12. Hardware Scope

Initial hardware requirement is intentionally small:

```
Computer
Receipt Printer
Cash Drawer
```

No barcode scanner or payment terminal is currently required.

The receipt printer and cash drawer must be tested before final hardware implementation.

---

# 13. Architecture Decision

The proposed architecture is:

```
Electron
   ↓
React + TypeScript
   ↓
Laravel API
   ↓
MySQL
```

Hardware:

```
Electron
   ↓
Receipt Printer
   ↓
Cash Drawer
```

---

# 14. Database Direction

Initial Laravel Eloquent models:

```
User
Station
Item
Consignee
Order
OrderItem
Consignment
```

Initial table names:

```
users
stations
items
consignees
orders
order_items
consignments
```

The final `consignments` structure is pending business clarification.

---

# 15. Naming Decision

Database:

```
snake_case
plural
```

Example:

```
order_items
station_id
contact_number
total_amount
```

Laravel models:

```
PascalCase
singular
```

Example:

```
OrderItem
Consignee
```

PHP functions:

```
camelCase
```

Example:

```
calculateTotal()
processPayment()
```

PHP variables:

```
camelCase
```

Example:

```
$totalAmount
$cashReceived
```

React components:

```
PascalCase
```

Example:

```
OrderPage.tsx
PaymentPanel.tsx
```

React functions:

```
camelCase
```

Example:

```
handlePayment()
calculateChange()
```

---

# 16. Current Scope

### Included

```
Login
Dashboard
Employee
Items
Station
Orders / POS
Consignee
Consignment
Payment
Transactions
Receipt Printer
Cash Drawer
```

### Not Included Yet

```
Mobile application
Customer application
Customer food menu
Online ordering
Online payment
Delivery
Advanced analytics
AI features
```

---

# 17. Future Idea — Customer Food Menu

A future version may expose selected food information through the Laravel backend.

Possible customer interface:

```
Food
Price
Availability
Limited
Special
Description
```

Possible architecture:

```
Laravel API
     │
     ├── Electron POS
     │
     └── Customer Web / Mobile
```

This is a future enhancement and must not affect the current desktop MVP.

---

# 18. Current Phase

## Frontend UI cleanup — 2026-09-27

- Refined the existing typography, spacing, surface, focus, table, modal, Login, Dashboard, application-shell, POS, and Transaction History styles without changing routes or workflows
- Added shared `SearchField` and `Pagination` components and removed the duplicated page-specific search and pagination presentation rules
- Improved narrow-window stacking, table overflow, action wrapping, and Order Details dialog containment
- Corrected the Payment panel to use defined design tokens
- Standardized quantity presentation across Item, Station Inventory, POS, validation feedback, and Transaction History: whole values omit `.000`, trailing fractional zeroes are removed, and meaningful values up to three decimal places remain visible
- Quantity storage, API payloads, validation, Station availability, and fixed-point checkout calculations remain three-decimal and unchanged

Verification: frontend TypeScript checking, Electron production build, and `git diff --check` pass. Live visual click-through remains pending because the available desktop/browser inspection runtime could not initialize in the Codex session.

## Phase 10.10 — Transaction History

Status: **COMPLETE**

- Added authenticated read-only `GET /api/orders` and `GET /api/orders/{order}` endpoints
- Admins can view all transactions and filter by Station; End Users are forcibly scoped to their assigned Station
- Added live 350 ms search across Order Number, Cashier, and Station, basic From/To date filters, ten-row pagination, and newest-first sorting
- Added Transaction History navigation, POS `View Transactions`, a read-only transaction table, and centered Order Details
- Details display historical Order Item code, name, unit, quantity, unit-price, and subtotal snapshots plus Total, Cash, and Change
- Generic Order POST, PUT, PATCH, and DELETE methods are not exposed; no editing, deletion, void, refund, or stock reversal exists
- Resolved: Transaction History, transaction search, and transaction details
- Still deferred: Customer, `is_settled`, Remit/remittance/settlement, void/refund/correction/stock reversal, Receipt Printer, Cash Drawer/ESC-POS, additional or split payments, payments table, legacy Price table verification, `items.quantity` cleanup, Receiving, Withdrawal, Spoilage, inventory movement history, OTP/2FA, and customer web/mobile ordering

Verification: **96 tests, 577 assertions passed**, including **7 Transaction History tests, 56 assertions**. Checkout row-locking, forced rollback, stock deduction, POS inventory, authentication, and all existing CRUD regressions remain green. PHP 8.2 Pint, frontend TypeScript checking, the Electron production build, route inspection, and `git diff --check` passed.

Next phase is intentionally unspecified pending review. Hardware and deferred financial workflows must not start automatically.

## Phase 10.9 — Payment & Order Finalization

Status: **COMPLETE**

- Added `orders` and `order_items` with restrictive master-data foreign keys and historical Item snapshots
- Added `Order`, `OrderItem`, and their Station, Cashier, and Item relationships
- Added `POST /api/pos/checkout` behind `auth:sanctum` for Admin and End User accounts assigned to a Station
- Checkout trusts only Item IDs, quantities, Cash payment method, and Cash received; Station, Cashier, prices, subtotals, total, Change, and Order Number are server-authoritative
- Added `ORD-YYYYMMDD-######` permanent Order Numbers generated after database identity allocation
- Added locked Station stock revalidation, half-up line rounding, atomic Order/Order Item creation, and `station_items.quantity` deduction inside `DB::transaction()`
- `items.quantity` is not modified
- Added Cash Received, Change preview, protected Pay action, success summary, inventory refresh, and cart reset only after successful payment
- Failed validation, stale stock, network errors, and backend errors preserve the cart; stale-stock validation refreshes available inventory
- Resolved: Orders persistence, Order Items persistence, permanent Order Number, Cash payment, Cash Received, Change, authoritative totals, and automatic Station inventory deduction
- Still deferred: `items.quantity` cleanup, legacy Price table verification, Customer, Remit, settlement/remittance, Transaction History/search/details, void/refund/stock reversal, other or split payment methods, a payments table, Receipt Printer, Cash Drawer/ESC-POS, Receiving, Withdrawal, Spoilage, inventory movement history, OTP/2FA, and customer web/mobile ordering

Verification: **89 tests, 521 assertions passed**, including **10 checkout tests, 63 assertions**. Forced Order Item and Station stock-update failures prove transaction rollback. PHP 8.2 Pint, frontend TypeScript checking, the Electron production build, both development migrations, route middleware inspection, and `git diff --check` passed.

Next: **Phase 10.10 — Transaction History**. It is not implemented and requires explicit approval.

## Phase 10.8 — Orders / POS Foundation

Status: **COMPLETE**

- Replaced the Orders placeholder with an authenticated, station-scoped desktop POS interface
- Added `GET /api/pos/items` behind `auth:sanctum`; both Admin and End User accounts use their assigned Station, and accounts without one receive HTTP `409`
- Station resolution comes only from the authenticated User; client-supplied `station_id` values are ignored
- Available quantity comes only from `station_items.quantity`; current Item price and readable `items.units_backup` are returned for the temporary cart
- Added 350 ms cancellable live search, pagination, zero-stock visibility with disabled Add controls, User/Station context, and backend-unavailable handling
- Added a frontend-only cart with duplicate-free Add/increment, three-decimal quantity editing and validation, Remove, New Order confirmation, and integer fixed-decimal peso totals
- The cart does not persist and performs no inventory, order, order-item, or payment writes
- Reorder Point remains available internally for Station Inventory status logic but is not displayed in the current UI; `units_backup` also remains implemented internally and supplies the readable POS unit
- Added no migrations, packages, Services, Repositories, transactions, payment controls, order numbers, transaction history, printing, or keyboard shortcuts

Verification: **79 tests, 458 assertions passed**; the POS endpoint tests cover authentication, Admin and End User access, authenticated Station isolation, missing-Station `409`, manipulated `station_id`, Station quantity as the availability source, current price and readable unit mapping, search, pagination, ordering, and zero-stock inclusion. PHP 8.2 Pint, TypeScript checking, the Electron production build, migration status, and `git diff --check` passed.

Next: **Phase 10.9 — Payment & Order Finalization**. It must re-fetch Station inventory and Item prices, validate quantities, calculate authoritative totals, generate the order number, and perform order, payment, and inventory writes atomically. Phase 10.9 is not implemented.

## Phase 10.7 — Station Inventory Foundation

Status: **COMPLETE**

- Legacy `station_items` evidence reviewed and implemented with clean Laravel names
- Added `station_items`: restrictive Station/Item foreign keys, `DECIMAL(12,3)` quantity, timestamps, and unique `(station_id, item_id)`
- Added `StationItem`, its Station/Item relationships, Admin-only CRUD, filtering, live search, pagination, assignment, quantity editing, Item-threshold Low Stock status, and safe removal
- Preserved `items.quantity` as transitional global quantity without hidden synchronization
- Assigned master Items and Stations are protected from deletion
- Added scalable authorized Item lookup and complete Station options
- Added no Orders, Order Items, payments, stock deduction, Receiving, Withdrawal, Spoilage, Price table, inventory movement table, Service, or Repository


Resolved: Station-to-Item inventory relationship, station-specific quantity, Item-level reorder point, and the legacy unit fields. Legacy numeric unit values are identifiers stored in `items.unit`; readable unit labels are stored in `items.units_backup`.


## Phase 10.6 — Consignment Account Management

Status: **COMPLETE**

- Reviewed the legacy Consignment screen and confirmed it manages accounts, not goods transactions
- Reused `users`, `stations`, and `consignees`; added nullable restrictive `users.station_id` and `users.consignee_id`
- Added User-to-Station and User-to-Consignee relationships and inverse relationships
- Extended Employee Management with a Station column and optional Station dropdown backed by `users.station_id`; raw IDs remain hidden from users
- Added Admin-only `/api/consignment-accounts` CRUD plus a complete authorized options endpoint
- Added `ConsignmentAccountController`, Store/Update Form Requests, and a password-safe Resource
- New accounts retain the existing `end_user` role; no third role was introduced
- Passwords remain hashed, confirmation is never persisted, existing passwords are never loaded, and blank edit passwords preserve the hash
- Added Station/Consignee selection, Add Consignee shortcut, live 350 ms search, cancellation, pagination, and centered deletion
- Assigned Stations and Consignees now return a safe 409 instead of leaking a foreign-key error
- Added no `consignments`, `consignment_items`, Service, Repository, transaction wrapper, or inventory behavior

Verification: **69 tests, 364 assertions passed**; TypeScript and Electron production build passed. Employee Station assignment, reassignment, clearing, Station-name search, complete options, and invalid IDs are covered. The relationship columns live in the base users schema, while the existing Station and Consignee migrations add their constraints only after those referenced tables exist; no separate Phase 10.6 migration file is retained.

Resolved: Employee/User-to-Station, Consignment Account-to-Station, and Consignment Account-to-Consignee associations.


## Phase 10.5 — Consignee Management

Status:

```
COMPLETE
```

### Phase 10.5 deliverables

- Introduced the `consignees` table with required `name`; nullable string `contact_number`, nullable `email`, nullable text `address`; and timestamps
- Added the `Consignee` Eloquent model without speculative relationships
- Added `Api\ConsigneeController`, one shared `StoreConsigneeRequest` for create/update, and `ConsigneeResource`
- Added `GET/POST /api/consignees` and `GET/PUT/PATCH/DELETE /api/consignees/{consignee}`
- Reused `auth:sanctum`, the `admin` alias, and `EnsureUserIsAdmin`
- Added list, create, edit, and centered delete-confirmation UI
- Added 350 ms live name/contact-number/email search, request cancellation, inline X clearing, zero-result feedback, and 10-record pagination
- Preserved contact numbers as strings and normalized blank optional fields to `null`
- Used direct Controller-to-Eloquent CRUD without a Service, Repository, raw SQL, or transaction
- Added no Consignee-to-Item or Consignee-to-Consignment relationship; deletion must be revisited in Phase 10.6

### Phase 10.5 verification — 2026-09-27

| Check | Result |
|---|---|
| Complete Laravel test suite | PASS — 65 tests, 322 assertions |
| Consignee API authorization | PASS — unauthenticated 401; End User 403; Admin allowed |
| Create/show/PUT/PATCH/delete, required name, optional fields, valid/invalid email | PASS |
| String contact number, three-field search, zero results, empty search, and pagination | PASS |
| Route middleware order | PASS — `auth:sanctum`, then `EnsureUserIsAdmin` |
| MySQL/MariaDB migration | PASS — `2026_09_27_030000_create_consignees_table` applied |
| Live API create/search/PATCH/delete | PASS — string contact number preserved; disposable record cleaned up |
| PHP 8.2 `vendor/bin/pint --test` | PASS |
| Frontend TypeScript check | PASS |
| Electron production build | PASS — main, preload, and renderer |
| `git diff --check` | PASS |

### Deferred feature register carried forward

- Employee-to-Station assignment
- Consignee-to-Consignment relationship
- Consignment-to-Item relationship
- Automatic Item quantity deduction, stock-in/out, movement history, reorder levels, and low-stock notifications
- Item availability/status and End User Item read access
- Station-to-Order relationship, Orders, Payments, and transaction processing
- Receipt printing, cash drawer, ESC/POS, and USB integration
- OTP/2FA and other advanced authentication
- Customer web/mobile food menu

## Phase 10.4 — Item Management

Status:

```
COMPLETE
```

### Phase 10.4 deliverables

- Introduced the `items` table with unique required string `item_code`, required `name`, fixed-precision `quantity`, readable `units_backup`, legacy unit code `unit`, Item-level `reorder_point`, fixed-precision `price`, and timestamps
- Added the `Item` Eloquent model with `decimal:3` quantity and `decimal:2` price casts and no premature relationships
- Added `Api\ItemController`, `StoreItemRequest`, `UpdateItemRequest`, and a safe `ItemResource`
- Added `GET/POST /api/items` and `GET/PUT/PATCH/DELETE /api/items/{item}`
- Reused `auth:sanctum`, the `admin` alias, and `EnsureUserIsAdmin`
- Added Item list, create, edit, centered delete confirmation, and Philippine peso display formatting
- Added 350 ms live item-code/name/unit-name search, request cancellation, inline X clearing, zero-result feedback, and 10-record pagination
- Added suggested readable unit labels while allowing custom `units_backup` values, preserved the separate legacy unit code, and added no units table
- Kept legacy unit-code and reorder-point fields hidden from Item Management; the UI retains the simple Item Code, Item Name, Quantity, Unit, and Price display
- Kept the Item reorder point hidden from Station Inventory as well; only the computed Low Stock/In Stock status is displayed
- Kept API prices as two-decimal strings and kept the peso symbol out of database values
- Allowed duplicate Item names because no uniqueness requirement has been established
- Used Controller-to-Eloquent CRUD without a Service, Repository, raw SQL, or unnecessary transaction
- Added initial Item quantity, unit label/code, and reorder point as required by the confirmed legacy format, while deferring automatic deduction, stock-in/out, inventory history, low-stock notifications, and order-based quantity updates
- Hardware and advanced authentication remain deferred

### Phase 10.4 verification — 2026-09-27

| Check | Result |
|---|---|
| Complete Laravel test suite | PASS — 59 tests, 282 assertions |
| Item API authorization | PASS — unauthenticated 401; End User 403; Admin allowed |
| Item create/show/PUT/PATCH/delete | PASS |
| Required unique item code, name, quantity, unit label/code, reorder point, and price | PASS |
| Quantity/reorder-point/price precision, invalid/negative values, and required units | PASS |
| Duplicate names, item-code/name/unit-name search, zero results, empty search, and 10-record pagination | PASS |
| Route middleware order | PASS — `auth:sanctum`, then `EnsureUserIsAdmin` |
| MySQL/MariaDB migration | PASS — `2026_09_27_020000_create_items_table` applied in batch 4 |
| Live API create/search/PATCH/delete | PASS — decimal strings preserved; disposable record cleaned up |
| PHP 8.2 `vendor/bin/pint --test` | PASS |
| Frontend TypeScript check | PASS |
| Electron production build | PASS — main, preload, and renderer |
| Public `/api/health` | PASS — running API returned `status: ok` |
| `git diff --check` | PASS |

## Phase 10.2 — Station Management

Status:

```
COMPLETE
```

### Phase 10.2 deliverables

- Introduced the `stations` table with unique `name`, required `location`, nullable `description`, and timestamps
- Added the `Station` Eloquent model without premature relationships
- Added `Api\StationController`, `StoreStationRequest`, `UpdateStationRequest`, and a safe `StationResource`
- Added `GET/POST /api/stations` and `GET/PUT/PATCH/DELETE /api/stations/{station}`
- Reused `auth:sanctum`, the `admin` alias, and `EnsureUserIsAdmin` for authoritative Admin-only access
- Added Station list, create, edit, and centered delete confirmation UI
- Added 350 ms live name/location/description search, request cancellation, inline X clearing, and 10-record pagination
- Used Controller-to-Eloquent CRUD without a Service, Repository, raw SQL, or unnecessary transaction
- Added no employee assignment, business relationship, hardware field, or package

### Phase 10.2 verification — 2026-09-27

| Check | Result |
|---|---|
| Complete Laravel test suite | PASS — 40 tests, 160 assertions |
| Station API authorization | PASS — unauthenticated 401; End User 403; Admin allowed |
| Station create/show/update/delete and validation | PASS |
| PUT, PATCH, same-name update, unique-name validation | PASS |
| Name/location/description/zero-result/empty search and 10-record pagination | PASS |
| Live location create/search/delete against MySQL/MariaDB | PASS — disposable record cleaned up |
| Route middleware order | PASS — `auth:sanctum`, then `EnsureUserIsAdmin` |
| MySQL/MariaDB migration | PASS — `2026_09_27_000000_create_stations_table` applied |
| PHP 8.2 `vendor/bin/pint --test` | PASS |
| `npm run typecheck` | PASS |
| `npm run build` (Electron main, preload, renderer) | PASS |
| Live Admin Station page and centered Add Station dialog | PASS |
| `git diff --check` | PASS |

Native Electron window click-through remains subject to the previously documented local Chromium AppData cache permission issue. The production main, preload, and renderer bundles compile successfully; IPC code was not changed.

## Phase 10.1 — Employee Management

Status:

```
COMPLETE
```

### Phase 10.1 deliverables

- Employee Management implemented against the existing `users` table and `User` model
- No `employees` table, Employee model, schema migration, or new package added
- Canonical REST endpoints: `GET/POST /api/users` and `GET/PUT/DELETE /api/users/{user}`
- Laravel Sanctum authentication plus one simple `EnsureUserIsAdmin` middleware enforce Admin-only access
- Existing roles remain exactly `admin` and `end_user`
- Paginated, name-sorted employee list with 350 ms debounced live name/email search and an inline clear control
- Add, edit, optional password replacement, and centered delete confirmation
- Backend-authoritative Form Request validation and safe `UserResource` responses
- Employee Form Requests are kept directly under `app/Http/Requests`; API controllers remain conventionally grouped
- User CRUD uses Eloquent directly without a Service, Repository, or unnecessary transaction wrapper
- Passwords remain write-only and are hashed by the existing User model cast
- Signed-in Admin cannot delete their own account
- Last remaining Admin cannot be deleted or demoted
- Human-readable validation, authorization, conflict, server, and network feedback
- Hardware and advanced authentication remain postponed

### Phase 10.1 verification — 2026-09-26

| Check | Result |
|---|---|
| Laravel user-management/auth/health feature tests | PASS — 32 tests, 115 assertions |
| Admin-only API authorization (401/403) | PASS |
| `/api/users` middleware order (`auth:sanctum` then `EnsureUserIsAdmin`) | PASS |
| Create Admin/End User, validation, hashing, and safe responses | PASS |
| Update with unchanged/replacement password | PASS |
| Delete, self-delete, and last-Admin safeguards | PASS |
| Live MySQL API create/update/replacement-login/delete with cleanup; 401/403 checks | PASS |
| `npm run typecheck` | PASS |
| `npm run build` (Electron main, preload, and renderer) | PASS |
| Live Admin list/search/edit, validation, self-delete UI, and centered delete dialog | PASS |
| Live 350 ms search debounce and inline X clear behavior | PASS |
| Live End User navigation and manual `/employees` route denial | PASS |
| Dashboard, Orders placeholder, and logout regression | PASS |
| PHP 8.2 `vendor/bin/pint --test` | PASS |
| Migration status | PASS — existing migrations applied; no new migration required |

### Architecture simplification — 2026-09-26

- Replaced the Employee Management Gate with the `EnsureUserIsAdmin` route middleware
- Preserved `auth:sanctum` before role authorization and the existing 401/403 behavior
- Flattened `StoreUserRequest` and `UpdateUserRequest` into `app/Http/Requests`
- Removed transaction and row-lock wrappers from single-model user update/delete operations
- Preserved self-delete and last-Admin application checks
- Replaced Search/Clear buttons with 350 ms debounced live search and an inline X clear control
- Established Controller-to-Eloquent as the default CRUD path; Services remain reserved for real multi-step operations and Repositories are not used

Windows environment note: the native Electron development process currently exits before exposing a window because Chromium cannot create its cache under `%APPDATA%\university-homestay-pos` (`Access is denied`). The same main/preload/renderer sources compile successfully, the IPC implementation was not changed, and the live Vite renderer was exercised through the in-app browser. Resolve the local AppData cache permissions before repeating a native-window IPC click-through.

## Phase 9 — Dashboard & Role-Aware Navigation Foundation

Status:

```
COMPLETE
```

### Phase 9 deliverables

- Simple Dashboard using authenticated `currentUser` name, email, and human-readable role
- Canonical authenticated landing route: `/dashboard`
- End User navigation: Dashboard and Orders / POS only
- Admin-only frontend routes redirect End Users to `/dashboard`
- Unauthenticated application routes remain protected by the Phase 8 auth guard
- Existing Phase 4 application shell, header, sidebar, placeholders, Lucide icons, and design tokens reused
- Existing Phase 8 logout flow reused; no duplicate authentication state or logout mechanism
- No fake Dashboard statistics, business CRUD, Dashboard APIs, database changes, or new packages
- Hardware and advanced authentication remain postponed
- Frontend role visibility is UX only; Laravel authorization remains mandatory for future protected APIs

### Phase 9 verification — 2026-09-26

| Check | Result |
|---|---|
| Admin login, Dashboard, eight navigation entries, and all placeholder routes | PASS |
| End User login, Dashboard, and Orders / POS navigation only | PASS |
| End User manual access to `/employees` redirects to `/dashboard` | PASS |
| Active sidebar state (`aria-current` plus visible selected treatment) | PASS |
| Unauthenticated, unknown, and authenticated-login route handling | PASS |
| Admin and End User logout | PASS |
| `/api/health` and `/api/current-user` regression checks | PASS |
| Electron main/preload build and development launch; IPC bridge unchanged | PASS |
| `npm run typecheck` | PASS |
| `npm run build` | PASS |
| `php artisan test` | PASS — 16 tests, 60 assertions |
| Laravel version | PASS — 12.69.2 |

## Phase 8 — Simple Authentication / Login Foundation

Status:

```
COMPLETE
```

### Phase 8 deliverables

- Laravel Sanctum personal access tokens (`laravel/sanctum` ^4.3)
- Existing `users` table reused; `role` column added (`admin` | `end_user`)
- Endpoints: `POST /api/login`, `POST /api/logout`, `GET /api/current-user`
- Login rate limited (`throttle:login`, 5/min per email+IP)
- Development seed users (dev-only passwords — see seeder)
- Frontend Login page, AuthProvider/`currentUser`, protected routes, header logout
- Logout revokes only the current Sanctum token so other sessions remain valid
- Authenticated HTTP 401 responses centrally clear the token/user and return protected routes to Login
- Backend-unavailable logout still clears the local session and displays a warning on Login
- **Not** implemented: OTP, 2FA, password reset, email verification, employee CRUD, social login

### Phase 7/8 verification and hardening — 2026-09-26

The shared frontend/backend connection was reviewed before further product work. Corrections completed:

- Packaged Electron renderer now loads through the registered standard and secure `pos://app` protocol instead of `file://`.
- Laravel CORS allows only the two documented Vite origins plus `pos://app`; untrusted `Origin: null` remains rejected.
- `ImportMeta.env` declarations were corrected so the full frontend TypeScript check passes.
- The shared API client now preserves normal Laravel 422 validation messages and handles HTTP 429 without applying login-specific wording to every module.
- Sanctum logout now revokes only the active token instead of every token owned by the user.
- Invalid or expired authenticated sessions now clear centralized frontend auth state and return the user to Login.
- A startup network failure reports that the saved session could not be checked without discarding its token.
- Logout remains locally safe when Laravel is unavailable and reports that remote revocation could not be confirmed.
- Laravel Pint formatting was applied with PHP 8.2.12.

Verification results:

| Check | Result |
|---|---|
| `npm run typecheck` | PASS |
| `npm run build` | PASS |
| `php artisan test` (PATH PHP 8.2.12 with SQLite) | PASS — 16 tests, 60 assertions |
| PHP 8.2 `vendor/bin/pint --test` | PASS after formatting |
| Packaged `pos://app` CORS test | PASS |
| Untrusted `Origin: null` rejection test | PASS |
| Configured MySQL/MariaDB migrations and development users | PASS |
| Live HTTP login/current-user/logout/revoked-token/validation/health flow | PASS |
| Live renderer login, dashboard, logout, and protected-route flow | PASS |
| Invalid-token redirect with session-ended feedback | PASS |
| Backend-unavailable local logout with warning | PASS |

PHP 8.2 environment note: XAMPP PHP 8.2.12 is the primary PHP on PATH and is used for all Laravel operations including tests and Pint.

Repository note: the workspace is connected to `https://github.com/codelikeaproz/pos.git`; the Phase 8 baseline is on `main`. Authentication hardening changes remain local until an explicit commit/push request.

### Development credentials (local only — never use in production)

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@example.com` | `password` |
| End User | `operator@example.com` | `password` |

### Prior phases

- Phase 1 — Environment Verification: **COMPLETE**
- Phase 2 — Frontend Desktop Shell: **COMPLETE**
- Phase 3 — Electron Foundation: **COMPLETE**
- Phase 4 — Frontend Foundation: **COMPLETE**
- Phase 5 — Laravel 12 Backend Foundation: **COMPLETE**
- Phase 6 — API Foundation: **COMPLETE**
- Phase 7 — Frontend ↔ Laravel API Connection: **COMPLETE**

### Environment decisions (still in force)

1. **Laravel:** **Laravel 12** (locked). Do **not** use Laravel 13. See [[Requirement]].
2. **PHP:** 8.2.12 from XAMPP is the primary PHP on PATH and is used for all Laravel operations.
3. **Database (local):** XAMPP MariaDB 10.4.32; DB `pos_homestay`; target MySQL 8.4 LTS for production.
4. **Node:** v22.14.0 acceptable for frontend development.
5. **Phase boundary:** Phase 10.10 is complete. No next phase has been approved.

Related: [[Architecture]] · [[Requirement]] · [[Rules]] · [[PRD]]

---

# 19. Next Steps

Immediate next phase (**awaiting explicit go-ahead**):

1. Review and approve Phase 10.10 Transaction History

Then:

2. Remaining confirmed Master Data modules
3. Hardware integration

Frontend run:

```
cd frontend
npm install
npm run dev
```

Backend run:

```
cd backend
php artisan serve
```

Health: `http://127.0.0.1:8000/api/health`

Auth: `POST /api/login`, `GET /api/current-user`, `POST /api/logout`

Frontend API base URL (Vite): `VITE_API_BASE_URL` in `frontend/.env`

Business / product confirmations (still open):

1. Confirm the exact purpose of Consignment.
2. Confirm the meaning of Consignee in the business workflow.
3. Confirm the Employee/User roles.
4. Confirm whether Orders and Transactions are separate concepts.
5. Confirm inventory behavior when an order is completed.
6. Identify the exact receipt printer model.
7. Identify the exact cash drawer model.
8. Test printer and cash drawer compatibility.
9. Finalize database relationships.
10. Create Laravel POS domain migrations.

---

# 20. Handoff Note

The team should not begin by implementing every feature simultaneously.

Recommended sequence:

```
Understand
   ↓
Database Design
   ↓
Laravel API
   ↓
Authentication
   ↓
Dashboard
   ↓
Management Modules
   ↓
POS
   ↓
Payment
   ↓
Hardware
   ↓
Testing
   ↓
Deployment
```

Each phase should be completed and verified before moving to the next.

---

# 21. Important Principle

> Preserve the existing workflow first. Improve it second. Expand it later.

The new architecture should make the system easier to maintain without unnecessarily changing how the users currently operate the POS.
### Phase 10.22C — Inventory Reconciliation (2026-10-21)

Implemented Admin-only reconciliation inside finalized Monthly End Inventory detail. Admins can select pending Short/Over rows, select all pending discrepancies, review stored variance against current live stock, and reconcile the selection. The backend re-derives every variance, locks report and stock records, blocks zero/already-reconciled/missing/negative-result items, and rolls back the full batch on any failure.

Successful rows update current `station_items.quantity` by the signed variance, create traceable ADJUSTMENT movements, and record reconciled actor/time/movement metadata without changing the historical Monthly End snapshot. The UI shows Matches, Pending, Reconciled, current/resulting stock preview, and inline movement audit details. Phase 10.22B.1 topmost Escape protection remains active for both confirmations.
# Phase 10.23A Handoff — 2026-10-26

Accounting, normalized Customer credit, partial payment collection, and automatic O.R numbering are implemented. The development database was rebuilt from clean owning migrations and seeded with `admin@example.com`, `operator@example.com`, and `accounting@example.com` (password: `password`). New sales use dash-free `ORDYYYYMMDD######` internally and `OR#YYYYMMDD######` on receipts. Credit payment records are immutable; correction by reversal/void remains deferred. Backend regression status: 191 tests / 1,594 assertions.

# Phase 10.24 Handoff — 2026-11-16

Phase 10.24 is complete and stakeholder-accepted after manual logic testing on 2026-11-23. Active Tax Configuration is removed and new checkout is fixed Non-VAT. Discounted Orders capture one Senior name/ID. Admin/Cashier can perform reasoned full or eligible partial Item voids with atomic stock restoration and `VOID` movements; Credit-paid, remitted, MISC, and partial Senior-discounted Orders are protected. Optional Product POS shortcuts power `shortcut*quantity`, bare-shortcut quantity-one entry, and Alt+Z. Phase 10.25 supersedes the original standalone MISC collection implementation.

MISC Orders capture a required external Reference Number. It is stored separately from the generated O.R Number, is searchable, appears in Order details and receipt output, and is intentionally not unique.

POS Item entry is keyboard-first: pressing Enter executes `shortcut*quantity`, a bare shortcut with quantity one, an exact Item Code, or the sole matching search result and adds it to Current Order. For example, `1*3` adds quantity 3 of shortcut 1. The Available Items Add icon column was removed to reduce pointer use.

Senior Discount uses a two-step modal flow: the count/discount-preview screen appears first, then Next opens exactly one Senior Name and Senior ID form before applying. Customer and Senior counts are independent; for example, 3 Customers and 4 Seniors is valid, the entered Senior count drives the formula, and the discount is capped at Subtotal.

The Phase 10.24 forward migration was removed per development policy. Columns were placed in the original Items/Orders migrations and `order_item_voids` is created with Order Items. Phase 10.25 later removed the standalone MISC table and placed classification/audit fields on Orders. Physical printer and end-to-end Electron manual validation remain to be completed.
- Successful F7 item or transaction voids now refresh the POS Available Items list immediately, so restored Station stock appears without reloading the Electron application; the unfinished cart remains intact.
- The Senior Discount preview now presents Initial Price and Discount as large aligned rows, with Final Total separated and emphasized as the primary amount; discount behavior is unchanged.
