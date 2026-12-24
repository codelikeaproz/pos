# University HomeStay POS

Audited administrative changes use persisted values and commit with their required events. Session revocation takes priority over a failed audit insert. Actor and affected Station remain separate. See [[phases/10.29O.7D-administrative-authentication-audit-logging/CONTEXT|Phase 10.29O.7D]].

Admin and assigned-Station Managers can read Audit Logs through System. Apply the same historical resource scope to lists, filter options, details and Excel. Use the six-column table with one accessible View Details action, shared filters and no summary cards. See [[references/audit-logs|Audit Logs]] for exclusions and recorded values.

Preserve the database Item Code unique constraint. A duplicate detected at Product insertion uses the same field validation as a sequential duplicate. See [[phases/10.29O.7C.1-concurrent-item-code-error-handling/CONTEXT|Phase 10.29O.7C.1]].

Preserve global Product scope separately from actor and origin Stations. Record automated inventory effects on their originating operations. See [[phases/10.29O.7C-operations-audit-logging/CONTEXT|Phase 10.29O.7C]].

Audit rows capture the authenticated actor and authorized resource Station separately. Preserve their recorded snapshots. Financial replay and rejected operations do not create success entries. Use the originating business records for private references and report calculations. See [[phases/10.29O.7B-financial-transaction-audit-logging/CONTEXT|Phase 10.29O.7B]].

Sidebar groups use independent disclosure buttons, current-page links, visible focus, inert collapsed children, and reduced-motion support. The Application Error screen offers a manual reload. Verify transaction history before retrying an operation whose outcome is uncertain. See [[phases/10.29O.6H-application-stability-sidebar-refinement/CONTEXT|Phase 10.29O.6H]].

A new Refund requires a current signed preview for the operator, role, Station and server-calculated decision. It expires after ten minutes. Authorized exact recovery of a committed operation remains available after expiry. See [[phases/10.29O.6G.5-cash-refund-final-acceptance/CONTEXT|Phase 10.29O.6G.5]].

Collections remain gross Credit payments. Accounting displays confirmed Cash Refunds once on their Manila confirmation date. Sales uses Refund posting dates and subtracts economic Refunds once from sales already adjusted for Senior Discounts and Voids. See [[phases/10.29O.6G.4.1-financial-ui-simplification-lab-reset/CONTEXT|Phase 10.29O.6G.4.1]].

Normal Credit Monitoring shows only Credit Amount, Payments Received, and Outstanding. Actual historical Credit Refunds still govern balances. Cash remittance deducts only applicable confirmed handovers and holds the affected Order while a payout is pending. See [[phases/10.29O.6G.4-cash-only-refund-reporting-reconciliation/CONTEXT|Phase 10.29O.6G.4]].

On Dashboards, Cash Ready for Remittance uses the existing eligible Order total. Pending obligations show separately from the cash excluded from remittance. Count each held Order once at its remaining remittable value. Pending payouts for completed remittances stay visible to Accounting as separate obligations. See [[phases/10.29O.6G.4.1-financial-ui-simplification-lab-reset/CONTEXT|Phase 10.29O.6G.4.1]].

New Refunds must be against the original eligible Cash or Cash MISC Order before Sale Remittance. The server assigns the unremitted Cash funding classification. Preserve historical payouts, exact authorized replays, and completed remittances. See [[phases/10.29O.6G.4.2-unremitted-cash-refunds-cashier-report/CONTEXT|Phase 10.29O.6G.4.2]].

Closing the handover dialog leaves the cash payout pending. Authorized users can reopen it through Refund History and View Details.

Show a Refund badge only after a partial or full Refund has been recorded. Posting still follows backend eligibility. Refund Qty cannot exceed the remaining refundable quantity. Restock Qty cannot exceed the selected Refund Qty.

New eligible Cash Refunds are recorded before handover. Pending obligations can be resumed from Refund History and print as a Refund Record. A Cash Refund Receipt requires confirmed handover. See [[phases/10.29O.6G.3-simplified-cash-refund-ui-receipt/CONTEXT|Phase 10.29O.6G.3]].

New eligible Cash Refunds post the full net amount to a pending payout with zero debt reduction. Previously committed Credit Refunds remain authoritative for history and balances. See [[phases/10.29O.6G.2-cash-only-refund-backend/CONTEXT|Phase 10.29O.6G.2]].

## Revised Refund business rules

New Refunds are limited to eligible Cash and Cash MISC. Existing Void rules continue. New Credit and Credit MISC Refunds, receivable reductions, and Refund-driven restoration of available Credit are excluded. Historical Credit adjustments continue to affect the original balances. O.6G.2 enforces the Credit posting restriction. See [[phases/10.29O.6G.1-cash-only-refund-architecture/CONTEXT|Phase 10.29O.6G.1]].

## Retained Refund safeguards

New Refunds require a current signed preview. A completed same-key replay remains subject to current authorization; after a renderer or session restart, reconcile uncertain results in authorized Refund History. See [[references/refund-security-verification]].

Recognize economic Refunds by recorded Manila posting date and cash payouts by recorded Manila confirmation date. Current receivable and remittance reports use their established current-state calculations. See [[phases/10.29O.6E-refund-financial-reporting-reconciliation/CONTEXT]].

The Refund UI uses backend availability and preview values. Retry ambiguous submissions with the same session-bound identity. Reconcile uncertain physical handover before handling cash again. Print pending obligations as Refund Records and settled or debt-only entries as Refund Receipts.

Admin has global Refund scope. Active Managers and Accounting users use the original Order's Station for review. Cashiers can read history for their own Orders at their assigned Station. Admin and assigned-Station Managers are the actors used for isolated Refund mutation verification. Expanded eligibility, payouts, and restock default to disabled and require the testing environment. Restock defaults to zero. Positive stock restoration needs an explicit quantity for an active approved Product in the original Unit at the original Station. Recorded historical receivable reductions continue to affect available Credit. Ordinary Void cannot overlap a posted Refund. See [[references/refunds]].

Product Add and Edit save readable Unit labels in uppercase. The shared Unit field suggests default and previously saved labels and accepts a new unit. Production compares reported and current Unit labels without regard to case, while keeping the recorded label in the historical snapshot.

## Phase 10.29O.6 — Stakeholder Feedback & Print Standardization

Part C of [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]] requires uppercase Item Codes and Item Names. The shared form uppercases both fields immediately and Laravel normalizes them before validation and on save. The `items:normalize` command updates existing Item master codes and names in place and stops if codes would collide. Historical snapshots and Product identity are preserved.

Daily Reading presents pre-discount amounts after applicable voids, Subtotal, the count and amount of stored Senior Discounts, and the unchanged net TOTAL. Daily Reading, Cashier Report, Credit Monitoring and POS receipts share a Manila timestamp and actual page numbering in Courier New. See [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]].


## Current Manager policy

[[phases/10.29O.4G-full-manager-operational-authority/CONTEXT|Phase 10.29O.4G]] supersedes the earlier O.4A–O.4F restrictions on Product creation, editing and approval, Production takeover and confirmation, global Customer Credit Limit editing, and local Production notifications. The earlier phase records describe their original behavior.


- Manager Station authority comes from the authenticated account. Manager-sensitive writes recheck current active role and Station inside the write transaction. Changing a User’s Station revokes their sessions. Customer profile operations remain shared master-data operations under existing policy.

- Manager, Accounting, and Admin can settle eligible regular Credit and Credit MISC Orders. Manager and Accounting use the Order’s recorded Station. Credit Payments preserve the original sale and inventory movements, and use the authenticated processor. Manager Customer Management shows Station outstanding, keeps the ₱500.00 global limit on creation, and rejects limit edits. POS still uses global available credit.

Costing may read Cashier Report for its assigned Station only. Cashier selection cannot expand Station scope. Historical reports preserve recorded Order Station and Product price snapshots, including activity of transferred and inactive Cashiers.

Phase 10.29K requires Accounting financial reads and writes to use the assigned Station. Missing Station returns 409 and foreign financial IDs are denied. Customer master changes and credit limits remain global. Accounting Customer responses provide Station outstanding balances and mask global available credit.

Daily Reading printing uses the displayed successful snapshot for the current Station and date. The action is operator-initiated and never writes financial or inventory data or opens the cash drawer.

Daily Reading is available to Admin, Manager and Costing. Admin selects one Station. Manager and Costing use the authenticated Station. A missing assigned Station returns HTTP 409. MISC is classified first. Use original Manila sale date and current net sale amounts. Exclude fully voided orders and repayments.

Phase 10.29H scopes notification reads to the recipient. Submission notifies active same-Station Costing users. Confirmation notifies the original recorder and distinguishes variance. Notification read state has no effect on Production or stock.

Phase 10.29G adds only positive confirmed quantities to Station stock using exact hundredths. Positive posted stock is sellable only with an approved, active Product and one valid positive active Price at the same Station.

Production confirmation requires active, approved Products with matching submitted and current units. Every line also requires exactly one active selling Price above zero at the Production Station. A missing, nonpositive, or conflicting Price blocks the entire confirmation. POS shortcuts are optional for ordinary Product search and sale.

Production users can create Products that are immediately eligible for drafts. Costing confirms the quantities after submission. The active Product requirement and the approval gate for legacy Pending Products still apply before stock is posted.

## Development Rules

### Phase 10.29D — Production domain

