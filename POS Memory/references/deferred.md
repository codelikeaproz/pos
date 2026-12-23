# Deferred Work Register

O.7A and O.7B provide the [[audit-logs|Audit Logs]] foundation and financial integrations. O.7C covers operational mutations. See [[phases/10.29O.7C-operations-audit-logging/CONTEXT|Phase 10.29O.7C]]. O.7D adds administrative and authentication producers and authorized Sales export and Credit Monitoring print-data generation. Read authorization, UI and Excel are O.7E. Retention, privileged access controls and integrity verification remain later work. See [[phases/10.29O.7B-financial-transaction-audit-logging/CONTEXT|Phase 10.29O.7B]].

The eight approved custom error classifications and financial recovery requirements are scheduled across O.7G–O.7K. See [[references/application-errors|Application errors and recovery]].

The developer accepted [[phases/10.29O.6H-application-stability-sidebar-refinement/CONTEXT|Phase 10.29O.6H]]. O.7A Audit Log Foundation is next when explicitly requested. Operational Refund activation, System Error Logs, the remaining HTTP error pages, release deployment, and BIR Phase 10.30 remain deferred.

[[phases/10.29O.6G.5-cash-refund-final-acceptance/CONTEXT|Phase 10.29O.6G.5]] records Cash-only Refund verification and the developer acceptance handoff.

The developer accepted the print layout follow-up in [[phases/10.29O.6G.4.2-unremitted-cash-refunds-cashier-report/CONTEXT|Phase 10.29O.6G.4.2]]. Historical Accounting-funded obligations remain visible and separately gated.

The revised Sales Report Excel export is ready for developer manual acceptance within O.6G.4.2.

[[phases/10.29O.6G.4.1-financial-ui-simplification-lab-reset/CONTEXT|Phase 10.29O.6G.4.1]] records the dashboard, pending Refund notice, and remittance terminology refinement reviewed before O.6G.4.2.

[[phases/10.29O.6G.4-cash-only-refund-reporting-reconciliation/CONTEXT|Phase 10.29O.6G.4]] records the completed financial reporting reconciliation that preceded the additional O.6G.4.1 and O.6G.4.2 refinements.

[[phases/10.29O.6G.3-simplified-cash-refund-ui-receipt/CONTEXT|Phase 10.29O.6G.3]] records the Cash Refund workspace and document presentation.

O.6G.2 established the Cash-only backend boundary.

[[phases/10.29O.6G.1-cash-only-refund-architecture/CONTEXT|Phase 10.29O.6G.1]] defines the Refund revision. O.6G.2 implements backend Cash-only enforcement. Operational payout authority and funding and historical pending Credit reconciliation remain deferred.

O.6F verification is recorded in [[phases/10.29O.6F-refund-security-final-verification/CONTEXT]]. O.7A Audit Log Foundation requires explicit direction. Stakeholder payout approval, physical Epson verification and deployment acceptance remain pending.

The isolated Refund backend, O.R./MISC workspace, and Refund Document printing are implemented through O.6D. Operational activation remains gated. O.6E reporting and reconciliation are documented in [[phases/10.29O.6E-refund-financial-reporting-reconciliation/CONTEXT]]. O.6F records the final technical verification. See [[references/refunds]]. Audit Logs (O.7A–O.7F), Error Handling and System Logs (O.7G–O.7K), and release verification (O.8A–O.8D) remain scheduled. BIR 10.30 remains on hold.

## Current Manager policy

[[phases/10.29O.4G-full-manager-operational-authority/CONTEXT|Phase 10.29O.4G]] supersedes the earlier O.4A–O.4F restrictions on Product creation, editing and approval, Production takeover and confirmation, global Customer Credit Limit editing, and local Production notifications. The earlier phase records describe their original behavior.


O.4G resolves the Manager Product, Production, Customer and notification policy decisions. A data-bearing upgrade, backup restoration, physical printing and deployment approval remain open. BIR 10.30 remains on hold.

Payment corrections and durable retry idempotency remain deferred.

Phase 10.29O.4A supersedes the read-only Manager Product, Price and Production proposal. Follow [[references/manager-authority]] for the staged O.4B–O.4F rollout and pending policy approvals. Phase 10.30 BIR remains on hold.

Phase 10.29J implements Daily Reading printing. Physical printer and manual Electron verification are pending. Phase 10.29K implements Accounting Station scope.

Read this before implementing a future-facing feature. A current user request must explicitly activate deferred work.

## After Phase 10.29A

