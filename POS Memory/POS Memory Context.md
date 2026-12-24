# POS Memory Context Router

Use [[phases/10.29O.7E-audit-logs-ui-read-export/CONTEXT|Phase 10.29O.7E]] for Audit Logs authorization, UI, details, Excel, and the acceptance lab. Use [[phases/10.29O.7D-administrative-authentication-audit-logging/CONTEXT|Phase 10.29O.7D]] for administrative, authentication, and report extraction audit writers.

Use [[phases/10.29O.7C.1-concurrent-item-code-error-handling/CONTEXT|Phase 10.29O.7C.1]] for concurrent duplicate Item Code validation.

Use [[phases/10.29O.7C-operations-audit-logging/CONTEXT|Phase 10.29O.7C]] for operational audit scope and evidence.

Use [[phases/10.29O.7B-financial-transaction-audit-logging/CONTEXT|Phase 10.29O.7B]] for financial audit coverage and [[references/audit-logs|Audit Logs]] for the O.7A schema and recording contract.

Use [[references/application-errors|Application errors and recovery]] for the approved custom error scope, current implementation and future phase assignments.

Use [[phases/10.29O.6H-application-stability-sidebar-refinement/CONTEXT|Phase 10.29O.6H]] for the application fallback, notification checks, sidebar hierarchy, and Electron acceptance evidence.

For current Cash-only Refund controls, verification evidence, and the isolated developer lab, see [[phases/10.29O.6G.5-cash-refund-final-acceptance/CONTEXT|Phase 10.29O.6G.5]].

The two-sheet Sales Report export, encoding correction, and native Excel evidence are documented in [[references/reporting|Reporting]] and the O.6G.4.2 phase context.

The approved print layouts, Cashier Report selection, Admin Void Sales card, and date range controls are documented in [[references/reporting|Reporting]] and the O.6G.4.2 phase context.

For the current unremitted Cash Refund restriction and refinements to Cashier Report, Sales Report Refund Transactions, and Sale Remittance, see [[phases/10.29O.6G.4.2-unremitted-cash-refunds-cashier-report/CONTEXT|Phase 10.29O.6G.4.2]].

Start with [[phases/10.29O.6G.4.1-financial-ui-simplification-lab-reset/CONTEXT|Phase 10.29O.6G.4.1]] for the seven sales KPIs, six-card Accounting Dashboard, Cash Ready for Remittance, the pending Cash Refund notice, and the current isolated manual lab.

For ordinary and historical Credit reporting, gross collections, Cash Refund deductions, and the current economic/physical-cash distinction, see [[phases/10.29O.6G.4-cash-only-refund-reporting-reconciliation/CONTEXT|Phase 10.29O.6G.4]].

The Cash Refund workspace and development-only verification are documented in [[phases/10.29O.6G.3-simplified-cash-refund-ui-receipt/CONTEXT|Phase 10.29O.6G.3]].

Cash-only Refund enforcement and historical Credit compatibility are documented in [[phases/10.29O.6G.2-cash-only-refund-backend/CONTEXT|Phase 10.29O.6G.2]].

The approved Refund scope is eligible Cash and Cash MISC for new operations. [[phases/10.29O.6G.1-cash-only-refund-architecture/CONTEXT|Phase 10.29O.6G.1]] records the design and historical compatibility. Backend enforcement is implemented in O.6G.2.

Refund security, final verification and remaining release gates are routed through [[phases/10.29O.6F-refund-security-final-verification/CONTEXT|Phase 10.29O.6F]].

Refund financial reporting and reconciliation are documented in [[phases/10.29O.6E-refund-financial-reporting-reconciliation/CONTEXT|Phase 10.29O.6E]].

Refund Management includes the isolated backend, shared O.R./MISC dialogs, and authorized Refund Record and Receipt printing. Operational rollout remains gated. Start with [[phases/10.29O.6D-refund-ui-receipt-printing/CONTEXT|Phase 10.29O.6D]] and [[references/refunds|Refund Management design and policy register]].

## Phase 10.29O.6 — Stakeholder Feedback & Print Standardization

Daily Reading presents pre-discount amounts after applicable voids, Subtotal, the count and amount of stored Senior Discounts, and the unchanged net TOTAL. Daily Reading, Cashier Report, Credit Monitoring and POS receipts share a Manila timestamp and actual page numbering in Courier New. See [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]].


## Current Manager policy

[[phases/10.29O.4G-full-manager-operational-authority/CONTEXT|Phase 10.29O.4G]] supersedes the earlier O.4A–O.4F restrictions on Product creation, editing and approval, Production takeover and confirmation, global Customer Credit Limit editing, and local Production notifications. The earlier phase records describe their original behavior.


Manager authorization and acceptance evidence are recorded in [[phases/10.29O.4F-manager-security-verification/CONTEXT|Phase 10.29O.4F]] and [[references/manager-authority-verification]]. The endpoint catalog is in [[references/manager-authority-matrix]].

