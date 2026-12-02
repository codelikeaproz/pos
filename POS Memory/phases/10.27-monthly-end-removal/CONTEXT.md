# Phase 10.27 — Monthly End Inventory and Reconciliation Removal

**STATUS: IMPLEMENTED — STAKEHOLDER-DEFERRED — AUTOMATED VERIFICATION PASSED**

## Business decision

Monthly End Inventory was implemented internally but was not introduced to or approved by stakeholders. Monthly End and its dependent Inventory Reconciliation are unavailable until requirements are confirmed again. They are stakeholder-deferred, not permanently rejected.

## Removed active surfaces

- Removed Monthly End navigation, React route/page/stylesheet/service/types, count/finalization/reconciliation UI, and export action.
- Removed Laravel routes, controller, requests, resource, models, and Monthly End export implementation.
- Removed active Monthly End, reconciliation, export, and batch-validation tests.
- No replacement physical count, stocktake, cycle count, or manual reconciliation was added.

## Database decision and preserved history

The `monthly_end_reports` and `monthly_end_report_items` table-creation migration was removed from the clean development schema on 2026-11-26. No forward drop migration was added and no automatic destructive rebuild was run. Existing local tables remain until an explicitly requested clean migration. Historical documentation remains design evidence only.

## Current inventory authority

`station_items.quantity` remains live Station stock authority. Active workflows remain Station Inventory, SALE deduction, confirmed DELIVERY receipt using `quantity_received`, SPOILAGE deduction, and VOID restoration. Delivery SHORT/MATCH/OVER variance is active Delivery behavior and is not Monthly End reconciliation.

## Roles

Admin and Manager have no Monthly End or reconciliation navigation/API access. Cashier, Accounting, and Delivery behavior is unchanged. `users.role` remains the sole authorization authority.

## Documentation

Canonical architecture, rules, requirements, PRD, schema, HandOff, inventory/reporting references, and the deferred register reflect the stakeholder-deferred status. Phase 10.22B and 10.22C remain historical design references rather than active contracts.

## Verification

- No active Monthly End route, page, API, model, exporter, or test remains.
- Laravel: 181 tests / 1,529 assertions passed, including SALE, Delivery, Spoilage, VOID, Station Inventory, authorization, Sales Report/export, Cashier Report, O.R, MISC, and remittance coverage.
- Pint, TypeScript checking, Electron production build, runtime-reference search, and `git diff --check` passed.
- Fresh databases no longer create Monthly End tables. Existing databases may still report the formerly applied migration until they are explicitly rebuilt.
- Graphify refreshed to 2,384 nodes, 5,902 edges, and 160 communities.

## Manual verification

Pending: Electron role/sidebar walkthrough, direct old Monthly End URL check, and the remaining Phase 10.26A old Privilege URL/sidebar checks.

## Remaining risks

- Manual desktop navigation has not been exercised in this phase.
- A future explicitly requested clean rebuild will omit the removed Monthly End tables entirely.
- A future stakeholder-approved physical-count workflow must revalidate frequency, actors, approval, adjustment, reversal, reason, terminology, and reporting requirements instead of blindly restoring the historical implementation.