- Production Phases 10.29D through 10.29H are implemented. Manual Electron verification remains pending.
- Phase 10.29C.1 consolidated Product approval into the Item creation migration, rebuilt development MySQL, and completed the Station-assignment audit. No schema or assignment blocker remains.
- Costing Daily Reading and Cashier Report use the authenticated Station. Station-specific approved selling-price authority is complete in Phase 10.29B.
- Phase 10.29M financial regression verification is recorded in [[phases/10.29M-sales-credit-discount-regression/CONTEXT]]. Phase 10.29N workspace reconciliation is recorded in [[phases/10.29N-navigation-role-ux/CONTEXT]]. Phases 10.29N.1–10.29N.3 refine Accounting, the Admin and Manager dashboard, and the shared Sales Report. Phase 10.29O release evidence and pending deployment gates are recorded in [[phases/10.29O-end-to-end-verification/CONTEXT]].
- Legacy Delivery table/column names remain an intentional physical compatibility layer. Do not mechanically rename them without a separately approved expand/migrate/contract plan.

Current authority and status are maintained in [[Rules]], [[Requirement]], [[PRD]], and [[HandOff]].

- Phase 10.28B owns the focused Manager User Management review; Phase 10.28C owns complete Manager module/sidebar and Station-display reconciliation. Phase 10.28A intentionally established only the fixed role and server-authoritative Station boundary.
- Phase 10.28D finalized Delivery role access and sender ownership. Phase 10.28E finalized the active send/receive state transitions and exactly-once transaction boundary. Variance/inventory-posting review remains 10.28F, and notification/history review remains 10.28G.

## Tax

- VAT Registered operation, charging/extraction, product tax classifications, and VAT/BIR reporting are not active product scope. Reintroduction requires a new confirmed stakeholder requirement.

## Accounting

- Credit payment void/reversal and collection-specific receipt policy
- Accounting audit logging beyond the existing immutable payment history
- MISC Order void/reversal and refund handling

## POS transaction controls

- Cash refund payout/disbursement after a sale void
- Void reversal/unvoid
- Partial void discount reallocation for Senior-discounted Orders
- Credit-payment reversal remains required before a paid Credit Order can ever be voided

## Inventory

### Monthly End Inventory

- **Status:** STAKEHOLDER-DEFERRED.
- **Reason:** Previously implemented internally but not yet presented to or approved by stakeholders.
- **Current state:** Removed from the active application; historical migration/tables remain legacy and inert.
- **Rule:** Do not restore or continue development until stakeholder requirements are confirmed. Revalidate the workflow instead of assuming the historical implementation is final.

### Inventory Reconciliation

- **Status:** STAKEHOLDER-DEFERRED.
- **Reason:** Designed around Monthly End Inventory and therefore inactive while Monthly End is deferred.
- **Current state:** Removed from the active application; historical reconciliation metadata and movements are preserved.
- **Rule:** Do not restore until stakeholders confirm the physical counting and variance workflow.

### Other inventory decisions

- Generic/manual inventory adjustment workflow
- Automatic low-stock notifications and replenishment remain deferred; the Item-level reorder threshold and visual Low Stock status are active.
- A dedicated Stock Threshold configuration UI for editing `items.reorder_point` remains deferred. Product Management must not expose the threshold.
- Delivery cancellation/rejection, received-Delivery reversal, and Delivery Excel/PDF export remain deferred. Confirmed Delivery stock is immutable in Phase 10.26.

## Reporting

- Cashier Report Excel/PDF/CSV export. The authorized Windows print action is implemented.
- PDF and CSV export
- Formal report printing
- Advanced charts and comparative analytics

## Hardware

- Cash Drawer controller execution after its interface and command are confirmed
- Remaining physical printer and drawer validation

## Other

- Removed Consignee and Consignment Account workflows require new stakeholder analysis before reintroduction.
- Notification email/SMS and a shared navbar unread bell are deferred; persistent in-app Manager/Delivery notification history is active.
- Broader audit logging and configurable operational KPI thresholds remain deferred. Account deactivation/reactivation is implemented and replaces User deletion.
## Customer extensions

- Legacy Customer payroll/app/funding/employment codes, sequence, and co-maker

## Phase 10.29O.6

Audit Log Foundation starts in O.7A, with financial, inventory, administration, UI and integrity phases through O.7F. Comprehensive testing, recovery, hardware verification and final acceptance are planned for O.8A–O.8D. BIR 10.30 remains on hold. See [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]].
