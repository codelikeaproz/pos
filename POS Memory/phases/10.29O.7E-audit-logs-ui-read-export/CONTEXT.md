# Phase 10.29O.7E — Audit Logs UI, Read Authorization & Excel Export

## Scope and status

The developer accepted O.7D. O.7E implements the read-only workspace under **System → Logs** and an authenticated Excel download. Developer acceptance is pending. O.7F, System Error Logs, and the comprehensive release testing roadmap retain their existing scope. BIR Phase 10.30 remains on hold.

## Read authorization

| Role | List and filter options | Details | Excel |
| --- | --- | --- | --- |
| Admin | Global, including Station filtering | All authorized historical rows | All matching rows |
| Manager | Assigned affected Station only | Same Station scope | Same filtered scope |
| Accounting, Cashier, Production, Costing | 403 | 403 | 403 |
| Unauthenticated | 401 | 401 | 401 |

An unassigned Manager receives 409. A foreign Station filter or inaccessible direct event ID returns 404. Manager visibility follows the stored affected Station, regardless of the actor's current assignment. Global Customer and Product records, privileged Station administration, failed sign-in, cross-Station changes and multi-Station records are Admin-only. A Manager excludes a payload with a foreign Station in its actor, assignment, origin, shortcut, or batch context. The Manager cannot select another Station. These conservative exclusions can be revisited after stakeholder review.

## Page and data contract

- Table columns are Date & Time, Employee, Station, Activity, Details and Action. The Employee cell shows the historical name on one line of content. The four categories remain Transactions, Operations, Administration and Authentication.
- Above the table, the shared list summary aligns the record count on the left and the selected Manila date or date range on the right. The View Details action uses the compact table icon button.
- The page uses the shared Period control with Today, This Week, This Month and Custom. From and To appear only for Custom and use inclusive Manila days. The toolbar places Search on the left and Period and the Admin-only Station filter on the right. Export Excel sits in the page header. Employee, Category and Activity filters remain supported by the API. Search debounces for 350 ms, and clearing search or changing filters resets the page. Rows order by event date and descending ID. Page sizes are 10, 20, 50 and 100.
- Reference, historic Employee and Station names, readable activity names, and approved Item Code and O.R. snapshot fields are searchable. Employee and Station options reflect names captured in the authorized audit rows.
- API routes are `GET /api/audit-logs`, `GET /api/audit-logs/{id}`, and `GET /api/audit-logs/export`. All require Sanctum and the Admin or Manager role. Responses omit raw JSON, entity IDs, internal event keys, account credentials, and technical diagnostics.
- The eye action opens a read-only detail dialog using the O.R. Transaction Details metadata layout and shared heading scale. The overview displays Date & Time, Station, Role when available, and the business reference when present. Recorded values, related references and item details use separate sections. Before and after values come from the event. Older events with only stored related-actor IDs omit related names when there is no historical name snapshot. Unknown event codes fall back to Recorded Activity with no payload.
- Checkout distinguishes Cash Sale, Credit Sale and MISC Sale. Refund posting displays Cash Refund and confirmed handover displays Refund Cash Returned. Printing requests remain distinct from confirmed physical printing.
- The existing session-keyed shell and Audit Logs request cancellation discard previous account data when role, Station or session changes. The sidebar and page heading use Logs. System and Logs use the local licensed Jiggicons `shield-checkmark` and `document-log`, with Lucide ShieldCheck and ClipboardList as the respective fallbacks.

## Excel and export auditing

The workbook contains **Audit Logs** and **Changes**. The common Audit Event reference links summary and change rows. The main sheet shows Manila time, historical Employee and role, affected Station, Category, Activity, business reference and concise details. The Changes sheet includes before and after values plus the recorded context. Ordinary monetary values are numeric peso cells. Values exceeding Excel's 15-digit precision are preserved as text. Untrusted text is written as an explicit string cell.

Excel uses the same scope and filters as the table and ignores page selection. It reads in bounded batches under a consistent MySQL snapshot. The limit is 10,000 matching events plus the Excel worksheet capacity. Over-limit requests fail with a readable 422. One export event is appended after generation with the report identifier, scope, date range, approved filters, and count. The export does not contain its own export event. Failed generation records no success and incomplete files are removed.

## Isolated manual acceptance

- Backend URL is `http://127.0.0.1:8197`. MySQL schema is `pos_audit_o7e_lab_01`.
- Use the local acceptance Electron launcher and its separate profile. Sign in, expand **System**, then select **Logs**. Start with the current Manila date, or select December 24, 2026 for the original acceptance data.
- Admin is `admin@audit-lab.test` (global). Managers are `manager@audit-lab.test` (Main Gate Lab) and `annex@audit-lab.test` (Annex Lab). Lab password for these accounts is `AuditLab-2026!`.
- The seeded role comparisons are `cashier@audit-lab.test`, `accounting@audit-lab.test`, `production@audit-lab.test` and `costing@audit-lab.test`. They share the lab password and Main Gate Lab assignment.
- Reference examples include Cash sale `OR#20261224000001`, Credit sale `OR#20261224000002`, and Annex Cash sale `OR#20261224000003`. Operations include a ₱50.00 to ₱60.00 price change and Production with a 48 KG confirmed quantity. Authentication includes successful sign-in, deliberate failed sign-in and sign-out.
- Cash sale `OR#20261224000001` has a ₱120.00 Refund `REF20261224000001` with confirmed cash handover and one unit restocked. The transaction was created through the isolated test process. The acceptance API retains the default-disabled Refund controls. Other sample events include a ₱250.00 Credit Payment, a Customer Credit Limit change, and a Cashier-to-Accounting role change.
- Stop the isolated Laravel process with Ctrl+C in its terminal and close the isolated Electron window. Preserve the disposable fixtures for acceptance. When finished, remove the isolated profile and only the explicitly named lab schema if the fixtures are no longer needed.

## Technical verification

- PHP 8.3 Pint passed. The full Laravel suite passed with 351 tests on SQLite. MySQL 8.0.46 ran the same suite with 350 passing and one SQLite-only test skipped.
- The MySQL financial, Production and administrative contention probe passed. The independent Refund integrity audit found zero anomalies across 20 Refunds, 20 payout records and six restock movements.
- Native Electron rendered the workspace at 1920 × 1080, 1366 × 768 and 1024 × 640. The detail dialog, Escape, search and inline clear, collapsible System row, account switching, and native download were exercised. Microsoft Excel 16 opened both worksheets read-only.
- In a disposable MySQL schema with 10,000 records, one cold list request took 163 ms, search took 92 ms, and a complete workbook took 8.9 seconds and was approximately 863 KB. The next over-limit export returned 422 and created no success event. These are local observations.

## BIR alignment

The Audit Logs workspace is BIR-aligned audit-support infrastructure. RMO No. 24-2023 addresses invoicing and sales systems, including accreditation and registration procedures. Any formal eligibility or certification determination remains outside O.7E. See [BIR RMO No. 24-2023](https://bir-cdn.bir.gov.ph/local/pdf/RMO%20No.%2024-2023.pdf).