- Production is the only active business terminology. Active routes, payloads, types, navigation, statuses, and quantity labels use Production/report/confirm language.
- Lifecycle is `DRAFT → PENDING_CONFIRMATION → CONFIRMED | CONFIRMED_WITH_VARIANCE`; there is no backward transition, cancellation, or generic final-state edit.
- Production derives its Station from the authenticated Production User and owns only its records. Admin is global. Same-Station Costing confirms. Managers can manage their own Station drafts and confirm eligible same-Station submissions by other recorders. Cashier and Accounting are denied. Production and Manager cannot confirm their own submissions.
- Variance is confirmed minus reported using exact hundredths. SHORT/OVER require meaningful line notes; zero confirmed is valid SHORT.
- Draft/submission never affect stock. Confirmation atomically posts only positive confirmed quantity and one `PRODUCTION` movement exactly once. Historical `DELIVERY` rows remain valid history.
- Legacy physical Delivery tables/columns remain behind `Production`/`ProductionItem` for ID, foreign-key, snapshot, and history compatibility. Do not create a parallel workflow.
- Product approval and Station Price remain separate from Production confirmation.

### Phase 10.29C — Product approval

- Product identity remains global. New Production Products are immediately eligible for drafts, with server-derived creator and request Station. Production can correct its own active Products at its assigned Station while they are automatically approved or legacy Pending. Approval, activation, shortcut assignment, and pricing remain restricted. Costing's product table shows the shortcut for the signed-in Station as its first column.
- Costing may create approved Products, edit global Product definitions and approve pending requests scoped to its Station. Managers may create approved Products, edit and activate or deactivate shared Products, and approve eligible pending requests at their Station, including their own. Admin has global approval authority. Cashier and Accounting have no Product Management access.
- Approval and active state are distinct. A Pending Product is never priceable or sellable. POS requires Approved + Active + own-Station stock + exactly one active own-Station Price; checkout validates again under lock. Approval alone creates no stock, Price, movement, or Production confirmation.
- Existing Products default to Approved without fabricating approver identity or time. Product deletion is unavailable; deactivation preserves history. Request Station is approval context, not Product ownership.

### Phase 10.29B — Station-specific selling price

- Product identity is global; inventory and approved selling price are Station-specific.
- A Station/Product pair may retain many historical Prices but must have exactly one active Price to be sellable.
- Admin may manage any explicit Station. Costing and Manager may list, create, and activate Prices only for their authenticated Station. Cashier, Accounting, and Production have no Price Management access.
- POS and checkout use only the active Price matching the authenticated POS Station and Product. Never use another Station's Price, zero, or a legacy global fallback.
- Checkout remains server-authoritative and Station-aware for stale-price detection. Successful Order Items snapshot the used amount; historical Orders and reports are never repriced.
- Product Management does not ask for or display a global selling price. Cost calculations remain outside the POS.

### Phase 10.29A — Canonical role and Station authority

- `users.role` is the sole authorization authority. Active values are `admin`, `manager`, `cashier`, `accounting`, `production`, and `costing`.
- Admin is the only global role. Manager, Cashier, Accounting, Production, and Costing must have a valid `users.station_id`; missing Station assignment must never fall back to global data.
- Server-side Station authority overrides or rejects client Station parameters for non-Admin roles.
- Delivery is retired as an active User role and is replaced operationally by Production. Preserve historical Delivery tables, records, foreign keys, inventory movements, and notification references until the separately approved domain refactor.
- Costing is a Station-scoped business role only. The POS does not calculate cost, margin, markup, acquisition cost, or food-cost percentage.
- Phase 10.29O.4B allows Manager User Management for Cashier, Accounting, Production, and Costing Users at the authenticated Manager’s Station.

> Phase 10.28G (2026-11-26): Notifications may be listed or marked read only by their `recipient_user_id`. Submission creates one row per active target-Station Manager and receipt creates one row for the original sender, both exactly once with their successful state transition. Manager history excludes sender-private Drafts; authorization scope is applied before Delivery search, filters, totals, and pagination.

> Phase 10.28F (2026-11-25): `variance = quantity_received - quantity_sent`. Negative is SHORT, zero is MATCH, and positive is OVER. SHORT/OVER require meaningful Item-level notes. Zero received is valid SHORT when sent is positive, posts no stock, and creates no movement. Inventory increases only by positive `quantity_received`; never post sent quantity plus an ADJUSTMENT.

> Delivery account scope clarification (2026-11-25): Delivery is global and must have `users.station_id = null`. User Management does not request a Station for Delivery; the destination is selected and frozen per Delivery Draft.

> Phase 10.28E (2026-11-25): Delivery uses only `DRAFT → PENDING_RECEIPT → RECEIVED | RECEIVED_WITH_VARIANCE`. Submission freezes Station, Item lines, and sent quantities after locked revalidation. Draft/edit/submit have no inventory effect. Receipt atomically posts actual received quantities, positive DELIVERY movements, receiver metadata, final status, and notification exactly once; final states cannot transition backward.

### Phase 10.27 inventory workflow rules

- Monthly End Inventory and Inventory Reconciliation are inactive and must not appear in navigation, routes, APIs, exports, or authorization maps.
- The clean development migration set no longer creates `monthly_end_reports` or `monthly_end_report_items`. Do not add a forward drop migration or active runtime dependency.
- Do not introduce a replacement physical count, manual adjustment, or reconciliation workflow without a new stakeholder-approved phase.
- `station_items.quantity` remains authoritative. SALE and SPOILAGE reduce it; VOID and confirmed DELIVERY increase it through their existing traceable movements.
- The Phase 10.22B, 10.22C, and Monthly End export rules below are historical only and are superseded while the workflow is deferred.

### Phase 10.26A authorization cleanup rules

- `users.role` is the sole active authorization authority. Never consult legacy Privilege rows for route, navigation, profile, or workflow access.
- Do not expose Privilege or Privilege Assignment navigation, pages, APIs, resources, models, relations, payload fields, selectors, or seed data.
- Keep the legacy `privileges` and `user_privilege` migrations inert for historical compatibility. A future configurable RBAC design requires a separately approved phase.
- Historical Privilege rules below are retained as implementation history only and are not current requirements.

### Phase 10.26 operational authorization rules

- `users.role` is the sole active authorization authority; Privileges are not permissions.
- A Manager is the assigned-Station administrator. Staff writes enforce the four subordinate roles and recheck account role and Station under lock. Managers may update the shared Customer Credit Limit. POS continues to evaluate global credit and financial history remains Station-scoped.
- Manager User Management lists, filters, creates, edits and changes the status of the four subordinate roles at the authenticated Manager’s Station. Administrative and foreign accounts return 404 for direct actions. Protected role assignments return 422 and the server derives the Station. Changes to persisted role or password revoke existing tokens.
- Delivery users own sender Drafts/history. Submission never posts inventory.
- Delivery does not require `users.station_id`. Its selected Delivery target is `item_deliveries.station_id`; sender-side list/search/detail/edit/submit remain constrained to `delivered_by_id`.
- Delivery may read the narrow Station and active Item options required to prepare a Draft, but may not manage Items, Prices, Stations, Station Inventory, or any financial/User module.
- Delivery cannot confirm receipt. Only Admin or the target-Station Manager may receive and post the actual quantity.
- Only the target-Station Manager or Admin confirms receipt. Inventory increases by actual received quantity exactly once. SHORT/OVER requires a line note.

### Developer context architecture

- Use **Obsidian + Graphify + ICM** as complementary development tools. Obsidian visualizes the POS Memory vault, ICM routes selective context, and Graphify discovers source-code relationships.
- POS Memory remains authoritative for business and domain rules. Graphify output is structural evidence and cannot override confirmed requirements, accepted Rules, current source, or tests.
- Start repository work from root `CONTEXT.md`, then load the smallest relevant domain reference and phase context. Do not load every historical document by default.
- Keep Obsidian vault filenames descriptive and unique. Avoid generic repeated names such as `CONTEXT.md` inside `POS Memory/` because they create indistinguishable graph nodes.
- Use Obsidian `[[wikilinks]]` between vault documents and repository-relative code paths for source locations. Never add machine-specific absolute paths.
- Never activate work listed in `references/deferred.md` unless the current stakeholder request explicitly brings it into scope.
- Refresh Graphify after major modules, schema changes, or large refactors. Do not treat generated graphs as runtime dependencies or business documentation.
- After a major phase, update the canonical documents that changed, `HandOff.md`, the descriptive phase context, and the deferred register.

### Phase 10.23UI — Profile and navigation rules

- `users.role` remains the only system authorization boundary. Sidebar groups must not grant access or replace backend route guards.
- `users.sex` is required as `male` or `female` and selects the matching repository-owned profile avatar. It has no authorization effect.
- The navbar profile trigger shows avatar, name, and System Role. Email, Station, My Profile, and Logout belong in its dropdown. My Profile uses a separated identity row, readable left-aligned details, and an Edit icon; do not add a separate User Settings menu item.
- Every authenticated User may update only their own name, email, sex, and optional confirmed password through My Profile. System Role and Station remain read-only there and retain their existing Admin-controlled authorization paths.
- The shared non-POS header shows the local HomeStay logo, fixed `University HomeStay POS` name, and right-edge profile menu. Do not restore dynamic page titles or a separate Logout control.
- Every non-POS page uses the compact shared Central Mindanao University footer. Preserve the POS route's dedicated operational footer without adding a second footer.
- Keep configurable RBAC deferred to stakeholder review.
- Keep Cashier login, POS exit, and Cashier Home behavior unchanged.

### Historical Phase 10.22D — Excel export rules (Monthly End portion inactive)

