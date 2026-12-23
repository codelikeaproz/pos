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

Login, failed login, logout, print request, and export generation have their own lifecycle semantics. A failed login is anonymous and distinct from success. A print request only records dispatch intent. O.7B adds financial recording for checkout, Credit payments, ordinary Voids, Refunds, cash handover and remittance. See [[../phases/10.29O.7B-financial-transaction-audit-logging/CONTEXT|O.7B coverage and payloads]]. O.7C records Product, Price, Production, independent adjustment, and Spoilage mutations. Approved Production and Spoilage arrays store at most 100 typed lines per snapshot. Administrative integrations remain scheduled for O.7D.

## Integrity, access and governance

Model instances reject normal updates, increments and deletes, including quiet operations. This is application-level protection. Bulk query-builder writes, raw SQL and privileged database users can bypass it.

O.7E will implement Admin global visibility and Manager visibility by authorized **resource** Station. Global shared records need an explicit policy before they are visible to Managers. Accounting, Cashier, Production, and Costing have no dedicated Audit Logs page. Authorized actions can generate audit events regardless of read access.

Retention duration, database privilege hardening, and treatment of global events remain governance decisions. No clear-log action, automatic deletion, read API or UI is part of the foundation.