Manager workspace, Dashboard and reporting reconciliation are documented in [[phases/10.29O.4E-manager-navigation-dashboard/CONTEXT|Phase 10.29O.4E]], [[references/role-workspaces]], and [[references/daily-reading]].

Manager Accounting Operations are documented in [[phases/10.29O.4D-manager-accounting-operations/CONTEXT|Phase 10.29O.4D]], [[references/accounting]], [[references/customers]], and [[references/credit-payments]].

Manager Product, Price, and Production authority is documented in [[phases/10.29O.4C-manager-production-costing/CONTEXT|Phase 10.29O.4C]], [[references/manager-authority]], and [[references/production]].

Manager User Management is documented in [[references/user-management]] and [[phases/10.29O.4B-manager-user-management/CONTEXT|Phase 10.29O.4B]].

Manager authority and rollout are documented in [[references/manager-authority]], [[references/manager-authority-matrix]], and [[phases/10.29O.4A-manager-authority-revision/CONTEXT|Phase 10.29O.4A]].

Current Cashier Report summary and discount transparency: [[phases/10.29O.3-cashier-report-summary/CONTEXT|Phase 10.29O.3]].

Current Cashier Report transaction coverage: [[references/cashier-report|Cashier Report]] and [[phases/10.29O.2-cashier-report-transaction-coverage/CONTEXT|Phase 10.29O.2]].

Current POS keyboard and focus behavior: [[references/pos-keyboard|POS Keyboard Shortcuts]] and [[phases/10.29O.1-pos-keyboard-navigation/CONTEXT|Phase 10.29O.1]].

Current release verification and outstanding deployment gates: [[phases/10.29O-end-to-end-verification/CONTEXT|Phase 10.29O]].

Current Delivery notification and history authority: [[phases/10.28G-delivery-notifications-history/CONTEXT|Phase 10.28G]].

Current Delivery variance and stock-posting authority: [[phases/10.28F-delivery-variance-inventory/CONTEXT|Phase 10.28F]].

Current Delivery routing: [[references/delivery|Delivery Workflow]], [[phases/10.28D-delivery-role-access/CONTEXT|Phase 10.28D access boundary]], and [[phases/10.28E-delivery-send-receive/CONTEXT|Phase 10.28E send/receive workflow]].

POS Memory is the canonical business and domain documentation. Load the smallest relevant reference first, then follow it to a canonical document or current source.

## Obsidian + Graphify + ICM

- **Obsidian** presents the human-readable POS Memory vault and its linked documentation graph.
- **ICM** provides selective context routing through this file, domain references, and phase contexts.
- **Graphify** provides derived source-code relationships under `graphify-out/`.

These three tools remain connected through routing links, while POS Memory stays authoritative for business rules. For roles, Station scope, Delivery receiving, and notifications, use [[phases/10.26-operational-roles-delivery/CONTEXT|Phase 10.26]]. Start with the relevant domain: [[references/authentication|Authentication]], [[references/checkout|Checkout]], [[references/inventory|Inventory]], [[references/tax|Tax]], [[references/reporting|Reporting]], [[references/printing|Printing]], [[references/accounting|Accounting]], [[references/customers|Customers]], [[references/credit-payments|Credit Payments]], or [[references/deferred|Deferred work]]. For MISC and cashier-report behavior, use [[phases/10.25-misc-cashier-report/CONTEXT|Phase 10.25]]; for POS transaction controls, use [[phases/10.24-pos-transaction-controls/Phase 10.24 POS Transaction Controls Context|Phase 10.24]]. Earlier phase contexts remain historical routing aids.

| Location | Owns |
|---|---|
| `Architecture.md` | System boundaries, runtime architecture, and major domain relationships |
| `Rules.md` | Accepted invariants, authorization boundaries, and business constraints |
| `Requirement.md` | Stakeholder-facing functional and technical requirements |
| `PRD.md` | Product and module behavior |
| `Database Schema.md` | Documented database structure; migrations remain runtime schema truth |
| `HandOff.md` | Current implementation status, recent changes, next work, and blockers |
| `references/` | Concise domain routing and stable invariants |
| `phases/` | Phase-local status, inputs, constraints, outputs, and verification |

Do not promote Graphify output or historical notes above confirmed stakeholder requirements and current accepted rules. Do not copy full canonical sections into reference or phase files; link to their owner and inspect current source/tests before editing.

Canonical documents: [[Architecture]], [[Rules]], [[Requirement]], [[PRD]], [[Database Schema]], and [[HandOff]].

## Phase 10.29O.5 — Credit Monitoring Print Report

Credit Monitoring supports Legal Landscape printing of filtered rows. The ten-column report uses the Order’s recorded Station in place of Order No. Electron fetches authorized data from Laravel. The print footer uses Manila time and page numbers. See [[phases/10.29O.5-credit-monitoring-print/CONTEXT|Phase 10.29O.5]].