- Excel exports are Admin-only, authenticated, synchronous, and read-only. Business Privileges never grant access around `users.role`.
- Sales export must use the same Manila period, Station, Payment Method, and search rules as the Sales Report screen and include every matching Order regardless of UI pagination.
- Persisted Order totals and discounts are financial authority. Never reconstruct historical sales from current Prices, current inventory, or Excel formulas.
- Monthly End export is limited to Finalized reports and must use frozen Item/count snapshots plus persisted reconciliation audit fields. Never substitute current Item metadata or live stock.
- Workbook generation must not write Orders, inventory, movements, reports, reconciliation, tax, remittance, or credit state.
- Keep PDF, CSV, formal report printing, charts, and comparative analytics deferred.

### Historical Phase 10.22B — Monthly End Inventory rules (inactive)

- Monthly End Inventory is Admin-only. Business Privileges never grant access around the Admin system role.
- Allow one report per Station, month, and year. Creation must snapshot every assigned Station Item, including zero-stock, inactive, and unpriced Items.
- Freeze Item code, name, unit, and two-decimal System Count at creation. Never reconstruct a historical report from current Item or Station Inventory values.
- Keep Physical Count nullable while Draft; null means Uncounted and `0.00` is a valid completed count. Derive Variance as Physical Count minus System Count and classify it as Short, Match, Over, or Uncounted.
- Finalize only when every Item has a Physical Count. Record the finalizing Admin and time, and reject every later count change or repeated finalization.
- Creating, saving, viewing, and finalizing a report must never update Station stock or create Inventory Movements. Stock adjustment belongs to Phase 10.22C reconciliation.
- Finalized-report Excel export is implemented by Phase 10.22D. Keep formal printing and monthly analytics deferred.

### Phase 10.22A — Sales Report rules

- Sales Report is read-only for Admin, Manager, and Accounting. Manager and Accounting use the authenticated Station; Admin may select a Station or All Stations.
- The five Sales Report cards show Total Sales with the recorded Order count, regular Cash Product Sales, regular Credit Product Sales, MISC, and separate Senior Discount and Void values within Sales Adjustments. Fully voided Orders remain in the historical count and contribute zero to monetary sales categories. Summary, rows, and Excel use the same effective filters.
- Use persisted `orders` and `order_items` as the financial and detail sources. Sum `orders.total_amount`, count Orders, and sum persisted `discount_amount`; never reconstruct history from current Prices or inventory.
- Apply Period, inclusive Custom Range, Station, Payment Method, and Search to both summary and rows. Use Manila calendar boundaries; This Week begins Monday and This Month ends on the current date.
- Paginate rows server-side at 10/20/50/100, newest first. Summary values always cover the full filtered dataset.
- Credit / Utang totals are recorded Credit sales, not outstanding balances or settlements.
- Reporting must not mutate Orders, inventory, movements, remittance, or Tax Settings. Preserve historical tax snapshots and the pending Senior Discount accounting rule.
- Keep PDF/CSV export, charts, formal report printing, generic inventory adjustment, and reconciliation reversal deferred. Accounting O.R Numbers and Credit settlement are active under Phase 10.23A.

### Shared low-stock presentation

- Low Stock is Item-specific: a positive Station balance at or below `items.reorder_point`. A zero or negative balance is Out of Stock.
- Dashboard counts, Station Inventory, POS Available Items, and the POS Station Inventory dialog must consume the same backend status. Use a yellow row for Low Stock and a red row for Out of Stock; neither presentation changes checkout stock validation.
- `items.reorder_point` remains an internal backend value with database default `10.00`. Product Management must not request, return, edit, or display it. A future dedicated Stock Threshold configuration UI may manage it when explicitly scoped.

### Phase 10.21 — Non-VAT and tax snapshot rules

- Treat University HomeStay as permanently `NON_VAT`. No active Tax Configuration route or UI may change this business status.
- Retain the legacy `tax_settings` row and nullable Order tax snapshot columns only for historical compatibility; they are not active checkout configuration.
- New checkout writes `tax_status_snapshot = NON_VAT`, `vat_rate_snapshot = null`, and `vat_exempt_sales = total_amount`. Never add VAT to any price, discount, payment, remittance, report, or receipt value.
- Leave legacy Order tax fields null. Do not backfill or fabricate unknown historical tax context.
- Senior-discounted Orders use the same final Amount Due as `vat_exempt_sales`; preserve the accepted discount formula.
- Receipts, reprints, O.R details, and F6/F7 details must use persisted Order tax snapshots. Do not recalculate historical tax values from current settings.
- Do not add product tax fields or controls. VAT charging, registration, product tax classes, VAT reports, and BIR VAT workflows are outside the approved product behavior.

### Phase 10.20A — Dashboard and landing rules

- Admin lands on Dashboard and may open POS manually. Cashier with Cashier privilege and an assigned Station lands on POS; without both, show the minimal Cashier Home fallback. Cashier never sees the Admin Dashboard or sidebar.
- Admin POS exit returns to Dashboard. Cashier POS exit returns to Cashier Home. A nonempty cart must show an Exit POS confirmation with Stay in POS and Exit POS actions before it is discarded.
- Keep profile details in the shared navbar dropdown; the sidebar is reserved for navigation. The Dashboard has no Quick Access or Current User cards.
- Admin and Manager share the Dashboard. Admin may view All Stations or select a Station. Manager uses the authenticated Station. Apply this scope consistently to sales, remittance, inventory and the role-specific operational metric.
- Dashboard Sales Overview uses Manila-day net Order amounts and the Daily Reading classification. MISC takes precedence over Cash or Credit. Fully voided Orders are excluded from active totals and counts, while the persisted discount and partial voids determine the remaining amount.
- Operational Attention shows all-date eligible Unremitted Cash, separate Low Stock and Out of Stock counts in one card, and Pending Production for Admin or enabled Station Cashier accounts for Manager.
- Today’s Sales uses Admin pagination (10/20/50/100), read-only historical detail snapshots, and compact table styling. Cashier Home is not a KPI dashboard.
- Keep the navigation-only sidebar at the compact 232px desktop width. Today’s Sales owns a dedicated 1100px table treatment and scrolls inside its panel; do not increase the shared Table minimum width.
- Payment and pagination refresh only the historical regular-sale table presentation. Clear previous results when the Station changes, and display an error when a request fails. Use the distinction between historical rows including voids and the active KPI count.
- Cashier Home remains centered in the workspace, compact, and limited to Open POS and Logout. Its card content is consistently left-aligned, uses text-only branding and actions, and presents only Full Name, Privilege, and Assigned Station under a subtle Cashier Information label.
- Dashboard KPI cards remain text-only: label, value, and supporting context. Do not add decorative icons or badges to these cards.
- Dashboard filters are limited to the page-level Station selector and Today’s Sales Payment Method selector. Searching belongs in O.R Transactions.
- Keep account identity and accessible Logout in the shared navbar profile menu using the existing authentication behavior.
- Center the local HomeStay logo and consistent University HomeStay POS name at the top of the Login card. Keep the card compact, plain, centered, and limited to email, password, and Login. The password visibility control uses state-based icons: open Eye when the password is visible and EyeOff when it is masked, while its accessible label describes the available Show/Hide action. Preserve its tooltip, keyboard focus state, and submission behavior.

### Current module boundary — Consignee removal

- Do not add Consignee or Consignment Account routes, pages, endpoints, models, relationships, or schema without newly confirmed business requirements.
- Keep User Management. `users` remains the source of authentication, roles, optional Station assignment, operational actor identity, privileges, and remittance accountability.
- User accounts are never deleted through User Management. Admins deactivate/reactivate accounts; deactivation revokes tokens, blocks login, and preserves every historical foreign-key relationship. A signed-in Admin cannot deactivate themselves, and the final active Admin cannot be deactivated or demoted.
- Keep Customers distinct from Users. Customers identify Credit / Utang purchasers and must not be repurposed as Consignees.
- If consignment is required later, document the actual workflow first and implement it as a newly scoped feature; do not restore the removed screens or duplicate credentials speculatively.
- Older Consignee and Consignment rules below are historical phase records and are superseded by this current boundary.

### Cash drawer integration POC

- Keep drawer access behind the narrow Renderer → preload → Electron Main boundary. Renderer calls express only the intent to open; they never supply device identifiers, ports, commands, or bytes.
- Request automatic opening once after an authoritative successful Cash checkout response. Never request it for Credit / Utang, failed checkout, history, reprints, remittance, delivery, or spoilage.
- Drawer failure never changes or invalidates a committed Order, inventory movement, payment, discount, or receipt action. Missing configuration must not block POS operation.
- The AQ405A is a passive 12V RJ11 drawer and requires a compatible active USB trigger/controller. Never connect it directly to the PC, infer its pinout, or route drawer commands through the LX-310.
- Identify the USB controller and use only its documented Windows interface and open command before adding device-specific code or dependencies.
- Manual opening is Admin-only when implemented; keep it deferred until hardware and business requirements are confirmed.

### Windows Printer Compatibility POC

