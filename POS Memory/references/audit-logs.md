# Audit Logs

## Foundation

Audit Logs represent meaningful employee and business actions. Each row stores who acted, when, the module and action, where the actor was assigned, where the resource belongs, the business reference, and the approved changes. Technical incidents and exception diagnostics are separate work.

| Column | Storage and purpose |
| --- | --- |
| `id` | Unsigned bigint primary key. Secondary chronological sort key. |
| `user_id`, `user_name`, `user_role` | Nullable User foreign key and captured name and system role. Null actor is supported for unauthenticated `AUTHENTICATION / LOGIN_FAILED`. |
| `actor_station_id`, `actor_station_name` | Nullable assigned Station foreign key and captured name. |
| `station_id`, `station_name` | Nullable resource Station foreign key and captured name. A global resource has null values. |
| `module`, `action` | Required strings of up to 32 and 40 characters from the typed identifier enums. |
| `entity_type`, `entity_id`, `reference_number` | Nullable enum-backed type, unsigned bigint record ID, and optional original business reference of up to 100 characters. Type and ID are supplied together. Entity records have no audit foreign key. |
| `old_values`, `new_values`, `metadata` | Nullable JSON objects. Only allowlisted values and bounded ID lists for approved financial events are stored. |
| `event_key` | Nullable unique lowercase key of up to 120 characters. The caller derives a stable, namespaced identity from the authoritative business operation. |
| `created_at` | Server-generated UTC timestamp. Display in Asia/Manila and order by timestamp and ID together. |

User and Station IDs match the existing unsigned bigint columns. Foreign keys restrict deletion of referenced Users and Stations. Renames, transfers, role changes and deactivation preserve the captured snapshots. The migration adds only `audit_logs`, follows the proposed field list, and has no update timestamp or soft-deletion field. There is no backfill.

Indexes support chronological feeds `(created_at, id)`, Station, User and actor Station feeds `(station_id, created_at, id)`, `(user_id, created_at, id)`, and `(actor_station_id, created_at, id)`, module/action history `(module, action, created_at, id)`, and lookups on `reference_number` and `(entity_type, entity_id)`. The database enforces uniqueness on `event_key`.

## Recording contract

Call `AuditLogService::record(AuditModule, AuditAction, ?Station, ?AuditEntity, ?int, ?string, array, array, array, ?string): AuditLog`. Use named optional arguments `resourceStation`, `entityType`, `entityId`, `referenceNumber`, `oldValues`, `newValues`, `metadata`, and `eventKey`. Resolve resource scope from the authorized server-side record. The service resolves the actor from Laravel authentication and loads persisted User and Station snapshots. Admin acting on a Station A Order can have a null or different actor Station while the resource Station is A. A Manager at Station B acting on a local Order records Station B in both fields.

`AuditModule`, `AuditAction`, and `AuditEntity` own uppercase snake-case identifiers. Integrations must use the specific action and real business reference. Each integration owns authorization and its event-specific selection of approved fields. Do not pass HTTP requests, complete models, credentials, cookies, tokens, personal customer details, free-form reason text, exception traces, or unreviewed payloads.

The foundation allowlist accepts `selling_price`, `amount`, and `quantity` as bounded two-decimal strings, `is_active` as a boolean, and `status` as an explicit business status. Metadata supports `quantity`, a bounded business `related_reference`, and a fixed `reason_code`. Unsupported keys and nested objects are rejected. Financial event rules additionally support bounded Order and Station ID lists for a remittance batch. The bounded field count and scalar lengths cap payload size without arbitrary JSON passthrough.

Record successful mutations inside the caller's active transaction on the default application connection. A failed required audit insert must abort that transaction. The insert uses a savepoint. On duplicate keys the service reads the committed event, returning it only if the normalized fields and captured snapshots match. Conflicting reuse throws. Give Refund recording and cash handover distinct keys. Leave the existing business idempotency checks in place. For transactional contention that aborts the caller's transaction, retry the whole atomic business operation under its existing retry policy.

Login, failed login, logout, print request, and export generation have their own lifecycle semantics. A failed login is anonymous and distinct from success. A print request only records dispatch intent. O.7B adds financial recording for checkout, Credit payments, ordinary Voids, Refunds, cash handover and remittance. See [[../phases/10.29O.7B-financial-transaction-audit-logging/CONTEXT|O.7B coverage and payloads]]. O.7C records Product, Price, Production, independent adjustment, and Spoilage mutations. Approved Production and Spoilage arrays store at most 100 typed lines per snapshot. O.7D integrates User, Customer and Station Management, profile and password updates, authentication and material report extraction. See [[../phases/10.29O.7D-administrative-authentication-audit-logging/CONTEXT|O.7D event coverage and evidence]].

