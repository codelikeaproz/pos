# Phase 10.22B — Monthly End Inventory

**STATUS: HISTORICAL IMPLEMENTATION — CURRENTLY STAKEHOLDER-DEFERRED**

This file preserves the accepted Phase 10.22B implementation history. Phase 10.27 removed its active navigation, frontend module, API, models, export path, and tests pending stakeholder confirmation. The committed historical migration/tables remain inert. Do not use the runtime or test paths below as current implementation references.

Phase 10.22B.1 keeps the detail modal open when Escape dismisses the Finalize confirmation. This interaction patch does not change report or inventory behavior.

## UI Improvements (2026-11-09)

Subsequent visual/layout improvements without API or behavior changes:
- KPI summary cards stretch to full modal width (4-column grid)
- Result badge "Over" changed to green (success tone) for positive outcomes
- Variance values display in brand yellow (#ffc600)
- Reconciliation preview modal uses table layout with headers (Item, Variance, Current, Result)
- Removed "Finalized" and "Created" timestamps from meta section (kept accountability fields)
- Removed "Uncounted" KPI from summary (status visible in table)

## Goal

Record and finalize one historical physical inventory count per Station and month/year without adjusting operational stock.

Route through [[references/inventory|Inventory context]] and [[references/reporting|Reporting context]], then verify [[Rules]], [[Architecture]], and [[Database Schema]].

## Inputs

| Source | Location | Scope | Why |
|---|---|---|---|
| Inventory | `../../references/inventory.md` | Full | Stock invariants |
| Reporting | `../../references/reporting.md` | Monthly section | Variance rules |
| Schema | `../../Database Schema.md` | Monthly report tables | Persistence contract |
| Runtime | `../../../backend/app/Http/Controllers/Api/MonthlyEndReportController.php`, `../../../frontend/src/pages/MonthlyEndInventoryPage.tsx` | Full | Current implementation |
| Tests | `../../../backend/tests/Feature/MonthlyEndReportApiTest.php` | Full | Expected behavior |

## Invariants

- System Count snapshots `station_items.quantity` when the report is created.
- Physical Count is manual; null is Uncounted and zero is counted.
- Variance is Physical Count minus System Count.
- Finalization requires all counts and freezes the report.
- Creation, saving, and finalization never modify `station_items`, create `inventory_movements`, or create ADJUSTMENT records.

## Process and outputs

Create a Draft snapshot, save counts, review Short/Match/Over/Uncounted results, then finalize with Admin accountability. Finalized reports are read-only.

## Deferred / out of scope

Phase 10.22C reconciliation, stock adjustments, exports, and formal printing.

## Verification

Run `MonthlyEndReportApiTest`, frontend type checking, and migration/status checks after related changes.