- Use any printer exposed by Windows through its installed driver. EPSON LX-310 is the first intended physical test device, not a required model. Never stretch or replace the 58 mm screen preview for physical printing.
- React has no Node or printer access. Use only narrow preload methods; keep `contextIsolation: true`, `nodeIntegration: false`, and renderer sandboxing enabled.
- Print only completed historical snapshots after checkout commits. Failure or cancellation never changes checkout, payment, discount, inventory, movements, remittance, Credit Monitoring, or O.R Transactions.
- Use explicit OS printer confirmation. Do not hard-code silent printing, add print-state columns, or install native/raw dependencies without physical evidence.
- Keep the physical profile centralized: 67 mm print canvas, 32 columns, regular 10 pt Courier New, 1.25 line height, a 2 mm top margin, zero side/bottom margins, and no padding. Use `PHP` until hardware proves the peso glyph; record the selected driver, printer capabilities, paper, feed, alignment, wrapping, and long-receipt results.
- Use the printer driver's selected default paper form; Electron custom page heights proved ineffective with the LX-310 driver.
- Cash Drawer integration remains deferred. Accounting O.R Number generation is active under Phase 10.23A.

### API-only backend

Keep Laravel API-only. Do not restore a Blade welcome page, backend Vite/Tailwind pipeline, database queue tables, queue worker, Sail, or Pail without a confirmed requirement. The Electron React project owns frontend assets. Queue execution remains synchronous until a real background job requires durable processing.

### POS viewport behavior

At desktop widths, keep the POS masthead and action footer visible within the application viewport. Long Available Items and Current Order lists must scroll inside their own panels. At responsive widths where the POS columns stack, retain normal page scrolling.

### Quantity precision contract (completed 2026-10-26)

- Active quantity storage, Laravel casts and validators, frontend fixed-point arithmetic, reports, and tests use two decimal places.
- Reject a third fractional digit at every API and UI write boundary; do not rely on database rounding.
- The Item reorder point uses the same two-decimal contract and is defined in the original Items creation migration. Preserve transactional inventory arithmetic and historical snapshots.
- Historical phase notes describing `DECIMAL(12,3)` are superseded by this contract.

### Semantic table statuses (Phase 10.19.4)

- Status meaning must remain visible in text; color is supporting information only.
- Use the shared Badge tones for Product and Price Active/Inactive and Sale Remittance Remitted/Not Remitted states. Inactive Price history records use a subtle red full-row background. Admin and POS inventory tables use soft yellow for Low Stock and subtle red for Out of Stock while retaining explicit text. Sale Remittance uses a subtle green row for Remitted records and keeps the normal row background for Not Remitted records.
- Stock status uses the Product threshold: a balance at or below zero is Out of Stock, a positive balance at or below the Item reorder point is Low Stock, and a balance above it is normal.
- Low Stock remains sellable. Only Out of Stock disables the POS Add action. These labels do not change inventory calculations or checkout validation.
- Derive Credit status only from persisted immutable payments: UNPAID at zero paid, PARTIALLY_PAID below the Order total, and PAID when fully settled. Do not add semantic status colors to Delivery or Spoilage without a confirmed business rule.
- In POS F7 Station Transactions, a remitted record uses a subtle green full-row background and a green Date Remitted badge. The existing Not Remitted value uses an amber badge on the normal row background.
- Sale Remittance status sorting must run before pagination: ascending places Not Remitted first, descending places Remitted first, and no status sort preserves newest-first ordering.
- Administration list page sizes are 10, 20, 50, or 100, with 10 as the UI default. A size change returns to page 1 while preserving filters and sorting. Clear page-scoped selections when their source page changes.
- POS list surfaces use 15 rows per page without a page-size selector. Backend list endpoints validate supported sizes and reject arbitrary or excessive values.

### Phase 10.19.3 receipt preview rules

Keep the receipt as HTML and source it only from the completed Order and Order Item snapshots returned after checkout commits. Its printable content width is 52 mm for a 58 mm-class roll; height must grow with content. Never truncate long Item names, compress the width, shrink text based on Item count, or impose a fixed receipt height.

Use compact, primarily regular-weight monochrome typography. Place each Item name on its own wrapping line and quantity × historical Unit Price beside the historical line subtotal on the following line. Show persisted Cash Received and Change only for Cash. Show Senior Discount and Customer/Senior counts only when a persisted discount exists. Credit / Utang shows its Customer in receipt metadata and never invents Cash values or an O.R Number.

Print Receipt may call the standard browser print dialog with receipt-only print CSS. Keep printing user-initiated and retain `contextIsolation`, disabled `nodeIntegration`, and renderer sandboxing. Physical printer selection, silent printing, printer commands, Cash Drawer control, and driver-specific continuous-paper guarantees remain deferred to Electron IPC and the hardware phase.

### Phase 10.19.1 Senior Citizen discount rules

Use the exact Order-level formula `Senior Discount = (Order Subtotal / Number of Customers) × 20% × Number of Senior Citizens`. Require positive whole-number counts and reject a Senior count greater than the total Customer count. Cap the final discount at the Order Subtotal so Amount Due cannot become negative. Calculate authoritatively during Laravel checkout using integer cents, with one half-up rounding to the nearest cent on the final discount.

Accept only Customer and Senior counts from the client. Never trust submitted subtotal, discount, or final-total values. Preserve authoritative subtotal, discount, final total, and counts on the Order. Keep Order Item snapshots, Station stock deductions, and SALE movement quantities unchanged by monetary discounting.

Keep shortcuts fixed: Ctrl+D = Apply Senior Citizen Discount, F6 = O.R Transactions, F7 = Current Station Transactions, F9 = Quantity, F10 = New Order, and F12 = Station Inventory.

### O.R Transaction rules (Phase 10.19, superseded by Phase 10.23A numbering)

Treat O.R Transactions as read-only completed Order history. Display `orders.order_number` as the internal Order Number and persisted `orders.or_number` as the customer-facing O.R Number. Every successful Cash or Credit checkout allocates the O.R Number atomically through `official_receipt_sequences`; history must not create, edit, or delete it. Collection-payment-specific receipts remain deferred.

The standalone O.R Transactions page is Admin-only. POS F6 is available to authenticated POS users. For a Cashier, both F6 O.R Transactions and F7 Current Station Transactions must scope list, detail, and void operations to that Cashier's own Orders at the assigned Station. An Admin operating POS may review all Cashiers at the current Station. Include both Cash and Credit / Utang Orders. Use Manila calendar boundaries for From/To filters and paginate 10 records per page.

Keep O.R Transaction details read-only. Render full and partial Void controls only from F7 Current Station Transaction details.

Keep shortcut meanings fixed: F6 = O.R Transactions, F7 = Current Station Transactions, and F12 = Station Inventory. Opening or closing F6 must preserve the cart, Customer, payment method, Cash Received, quantities, and all unfinished Order state. Receipt printing follows the current Printing rules and hardware validation status.

### Phase 10.18.1 product and inventory boundary rules

Keep Product Management limited to product definition. An Item has no global quantity, and Item create/update requests must reject a submitted `quantity`. Product writes must not create or mutate `station_items` or `inventory_movements`.

Use `station_items.quantity` as the only current stock balance and scope every balance by both Station and Item. Item Delivery is the supported stock-entry workflow; POS checkout and Spoilage are supported deduction workflows. Keep their balance update and matching DELIVERY, SALE, or SPOILAGE movement in the same database transaction. Station Inventory and F12 remain read-only views of this authority.

Retain the ADJUSTMENT movement type and existing backend compatibility, but do not expose a Product Management adjustment path. Use active `prices.amount` for current selling prices and immutable detail snapshots for transaction history.

### Phase 10.18 Sale Remittance rules

Only completed Cash Orders may be remitted. Credit Orders are never eligible. The backend is authoritative: lock submitted Orders in ascending ID order, calculate the Remit Total from stored decimal Order totals, and update `remitted_at` and `remitted_by_id` atomically. Reject missing, Credit, already-remitted, or duplicate selections without partial writes. Remittance is read-only after completion and creates no inventory movement or financial mutation. Select All means eligible rows on the current page only.

### Historical Phase 10.17 Privilege rules (retired by Phase 10.26A)

Keep `users.role` as the sole application authorization source. Privileges are business classifications only: they may be assigned many-to-many, but must never grant Admin middleware access, generate role-based navigation, or change a User's role. Synchronize assignments in a database transaction and validate every submitted ID, including duplicate IDs.

Privilege descriptions are trimmed, limited to 100 characters, and unique without regard to case. Preserve assigned Privileges by omitting destructive deletion. Privilege Assignment selects existing Users only and requires an explicit Save; never silently discard unsaved checkbox changes. Keep Sale Remittance, dynamic permission matrices, and per-route Privilege authorization outside Phase 10.17.

### Phase 10.16.1 compact table and inventory-summary rules

Use the shared compact table density across implemented modules: approximately 12px medium headers, 13px regular body text, small supporting text, and narrow cell padding. Do not bold table body names, codes, quantities, prices, references, dates, people, statuses, or totals. Use compact Lucide icon actions for conventional Add, Edit, View, Activate, Deactivate, Delete, and Remove operations. Every icon action requires an item-specific accessible label, title, keyboard focus state, and appropriate disabled state. Keep text on primary Save, Submit, Pay, Confirm, and destructive confirmation actions.

Shared dialogs must set focus only when opening, focus their first enabled body control by default, support an explicit initial-focus ref, preserve focus through controlled rerenders and AJAX refreshes, and restore the prior control when closed. Never make a Modal focus effect depend directly on an inline close callback.

Keep quantity storage and ledger arithmetic at three-decimal precision. Ordinary manual quantity entry uses at most two decimal places, while APIs retain three-decimal compatibility for existing data and integrations. Format quantity display without unnecessary trailing zeroes and preserve meaningful historical third-decimal digits.

