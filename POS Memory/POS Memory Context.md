# POS Memory Context Router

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
