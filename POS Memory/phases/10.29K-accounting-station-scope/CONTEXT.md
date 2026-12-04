# Phase 10.29K — Accounting Station-Scope Reconciliation

## Status and authority

Implemented in the working tree. Accounting financial access is assigned-Station only. Admin remains global. Existing Accounting module and global Customer master permissions are preserved. See [[references/accounting]] for the module matrix, metadata and write boundaries.

## Audit and implementation

- Dashboard financial aggregates now scope Orders and payment collections through the recorded Order Station.
- Sales Report rows, totals, detail, and exports already shared Station scope. Station options now list only the assigned Station for Accounting. Cashier Report now uses the shared Station resolver.
- O.R and MISC list/detail, Credit Monitoring lists, and Sale Remittance already had Station scoping. Credit Monitoring detail now returns 409 when Station is missing. Remittance checks foreign ownership before exposing eligibility.
- Credit Payment now authorizes the recorded Order Station before processing and rechecks it under the existing lock.
- Customer master is global, while Accounting sees Station outstanding and no global available-credit number. Global checkout credit-limit enforcement is unchanged.
- The Accounting workspace shows assigned Station context. Report Station selectors are restricted to Admin. The keyed workspace remounts on account, role, or Station changes.

## Database and stakeholder decisions

Existing Order and payment relationships are sufficient. No migration or repair was added. Existing global Customer identity, activation, and credit-limit authority remains in force. A per-Station master edit policy would require a separate stakeholder decision.

The read-only development audit found one Accounting User, none missing a valid Station, and zero Orders or remittances missing Stations, credit Orders missing Customers, payments without a valid credit Order, or Customers with multi-Station receivables. All migrations were applied.

## Verification

Focused authorization and export tests passed on SQLite and isolated MySQL with 3 tests and 67 assertions per engine. The full Laravel Feature suite passed with 242 tests and 2,063 assertions. Pint, TypeScript, and the Electron production build passed. The prior global Accounting financial exposure is resolved within the audited API surface. Manual workflows remain a separate verification step.

## Manual verification and next

Manual Electron verification remains pending for two Accounting accounts, the Admin-to-Accounting switch, local payment flow, and report export. Next is Phase 10.29L — Costing Cashier Report Access.