Station Inventory summary definitions are fixed: `recorded_delivered_quantity` is the sum of positive DELIVERY movements; `recorded_sold_quantity` is the sum of absolute SALE movement quantities; `recorded_spoilage_quantity` is the sum of absolute SPOILAGE movement quantities; `current_quantity` and Remaining Qty are the stored `station_items.quantity`. Never derive current stock as Delivered minus Sold minus Spoilage. ADJUSTMENT and future movement types may affect current balance without belonging to these informational totals. Historical summary values include only movements actually recorded by this system; do not replay Orders or fabricate pre-ledger history.

Station Inventory is a read-only stock monitoring module. Item Delivery is the supported workflow for introducing Item stock into a Station. Do not expose Assign Item, quantity editing, removal, delivery controls, or an Actions column on Station Inventory. Keep its Station selector, Search, pagination, and recorded movement summaries. Retain backend adjustment and assignment capabilities unless a later phase explicitly removes them; do not present a manual balance correction as a Delivery.

Station Inventory Qty is the reconciled display value `station_items.quantity + absolute recorded SALE + absolute recorded SPOILAGE`, calculated with database decimal arithmetic. It represents the available/base quantity needed to reconcile the monitoring columns; it is not `items.quantity` and not cumulative DELIVERY alone. Thus `Qty - Sold - Spoilage = Remaining Qty`. DELIVERY and signed ADJUSTMENT affect authoritative Remaining and therefore flow into Qty, while Sold and Spoilage remain their separate recorded consumption summaries. View Spoilage must reuse existing Spoilage Management and scope its history to the selected Station.

Spoilage Incident Date may be today or a past Manila calendar date to support late reporting; never accept a future date. Use the selected Manila date for SPL numbering and persisted incident chronology. The authenticated User remains the reporter, and creating the record still uses current stock validation, locks, snapshots, negative movements, and one transaction.

Item Delivery creates a missing StationItem or increases an existing balance and writes a positive DELIVERY movement in the same atomic transaction as its header and immutable Item snapshots. Completed Deliveries cannot be edited or deleted. F12 is read-only and shows the authenticated Station's Item, Code, Unit, recorded Sold, recorded Spoilage, and authoritative Remaining balance while preserving the POS cart.

### Current POS interaction rules (2026-10-01)

On the POS screen, keep the sidebar hidden. F3 selects Cash and focuses Pay when available. Pay opens Cash Received when tender is missing or insufficient. F4 requires a Customer for Credit / Utang and focuses Pay once the Customer is selected. Cancelling a dialog preserves the prior payment details. Selecting Cash clears the Credit Customer. Selecting Credit clears the confirmed cash amount. Cash tender must cover the current cart total, and checkout requires activation of Pay after confirmation. See [[references/pos-keyboard]].

Keep the footer actions F7 current-Station Transactions, F9 Qty, F10 New Order, F12 Station Inventory, and Esc Exit POS. Both keys and visible controls must work; shortcuts must not act through an open dialog. Confirm before discarding an unpaid cart through New Order or Exit POS.

F7 and F12 are read-only in-place dialogs and must preserve the cart. F7 is limited to the current Station even for an Admin cashier; F12 derives its Station on the server from the authenticated User and includes assigned inactive or unpriced stock. Keep the sellable POS Item list separate. Do not expose Discount, O.R Transactions, or F8 Credit Transactions as working shortcuts before those workflows exist.

POS item search uses debounced AJAX in the left Available Items panel and accepts Item name or code. Its paginated table shows Name, Item Code, Available stock with unit (for example, `8 bottle`), Unit Price, and an icon-only Add action. Item names use regular weight. Zero-stock Items remain visible with Add disabled and an explanatory tooltip. Enter quick-adds only an exact Item code; names are chosen from results because they may repeat. Current Order shows Item Code in its own column, regular-weight Item names, and pencil and trash actions with item-specific accessible labels and tooltips. Search failures must not hide the cart. The food image is removed; the live clock appears in the footer. POS dialog X controls close or cancel, while primary footer actions remain. Change Quantity focuses and selects a text input so Backspace works; up/down controls change by one whole unit and Enter validates and updates the line. Keep three-decimal precision, displaying POS noninteger quantities with at least two decimal places (for example, `1.50` and `2.50`) and integers without decimal zeros.

### Migration ownership

For this development project, put a table's columns, nullability, indexes, and foreign keys in its existing `create_<table>_table` migration when that table is still being shaped. Avoid an extra `add_*_to_<table>` or `make_*_nullable` migration for the same table solely to revise its initial definition. Keep creation order valid for foreign keys, and reconcile any already-applied development database schema and migration records so fresh and existing databases agree. Once a migration has been released to a database whose history must be preserved, use a new forward migration instead of changing that released migration.

### Phase 10.16 POS Credit / Utang rules

Keep one checkout transaction for Cash and Credit. Cash requires Cash Received and may have no Customer. Credit requires a valid Customer ID and stores null Cash Received and Change; never fabricate zero cash values. Both methods must retain Station stock locks, active Price resolution, stale-price rejection, authoritative totals, OrderItem snapshots, and SALE movements. Do not allow negative Station stock. Customer search is available to authenticated cashiers; Customer creation and Credit Monitoring stay Admin-only. Credit Monitoring totals recorded Credit sales, not outstanding balance. Do not add Customer Balance, collection, remittance, or settlement behavior to this POS; the Accounting Office owns settlement.

The successful checkout dialog is a receipt-style preview built from the returned Order and OrderItem snapshots. Show CMU HomeStay, Station, transaction number, Item lines as quantity × Unit Price with line price, Total Price, and “Thank you for your purchase!” Show the Customer on Credit / Utang receipts. Keep printer commands outside this UI until receipt printer hardware is implemented.

### Phase 10.15 Customer and Credit rules

Customer has only name and address; trim and require both, and allow duplicate names. Customer Balance must not be manually stored or inferred from credit sales while Accounting Office settlement data is absent. Cash Orders may have no Customer; credit Orders require one. Keep POS Order numbers as transaction identifiers and do not create an O.R number. Credit Monitoring is Admin-only and read-only, displays MOP as Utang, computes Age from Manila calendar dates, and totals all filtered credit Order amounts before pagination using fixed cents. Accounting Office owns settlement/payment. Do not add POS settlement, collection, remittance, or mark-paid actions. Preserve existing cash checkout and inventory locking.

### Phase 10.14.1 sidebar rules

Keep the confirmed Admin sidebar module names and order: Dashboard, POS, Product Management, Station Inventory, Credit Monitoring, O.R Transactions, Stations, Privilege Assignment, Customer Management, Privilege, Price, Sale Remittance, Item Delivery, User Management. Do not add Spoilage, Transaction History, Consignee, or Consignment Account to that confirmed list. Preserve their routes and functionality. Show unimplemented modules as disabled Coming Soon entries; never route them to fake pages. Keep Laravel authorization authoritative. Use authenticated User data for Username and User Privilege, and the existing brand palette. UI labels do not rename backend domains or role values.

### Phase 10.14 Spoilage rules

Spoilage is Admin-only, station-scoped, and inventory-only. Select existing StationItems with positive balance; inactive Items remain eligible when stock exists, and no active Price is required. Reject duplicate lines, invalid precision, and quantities exceeding the locked current Station balance. Deduct `station_items.quantity` and write a matching negative `SPOILAGE` movement in one transaction. Keep completed Spoilage read-only; do not add edit/delete routes or redundant stock totals.

### Phase 10.13 Item Delivery rules

Only Admin users may create or browse Item Deliveries. Derive `delivered_by_id` and delivery number on the server; receiver must be an End User assigned to the selected Station. Reject inactive Items, duplicate Item lines, and invalid or nonpositive quantities. Keep `item_delivery_items` as immutable history. A completed Delivery increases authoritative `station_items.quantity` and writes a matching positive `DELIVERY` movement in the same transaction. Delivery numbers and POS Order numbers are separate. No Delivery edit or delete route.

### Phase 10.12 current pricing rules

The single active `prices` row per Item is the current selling price. Price creation and historical activation must lock the Item row and update Price flags atomically. Reject creation of the same active amount. Do not expose a Price delete route or an arbitrary deactivate action. Item Management may set an initial Price on Item creation but must not change selling price through Item edits.

POS lists only active Items with exactly one active Price and uses that amount. Checkout must compare the server's active amount with required `expectedUnitPrice` for every cart line. On mismatch, return 409 and current prices before writing Orders or inventory. The frontend must preserve and refresh the cart for cashier review. `items.price` is legacy and must not price new sales. Preserve OrderItem snapshots and StationItem locking.

### Phase 10.11B current rules

Older phase text below is historical. `station_items.quantity` is the current inventory authority; `items` no longer has a quantity column. New SALE and ADJUSTMENT changes write matching `inventory_movements` rows in the same transaction under StationItem row locks. Movement history starts in Phase 10.11B; do not synthesize movements for prior Orders. Restrictive FKs preserve Price and movement history. Deactivate Items for product retirement rather than deleting records with history.

`prices` stores price history. Activation locks the Item and switches active records atomically; the resolver rejects ambiguous active prices. POS and checkout temporarily read `items.price`; OrderItem snapshots remain historical. Item names may repeat, while `item_code` is unique. Future Item Deliveries use a reference distinct from `orders.order_number`.

Migration filenames use Laravel's sortable timestamp followed by a specific snake_case action and table. Phase 10.11B uses `create_prices_table` (which also adds the related `items.is_active` flag) and `create_inventory_movements_table`. Use Eloquent for normal application writes and `DB::transaction()` when multiple related writes must commit together, including checkout.