## Integrity, access and governance

Model instances reject normal updates, increments and deletes, including quiet operations. This is application-level protection. Bulk query-builder writes, raw SQL and privileged database users can bypass it.

## Categories and approved O.7E design

The University Homestay POS uses one centralized Audit Log foundation with four employee-facing categories: Transactions, Operations, Administration, and Authentication.

| Category | Modules |
| --- | --- |
| Transactions | POS, MISC_ORDERS, CREDIT_MONITORING, OR_TRANSACTIONS, REFUND, SALE_REMITTANCE |
| Operations | PRODUCT_MANAGEMENT, PRICE, STATION_INVENTORY, PRODUCTION, SPOILAGE |
| Administration | USER_MANAGEMENT, CUSTOMER_MANAGEMENT, STATION_MANAGEMENT, PROFILE, REPORTS |
| Authentication | AUTHENTICATION |

The main Audit Logs interface contains six columns: Date & Time, Employee, Station, Activity, Details, and Action. Complete Audit Log information remains available through authorized detailed views and exports. Backend audit recording remains comprehensive and BIR-aligned while the employee-facing presentation remains simple.

Show actual Manila date and time with a year, historical employee name, affected Station or explicit Global scope, a readable activity label, and a concise value or change. When a historical value is unavailable, indicate it without inventing a label, identity or scope. Show money in Philippine peso and quantities with their recorded units. Action uses the existing accessible Lucide eye to open a read-only Activity Details dialog. The dialog shows relevant historical role and Station, target, references, original cashier and processor when applicable, monetary or quantity details, old/new values and resulting status. Only authorized related records may be opened. Exclude internal event keys, request bodies, raw JSON, technical diagnostics, and routine navigation. Use existing typography, colors, and table controls. Add no KPI cards, charts, severity indicators, or category pages.

Use Search, the shared Period selector, and an Admin-only Station filter. Today is the default, and From and To appear only for Custom. The Employee cell displays only the historical name. The detail dialog uses the O.R. Transaction Details layout and omits Employee, Category and Activity fields. Employee, Category and Activity remain supported API filters. Apply identical filters and authorization to the server-paginated table and complete filtered Excel export. Export columns are Date & Time, Employee, Role, Station, Category, Activity, Reference and Details, with readable old/new values where applicable. Use the green Export Excel action in the page header, explicit string cells for untrusted text, correct Unicode and exact monetary values. Exclude credentials and unnecessary metadata.

## O.7E read authorization

Admin can list, view and export all authorized audit rows. Managers can list, view and export rows only for their assigned affected Station. Deny missing assignments using the existing Station access policy. Use stored resource scope on every endpoint, including detail IDs. Actor Station alone never grants access. Global Customer/Product records, anonymous failures, multi-Station exports and privileged Station configuration remain Admin-only under the approved boundary. Keep employee-transfer activity involving multiple Stations Admin-only when a Manager would otherwise see foreign-Station details. Apply the same rule to any linked resource or export row. Accounting, Cashier, Production and Costing have no audit read access. Their authorized actions still generate events.

System → Logs is available to Admin and Manager. The list, detail and Excel endpoints share the affected-Station scope. For Manager, deny foreign Station filters and direct foreign IDs with 404, and return 409 when no Station is assigned. Exclude transfers, cross-Station actor or payload attribution, global rows, anonymous failures, and multi-Station changes from Manager queries. Accounting, Cashier, Production and Costing receive 403.

Today in Manila is the initial range. Date filters are inclusive with UTC storage boundaries and records sort newest first by event time and ID. The renderer cancels stale list and detail requests and discards state on session or scope changes. Historical option labels are drawn from authorized audit rows. Unknown event codes fall back to a generic activity with no stored payload.

The `Audit Logs` and `Changes` worksheets share a workbook-local audit-event reference. The export uses all matching rows from a consistent MySQL snapshot, with a 10,000-record limit and an explicit error for larger requests. A successful workbook records one `REPORTS / EXPORT_GENERATED` event with report identifier, scope, approved filter context, and count. Search text itself is omitted from the export audit event. The event is written after the workbook is generated and is outside that workbook's snapshot.

Retention, production privileges, integrity verification, and System Error Logs remain governed by their scheduled phases. The application has no clear-log action or automatic deletion policy.