> Coding, naming, UI/UX, database, API, and development conventions.

### Project Documentation

- [[Architecture]]
- [[PRD]]
- [[Requirement]]
- [[HandOff]]


## 🧩 Icon System

The frontend will use **Lucide Icons** as the standard icon library.

Lucide provides a consistent outline-based visual language across the application. Icons should support the interface and improve recognition without making the UI feel visually heavy or oversized.

### Icon Library

- Library: **Lucide Icons**
- Frontend usage: React-compatible Lucide components
- Style: Outline / stroke-based icons
- Default stroke width: `2`
- Icons must remain visually consistent throughout the application.
- Do not mix multiple icon libraries unless there is a specific technical requirement.
- Icons should support text labels rather than replace them.

### Icon Size Guidelines

| Usage | Size | Purpose |
|---|---:|---|
| Small utility icon | `16px–18px` | Secondary actions and inline information |
| Default icon | `18px–20px` | General UI and CRUD actions |
| Navigation icon | `20px–22px` | Sidebar and main navigation |
| Button icon | `18px–20px` | Icon + text buttons |
| POS action icon | `22px–24px` | Important POS actions |
| Alert/status icon | `22px–28px` | Success, warning, error, information |
| Large feature icon | `28px–32px` | Empty states or prominent sections |

### Recommended Default

The application default should be:


Default UI icon: 20px
Navigation icon: 20px–22px
Important POS icon: 22px–24px

### Common Icon Mapping

| Function | Lucide Icon |
|---|---|
| Dashboard | `LayoutDashboard` |
| Employee | `Users` |
| Items | `Package` |
| Station | `Store` |
| Orders / POS | `ShoppingCart` |
| Consignee | `Contact` |
| Consignment | `ClipboardList` |
| Search | `Search` |
| Add | `Plus` |
| Edit | `Pencil` |
| Delete | `Trash2` |
| Save | `Save` |
| Logout | `LogOut` |
| Settings | `Settings` |
| Success | `CircleCheck` |
| Warning | `TriangleAlert` |
| Error | `CircleX` |
| Information | `Info` |
| Close | `X` |
| Back | `ArrowLeft` |
| Print | `Printer` |
| Payment | `Banknote` |
| Cash Drawer | `Archive` |
| Refresh | `RefreshCw` |

### Icon Rules

1. Prefer recognizable icons over abstract symbols.
2. Important actions should use **icon + text**, not icon-only buttons.
3. Never rely on an icon alone to communicate a critical action.
4. Destructive actions such as Delete must include visible text.
5. Maintain consistent icon sizing within the same interface.
6. Icons should support the text rather than compete with it.
7. Every icon-only interactive element must have an accessible `aria-label`.

## 🎨 Brand Design System & Components

This website utilizes CMU's official brand palette with a dedicated POS color layer for transactional interfaces. The POS palette introduces a restrained off-blue tone to improve visual separation between products, cart/order information, and payment actions while preserving CMU's green as the primary brand identity.


| Token                 | Variable                    | Color Hex | Role                                                               |
| --------------------- | --------------------------- | --------- | ------------------------------------------------------------------ |
| **Brand Green**       | `--color-brand-green`       | `#00491E` | Primary brand color, headers, CTAs, navigation, footers            |
| **Brand Green Hover** | `--color-brand-green-hover` | `#003716` | Hover states for buttons, navigation, and cards                    |
| **Brand Yellow**      | `--color-brand-yellow`      | `#FFC600` | Accents, highlights, badges, dividers                              |
| **Off-White**         | `--color-bg-offwhite`       | `#FBFBFA` | Section background contrast                                        |
| **Surface White**     | `--color-bg-surface`        | `#FFFFFF` | Cards, forms, tables, and containers                               |
| **POS Off-Blue**      | `--color-pos-blue`          | `#EAF2F8` | POS panels, order areas, selected states, informational surfaces   |
| **POS Blue**          | `--color-pos-blue-primary`  | `#2F6F9F` | POS interactive elements, selected items, links, and order actions |
| **POS Blue Hover**    | `--color-pos-blue-hover`    | `#255A82` | Hover and active states for POS blue elements                      |
| **POS Blue Border**   | `--color-pos-blue-border`   | `#C9DCEB` | Subtle borders and separators within POS sections                  |


Existing POS layout as of Now:

ORDERS

┌─────────────────────────────────────────────────────────────┐
│ University HomeStay POS                         Station/User│
├──────────────────────────────┬──────────────────────────────┤
│                              │                              │
│   ITEM SEARCH                │       ORDER / CART           │
│                              │                              │
│ ┌────────────────────────┐   │ ┌──────────────────────────┐ │
│ │ Search item...         │   │ │ Description │ Qty │ Total│ │
│ └────────────────────────┘   │ │                          │ │
│                              │ │ Coca Cola    2    ₱40    │ │
│ ┌────────────────────────┐   │ │ Royal        1    ₱20    │ │
│ │ Coca Cola              │   │ │                          │ │
│ │ ₱20.00                 │   │ └──────────────────────────┘ │
│ └────────────────────────┘   │                              │
│                              │       TOTAL: ₱60.00          │
│ ┌────────────────────────┐   │                              │
│ │ Royal                  │   │   Payment: [ Cash ▼ ]        │
│ │ ₱20.00                 │   │   Cash:     [ ₱100.00 ]      │
│ └────────────────────────┘   │   Change:   ₱40.00           │
│                              │                              │
│                              │        [ PAY ]               │
└──────────────────────────────┴──────────────────────────────┘


==================================================
DATABASE ACCESS & TRANSACTION RULES
==================================================

Use Laravel Eloquent as the default database access layer.

Preferred:

Model::query()
Model::create()
$model->update()
$model->delete()
$model->relationship()

Do not use raw SQL unless there is a clear and documented
technical reason.

Do not use DB::statement(), DB::select(), or manually
constructed SQL for normal CRUD operations.

DATABASE TRANSACTIONS:

`DB::transaction()` is NOT considered raw SQL.

It is Laravel's transaction-management mechanism.

However, do not wrap every CRUD operation in a database
transaction unnecessarily.

Simple operations such as:

- create one user
- update one user
- delete one user

normally do not require an explicit DB::transaction().

Use DB::transaction() when multiple related database writes
must succeed or fail together.

Example future POS operation:

Create Order
    ↓
Create Order Items
    ↓
Record Payment
    ↓
Update Inventory

These operations should be atomic.

If one critical operation fails, the transaction should roll
back.

Rule:

Eloquent by default.
Transactions only when atomic multi-step writes require them.
Raw SQL only when technically justified and documented.



# 1. Core Development Principle

Build the system phase-by-phase.

Do not implement features that have not been confirmed.

Priority:

Existing Requirement
        ↓
Understand Workflow
        ↓
Design
        ↓
Implement
        ↓
Test
        ↓
Document

Do not redesign the business process without confirmation from the supervisor/end users.

# 2. Laravel Responsibilities

Use:

React
  ↓
Laravel API
  ↓
MySQL

Electron provides the desktop environment and hardware integration.

Never allow the React renderer to directly access MySQL.

# 3. Laravel Responsibilities

Laravel handles:

- Authentication
- Authorization
- Validation
- Business rules
- Database operations
- Transactions
- API responses

Controllers should remain focused and readable. For normal CRUD, controllers may use Eloquent directly.

Default structure:

Route
    ↓
Middleware
    ↓
Form Request (when validation is needed)
    ↓
Controller
    ↓
Eloquent
    ↓
Database

Do not create a Service for every module. Add one only when business logic involves multiple steps, models, or reusable operations, such as future order completion and inventory updates.

Do not introduce a Repository layer. Eloquent is the application's data-access abstraction unless a future technical requirement provides a strong documented reason otherwise.

# 4. React Responsibilities

React handles:

- UI
- User interaction
- Form state
- Local UI state
- API communication
- Loading states
- Error states

React must not contain database queries.

---



# 5. Electron Responsibilities

Electron handles:

- Desktop window
- Application lifecycle
- Secure preload bridge
- Windows hardware integration
- Printer integration
- Cash drawer integration

Avoid putting normal business logic into Electron's main process when it belongs in Laravel.

# 6 Naming Conventions

 Database Tables

 Use:
	 snake_case
	 plural
 Examples:

```
users
stations
items
consignees
orders
order_items
consignments
```

Do NOT use:

```
User
user
tblUser
tbl_users
userTable
```



# 7. Database Column Naming

Use lowercase snake_case.

Examples:

first_name
last_name
email
contact_number
station_id
item_code
unit_price
created_at
updated_at

Foreign keys should follow:

{model_name}_id

Examples:

station_id
consignee_id
order_id
item_id
user_id

# 8. Laravel Model Naming

Laravel models use singular PascalCase.

Examples:

```
User
Station
Item
Consignee
Order
OrderItem
Consignment
```



# 9. PHP Method Naming

Examples:

public function createOrder()
{
}

public function calculateChange()
{
}

public function processPayment()
{
}

Do NOT use:

create_order()
CreateOrder()
CREATE_ORDER()

# 10. PHP Variable Naming

Use camelCase.

Examples:

$orderItems
$totalAmount
$cashReceived
$changeAmount
$stationId

Avoid unclear variables:

$i
$x
$a
$temp
$data1

unless the scope is extremely small and the meaning is obvious.

Prefer:
$quantity

over:
$q

# 11. React Component Naming

React components use PascalCase.

Examples:

LoginPage.tsx
DashboardPage.tsx
EmployeePage.tsx
ItemPage.tsx
StationPage.tsx
OrderPage.tsx
ConsigneePage.tsx
ConsignmentPage.tsx

Components:
EmployeeForm.tsx
ItemTable.tsx
OrderCart.tsx
PaymentPanel.tsx

# 12. React Function Naming

Use camelCase.

Examples:
handleSubmit()
handleSearch()
handleAddItem()
handleRemoveItem()
calculateTotal()
calculateChange()

# 13. React Variable Naming

Use descriptive camelCase.

Good:

totalAmount
cashReceived
changeAmount
selectedItem
orderItems
searchKeyword

Avoid:

a
b
x
temp
data
thing

unless their meaning is obvious from a very small scope

# 14. URL / API Naming

Use lowercase plural resource names under `/api`.

Do **not** introduce `/api/v1` unless the project later requires versioning.

Preferred API structure:

```
GET    /api/items
POST   /api/items
GET    /api/items/{item}
PUT    /api/items/{item}
DELETE /api/items/{item}

GET    /api/stations
POST   /api/stations
GET    /api/stations/{station}
PUT    /api/stations/{station}
DELETE /api/stations/{station}

GET    /api/orders
POST   /api/orders
GET    /api/orders/{order}

GET    /api/health
```

The HTTP method describes the action. Prefer:

```
POST /api/items
```

Avoid action-in-path names:

```
/api/getItems
/api/GetItems
/api/item-list
/api/createItem
/api/Items
```

## 14.1 API layer conventions

Request flow:

```
Route
  ↓
Middleware
  ↓
Form Request (when validation is needed)
  ↓
Controller
  ↓
Eloquent model
  ↓
Database
```

Controllers stay thin. Class names: `ItemController`, `StationController`, `OrderController`.

Use Form Requests when create/update validation is substantial (e.g. `StoreItemRequest`, `UpdateItemRequest`). Do not create them for trivial endpoints without request validation. Backend validation is authoritative; frontend validation is UX only.

Use API Resources when they control exposed fields, transform output, or maintain a useful public response structure. A clean explicit JSON response is acceptable for a trivial internal response. Never expose sensitive model fields.

Services hold complex business logic (e.g. `OrderService`, `InventoryService`). Create services when logic requires them — do not create empty stubs for every future module.

Do not add a Repository layer over Eloquent. Use `DB::transaction(...)` for atomic multi-write operations (orders, inventory, payments), not ordinary single-model CRUD. Avoid raw SQL unless there is a clear documented reason.

Authentication uses Laravel Sanctum. For the current `admin` and `end_user` roles, use one simple Admin-only middleware on Admin management routes. Do not add permission tables, role tables, Spatie Permission, complex Gates, or a Policy for every simple resource. Do not mix Electron IPC (hardware / desktop) with Laravel HTTP API (application data / business rules).

Searchable Master Data pages use live asynchronous search: wait 350 ms after typing, request the existing paginated API with `?search=...`, and provide an inline X when clearing is useful. Do not add separate Search and Clear buttons or request on every individual keystroke.

Use 10 records per page for the current simple Master Data modules unless a later requirement establishes a different convention. An empty search returns the normal unfiltered list; a successful search with no matches is a valid empty state, not an error.


## 14.2 Success response conventions

Prefer Laravel’s native API Resource / JSON behavior. Typical shapes:

Single resource:

```json
{
  "data": { },
  "message": "Item retrieved successfully."
}
```

Collection:

```json
{
  "data": [ ]
}
```

HTTP status codes:

| Code | Use |
|------|-----|
| 200 | Successful GET / update |
| 201 | Successfully created |
| 204 | Successfully deleted with no body (when appropriate) |

Do not return HTTP 200 for every operation.

## 14.3 Error response conventions

Validation errors use **HTTP 422** (not 200):

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "field": [
      "The field is required."
    ]
  }
}
```

Other common statuses: 400 Bad Request, 401 Unauthenticated, 403 Forbidden, 404 Not Found, 409 Conflict, 500 Unexpected Server Error.

Use Laravel’s existing exception handling. In production-style API responses, do not leak stack traces, database credentials, SQL, filesystem paths, or internal secrets.

CORS is configured in `backend/config/cors.php` for local Vite origins (`localhost:5173` / `127.0.0.1:5173`) and the packaged Electron renderer origin (`pos://app`). The packaged renderer must use the registered secure custom protocol, not `file://`. Do not allow unrestricted `*` or `null` origins.

Frontend API base URL uses Vite env (non-secret only):

```
VITE_API_BASE_URL=http://127.0.0.1:8000
```

Do not put database passwords, `APP_KEY`, or private tokens in `VITE_*` variables. Application HTTP traffic goes through `frontend/src/services/apiClient.ts`; desktop/hardware stays on Electron IPC.

The shared API client must remain domain-neutral. It may normalize HTTP, network, timeout, rate-limit, and Laravel validation errors, but login-specific messages belong in `authService.ts`. In particular, do not translate every HTTP 422 response into "Invalid credentials" because later CRUD Form Requests also use 422.

Authentication (Phase 8): Sanctum personal access tokens. Frontend stores the token centrally (not in UI). Use `currentUser` and `GET /api/current-user` (not `/api/me`). Roles: `admin`, `end_user`.

# 15. Page Naming

Use PascalCase for React page components:

EmployeePage
ItemPage
StationPage
OrderPage

Route paths should be lowercase.

Example:

/employees
/items
/stations
/orders

# 16. Eloquent Rules

Use Eloquent relationships.

Example:

class User extends Model
{
    public function station()
    {
        return $this->belongsTo(Station::class);
    }

```
public function orders()
{
    return $this->hasMany(Order::class);
}
```

}

Do not manually write SQL for normal CRUD operations unless there is a specific reason.

# 17. Money Rules

Do not use floating-point calculations carelessly for money.

For example:

₱100.10
₱50.25

Money values should use appropriate database precision.

For Item prices, use fixed-precision `DECIMAL` storage and preserve the decimal value as a two-decimal string across the API. Never store a formatted currency symbol in a database value; peso formatting belongs to the UI.

Item master data includes the original system's initial quantity and unit. This does not authorize automatic deduction, stock-in/out, movement history, low-stock notifications, or order-based inventory updates; those behaviors belong to later Inventory and Order phases. Do not add Consignee, Consignment, or other Item relationships until confirmed requirements establish them.

Item Unit Name entry (`units_backup`) uses a free-text field with common suggestions rather than a closed dropdown. New readable labels may be entered directly without a units table. The required `unit` string preserves the legacy unit code separately.

Legacy Item `units` values are lookup identifiers and `unitsbackup` contains the readable unit label. Preserve these meanings as `items.unit` and `items.units_backup`; do not treat a unit code such as `2` as an inventory quantity.

Consignee remains independent Master Data until Phase 10.6 defines Consignment. Preserve contact numbers as strings, normalize blank optional contact/email/address fields to `null`, and revisit deletion before historical Consignment records can reference a Consignee.

Authentication credentials belong only to `users`; never create duplicate credential tables for business modules. `password_confirmation` is validation-only and must never be persisted. Passwords and hashes must never be returned by API Resources. Foreign-key IDs are internal; interfaces display human-readable Station and Consignee names. Deferred business functionality must remain explicitly tracked.

Inventory quantities are Station-specific `DECIMAL(12,2)` values, never FLOAT/DOUBLE. Requests and frontend inputs reject more than two fractional digits. Each Station+Item assignment must be unique. Treat positive quantity at or below the Item's `reorder_point` as Low Stock for display only; alerts and automatic replenishment remain deferred. `StationItem` is a real Eloquent model, and removing it must never delete the underlying Station or Item. Do not add `expiry_notification` until batch or Receiving inventory records an actual expiration date.

POS availability must come from `station_items.quantity`, never transitional `items.quantity`. Resolve the POS Station from the authenticated User; End Users and Admins must not select or override arbitrary Station IDs. Accounts without a Station receive a readable conflict response rather than access to another Station or the full catalog.

Until finalization exists, cart state is frontend-only. Adding, editing, removing, searching, and starting a new order must never reserve, deduct, or otherwise modify database inventory. Refreshing or restarting may clear the cart.

Permanent checkout must re-fetch authoritative Item prices and Station quantities. Never trust frontend `unitPrice`, subtotal, total, Station ID, or permanent order number. Laravel must validate stock, calculate authoritative money values, generate the order number server-side, and perform Order, Order Item, and inventory writes atomically.

### Checkout finalization rules

- Never trust frontend price, subtotal, total, change, Station ID, Cashier ID, or Order Number.
- Resolve Cashier and Station from the authenticated User and reject accounts without a Station.
- Re-fetch and lock the authenticated Station's `station_items` rows during checkout, then revalidate every requested quantity.
- Generate the permanent Order Number server-side.
- Create the Order, create immutable Order Item snapshots, and deduct Station stock in one `DB::transaction()` operation.
- A failed checkout must roll back the Order, Order Items, and every stock change. The frontend must preserve its cart for correction or retry.
- Checkout modifies `station_items.quantity`, never `items.quantity`.
- Completed Orders cannot be edited or deleted. Phase 10.24 voids preserve the Order/O.R and append explicit reversal records.

### Transaction History rules

- Completed Orders and Order Item sale snapshots are immutable. Authorized void actions append audit/reversal data without rewriting or deleting the sale.
- Order creation occurs only through `POST /api/pos/checkout`; never add generic Order create/update/delete routes.
- Admins may read all Orders; End Users may read only Orders belonging to their assigned Station.
- End User scope is derived server-side and cannot be overridden by a Station query parameter or guessed Order ID.
- Historical displays use the Order Item snapshot fields, never current Item master names, codes, units, or prices.
- Do not introduce Customer, `is_settled`, or Remit fields merely to match the legacy Transaction List.

Recommended:

DECIMAL(12, 2)

Examples:

price
unit_price
subtotal
total_amount
cash_received
change_amount

# 18 Order Processing Rule

Completing an order should be treated as a database transaction.

Conceptually:

BEGIN TRANSACTION

Create Order
Create Order Items
Update Inventory
Record Payment

COMMIT

If an important operation fails:

ROLLBACK

This prevents partially completed sales.

# 19. Validation

Validation must happen on the Laravel backend even if React already validates the form.

Example:

```
Frontend (UX)
  ↓
Laravel Form Request (authoritative)
  ↓
Controller
  ↓
Eloquent (or a Service only for real multi-step business logic)
  ↓
Database
```

Use Form Request classes for incoming API validation. Do not rely on frontend validation as the authority.

The backend is the final authority.

# 20. Security

Never store plain-text passwords.

Use Laravel's password hashing mechanisms.

Never expose:
Database username
Database password
Laravel secret
API secret

to the React renderer.

# 21. UI/UX Rules

The new UI should preserve the simplicity of the existing system.

Prioritize:

- Clear labels
- Large clickable buttons
- Consistent spacing
- Readable tables
- Clear validation messages
- Obvious primary actions
- Minimal unnecessary decoration

Frontend presentation conventions: use the shared design tokens and reusable SearchField, Pagination, Table, Button, Input, and Modal for repeated patterns. Keep feature-specific forms and POS calculations within their features. Search remains debounced and cancellable; presentation refactors must not change API contracts, quantity precision, or payment behavior. At narrow desktop widths, stack page actions and POS panels, allow tables to scroll within their containers, and keep dialog content within the viewport.

Quantity values use `DECIMAL(12,2)` storage and accept at most two fractional digits. General management and POS views may omit unnecessary trailing zeroes while preserving exact hundredths. API validation, calculations, and database precision must remain aligned.

The POS screen should prioritize speed.

# 22. Hardware Rule

Hardware should be isolated behind services.
Example:
ReceiptPrinterService
CashDrawerService

The POS business logic should not contain printer-specific commands everywhere.

# 23. Scope Control

Before adding a feature, ask:

1. Is it in the approved requirement?
2. Does the existing system already have it?
3. Does the supervisor require it?
4. Is it necessary for the current phase?

If the answer is no, document it as a future feature instead of immediately implementing it.

# 24 Development Philosophy

Build:

Small
Understandable
Testable
Maintainable

Avoid:

Over-engineering
Premature abstraction
Unconfirmed features
Unnecessary dependencies

The goal is not to create the largest POS system.

The goal is to create a reliable system that matches the actual business workflow.
### Historical Phase 10.22C — Inventory Reconciliation rules (stakeholder-deferred)

- Admins may reconcile only non-zero discrepancies in FINALIZED Monthly End reports, once per report item.
- The server derives variance from stored Physical Count minus System Count and applies it to locked current `station_items.quantity`; it never overwrites current stock with the old physical count.
- A selected batch is atomic. Missing Station stock, zero variance, prior reconciliation, or a negative resulting balance rejects every selected change.
- Every successful item creates a signed ADJUSTMENT movement and records its movement, Admin, and server timestamp. Original Monthly End snapshots remain immutable.
- Generic stock adjustment, reconciliation reversal, tax, orders, sales reporting, and accounting effects remain outside this workflow.
# Phase 10.23A Rules

- Admin is administrative, Cashier is POS-focused, and Accounting may access only Accounting Dashboard, Customers, Credit Monitoring/payments, O.R Transactions, Sale Remittance, and Sales Report/export.
- Accounting Dashboard shows four KPIs: remaining receivables, today's Credit Payments with Manila month-to-date collections, distinct Customers with a positive balance, and all eligible unremitted Cash sales at net value. Scope every financial aggregate to Accounting's assigned Station. Admin retains global access.
- New Customers default to a ₱500.00 Credit Limit. Admin and Accounting may edit it, including below existing debt; available credit never becomes negative.
- Inactive Customers cannot create new Credit Orders, but their history remains and payments against existing debt remain allowed.
- Credit checkout requires `existing outstanding + new Order total <= credit_limit` and locks the Customer before calculating it.
- Credit payment amounts are positive two-decimal values and cannot exceed current outstanding. Payments are immutable; status is derived as UNPAID, PARTIALLY_PAID, or PAID.
- A Credit payment has no inventory, tax, Price, or Sales Report revenue effect.
- Every new successful Cash or Credit sale receives a unique O.R Number in `OR#YYYYMMDD######` form. The six-digit sequence resets each Manila day. Order numbers stay dash-free.

# Phase 10.24 Rules

- Exactly one Senior identity (`senior_name`, `senior_id_number`) is required when the Senior Discount is used, regardless of the entered `senior_count`. Customer count includes Seniors. Both counts are positive whole numbers, and Senior count cannot exceed Customer count. The POS uses two steps: the count/preview modal first, followed by one Senior Name/ID form before applying.
- Admin and Cashier may directly full-void or partial-item-void a sale with a required reason. Never delete or renumber the original Order, Order Items, or O.R.
- A void transaction locks the Order, affected rows, and Station stock; restores the exact two-decimal quantity; and creates an explicit positive `VOID` Inventory Movement. Repeated or excessive void quantities are rejected.
- Any Credit payment or Cash remittance blocks voiding. Partial void of a Senior-discounted Order is blocked because discount reallocation is not approved; full void remains allowed.
- Refund payout, void reversal, MISC void, and Credit-payment reversal remain deferred.
- The original Item-level shortcut field was superseded by `station_item_shortcuts.shortcut`. Use [[Database Schema]] for storage and [[references/pos-keyboard|POS Keyboard Shortcuts]] for dotted codes, exact matching, quantities, and Alt+Z.
- The original standalone MISC collection rule is superseded by Phase 10.25. MISC now follows the shared Order checkout path.

# Phase 10.25 Rules

- User-facing language is MISC Payment, MISC Order, or MISC. F8 opens the MISC audit-details form and must preserve the current item cart. A MISC checkout requires Reference Number, Organization/Payer, and Description; its amount is calculated from the cart rather than manually entered.
- MISC uses the normal authoritative Order path: Item snapshots, current prices, two-decimal quantities, optional Senior discount, Cash or Credit / Utang, assigned Station, stock deduction, Inventory Movements, daily O.R Number, and receipt preview/printing. The receipt title is MISC Receipt and its grand-total label is Miscellaneous.
- Selected partial Item voids must be submitted atomically: validate every selected Order Item and quantity before creating any void audit row, stock restoration, or `VOID` movement. Use one required reason for the batch.
- Store MISC as `orders.transaction_type = MISC` with audit details on the same Order. Do not restore a second `misc_collections` transaction table or a separate Admin/Accounting creation path. The MISC page is read-only history.
- Cash MISC Orders appear in Sale Remittance and must be visibly labeled MISC. Credit MISC Orders require a Customer and contribute to Credit Monitoring, available Credit, and payment history. MISC is excluded from Dashboard Product Sales, has a separate category in Sales Report/export and Daily Reading, and contributes actual Order Item lines to Cashier Report under Phase 10.29O.2.
- F11 opens the Cashier Report for the current POS Station. Cashiers may see all actors with activity at their assigned Station. Admin selects a Station in the full report page. Manager, Accounting, and Costing are scoped to their assigned Station. `users.role` remains the authorization boundary.
- Report periods use Manila Today by default plus Yesterday, This Week, This Month, and inclusive Custom Range. Include inactive or transferred Users when their persisted Orders match the Station and period.
- Render one Product table per recorded Cashier with Item Code, Item Name, Qty with Unit, Price, and Amount. Group matching historical Item snapshots from regular and MISC Orders regardless of Cash or Credit / Utang payment method.
- Subtract full and partial void quantities and amounts. Show Subtotal as the sum of the displayed item amounts, Senior Discounts as the stored amount counted once per eligible Order, and the existing net cashier Total after voids and Order discounts. The same three values apply to the shared page, F11, and authorized print output. Senior discounts stay at Order level.
- Exclude collections, remittances, inventory movements, KPI summaries, payment-method breakdowns, Order lists, and detail modals from Cashier Report. MISC void/reversal/refund and Cashier Report export remain deferred. Authorized Windows printing uses the same response, and Cashier F11 remains read-only without the print action.
- Render every cashier with matching Product activity for the selected Station and period in one continuous Cashier Report; do not paginate cashier sections. A Cashier may see all matching cashiers at the assigned Station, while F6/F7 transaction history remains restricted to that Cashier's own Orders.
- Keep F6/F7 transaction tables at their established text size in the dedicated wide modal. Prevent cell wrapping; truncate exceptional long values with an ellipsis instead of adding horizontal scrolling.
- Keep O.R details read-only. Expose full and checklist-based Item void controls only in F7. After a successful void, refresh the POS Available Items list in place without restarting Electron, clearing the cart, or resetting the active search/page.
- Present Senior Discount Initial Price and Discount as large aligned label/value rows and emphasize Final Total as the primary amount. This visual hierarchy must not change the authoritative discount formula or two-step identity flow.
