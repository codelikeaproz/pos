# Database Schema — legacy field notes

O.7D reuses the existing audit table, indexes, and foreign keys. Station configuration activity carries Station entity ID and historical name without an additional deletion-restricting resource foreign key. See [[phases/10.29O.7D-administrative-authentication-audit-logging/CONTEXT|Phase 10.29O.7D]].

O.7A adds the standalone `audit_logs` table. See [[references/audit-logs|Audit Logs]] for column definitions, foreign keys, indexes and timestamp handling.

O.6G.5 adds no migrations. Expiry is signed in the preview token. Historical Refund rows, payout states and identities retain their schema. See [[phases/10.29O.6G.5-cash-refund-final-acceptance/CONTEXT|Phase 10.29O.6G.5]].

[[phases/10.29O.6G.3-simplified-cash-refund-ui-receipt/CONTEXT|Phase 10.29O.6G.3]] adds no schema or data changes. The signed preview exposes the authoritative remaining economic amount for review.

O.6G.2 adds no migration or backfill. Credit adjustment values remain historical data. New Cash Refunds record zero receivable reduction. See [[phases/10.29O.6G.2-cash-only-refund-backend/CONTEXT|Phase 10.29O.6G.2]].

O.6G.1 calls for no schema migration. Keep historical Credit amount fields, payout funding values, relationships, request identities and stock movement references. The upcoming Cash-only restriction is a new-operation backend rule. See [[phases/10.29O.6G.1-cash-only-refund-architecture/CONTEXT|Phase 10.29O.6G.1]].

## Refund foundation

| Table | Columns and constraints |
| --- | --- |
| `refunds` | ID, unique `refund_number` (19 chars), restrictive `order_id`, `station_id` and `processed_by_id`, processor role and scope snapshots, DECIMAL(12,2) `refund_amount`, `receivable_adjustment_amount`, `cash_refund_amount`, reason (500 chars), `refunded_at`, globally unique `idempotency_key` UUID, 64-character `request_fingerprint`, and `created_at`. Nonnegative components must sum to the economic adjustment. |
| `refund_items` | ID, restrictive `refund_id` and `order_item_id`, original item code/name/unit snapshots, DECIMAL(12,2) refunded and restock quantities, historical unit price, gross, allocated discount, and net amounts, and `created_at`. Unique Refund/Order Item pair. Quantity is positive, restock defaults to zero and is capped at refunded quantity, and gross less discount equals net. |
| `refund_sequences` | Manila `sequence_date` primary key and unsigned `last_number`, separate from official receipts. |

History indexes cover Order/date, Station/date, date, and processor. Refund Items use the unique parent/line index and a separate original Order Item index. MySQL uses CHECK constraints for amount and quantity invariants, with equivalent write checks via SQLite triggers. The original Order and O.R. are retained. Refund records have no ordinary application edit or delete workflow. See [[references/refunds]].

Phase 10.29O.6C.1 stores the full debt reduction in `receivable_adjustment_amount` with zero cash and restock. O.6C.2 adds `refund_payouts` with one restrictive unique `refund_id`, funding source, nullable confirmer and confirmation timestamp, nullable handover reference, globally unique nullable confirmation UUID, and creation timestamp. Four confirmation fields are populated together. The cash amount remains on the immutable Refund header, so it cannot diverge between obligation and confirmation. Existing debt-only Refunds have no payout row. See [[references/refunds]].

O.6C.3 reuses the existing `funding_source` string for `ACCOUNTING_REFUND_FUNDS`. It adds no table, migration, or data backfill. The marker does not store or guarantee a fund balance.

O.6C.4 reuses `refund_items.restock_quantity` and existing Station inventory. Positive restoration writes a `REFUND_RESTOCK` movement with `reference_type = refund_item`, the Refund Item ID as `reference_id`, and the original Order Item ID. The Station Item resolves the original Station. No schema or data migration is required.

## Production draft attribution

The original create migration defines draft attribution on `item_deliveries` with nullable `taken_over_by_id`, `taken_over_at` and `submitted_by_id`, plus `draft_revision` defaulting to zero. Actor IDs reference Users. The original `delivered_by_id` and actual `received_by_id` remain the recorder and confirmer.

[[phases/10.29O.4G-full-manager-operational-authority/CONTEXT|Phase 10.29O.4G]] supersedes the earlier O.4A–O.4F restrictions on Product creation, editing and approval, Production takeover and confirmation, global Customer Credit Limit editing, and local Production notifications. The earlier phase records describe their original behavior.


The O.4F read-only audit found 24 applied migrations in the local development ledger and 22 migration files in the repository. All current files appeared in the ledger. Two consolidated migration entries remain in that database history. A clean disposable MariaDB schema migrated from the repository. No ledger entries were changed in the development database.

Phase 10.29O.4D reuses credit_payments.order_id and recorded_by_id for Manager payments. The Order determines Station. The existing Payment Number format and immutable history apply. No migration is required.

Phase 10.29O.4C uses existing Product approval actor and Station fields, Station Price history, Production recorder and confirmer fields, and inventory movement actors. It adds no migration. Spoilage numbering explicitly preserves the stored incident timestamp during its follow-up update on MariaDB.

Phase 10.29O.2 uses existing `orders`, `order_items`, and `order_item_voids` for regular and MISC Cashier Report rows. Station and Cashier come from `orders`, and the historical item fields and price come from `order_items`. No schema change is required.

Phase 10.29O matched the development migration ledger to the checked-in migrations and inspected physical keys, prices, stock precision, Product approval and Production Date. A disposable MySQL install migrated and seeded successfully. The development schema uses the consolidated creation migrations; a separately verified in-place upgrade is required for any older data-bearing schema with drift.

The `station_item_shortcuts` table owns POS shortcuts. Each Station and Product can have one assignment. The `shortcut` column is `VARCHAR(32) NOT NULL`, with the existing unique key on `(station_id, shortcut)`. The creation migration copies legacy whole-number shortcuts for Products with existing Station Inventory rows. `items.pos_shortcut` remains a legacy migration source.

For an existing MySQL development database, use Navicat to change `station_item_shortcuts.shortcut` from unsigned integer to `VARCHAR(32) NOT NULL`. In a query on that development database, the equivalent is:

```sql
ALTER TABLE station_item_shortcuts MODIFY COLUMN shortcut VARCHAR(32) NOT NULL;
```

This converts existing values to text and retains the Station-specific indexes. Check `SHOW CREATE TABLE station_item_shortcuts` before saving dotted codes.

Phase 10.29G verified two-decimal stock and movement storage and the unique Station/Product balance in MariaDB. It uses the existing schema and rejects balances beyond DECIMAL(12,2).

Phase 10.29F reuses the existing Product approval columns, Station Price keys, and Production compatibility tables. Current prices are read for review. No Production price snapshot is stored.

The development baseline defines nullable `item_deliveries.production_date` in the original table creation migration. The original Items migration defines Product approval fields and their foreign keys. Historical rows fall back to the Manila date of `delivered_at`.

> Phase 10.29D storage decision (2026-12-03): no schema migration or destructive rename is introduced. Active `Production` and `ProductionItem` models deliberately map to legacy `item_deliveries` and `item_delivery_items`; legacy physical columns retain IDs, foreign keys, timestamps, snapshots, quantities, actors, notes, and historical `DEL-*` identifiers. Read-time compatibility maps old statuses to canonical Production states. New rows store canonical Production states and `PRD-*` numbers. New inventory movements use type `PRODUCTION` and reference type `production_item`; historical `DELIVERY` rows remain unchanged.

> Phase 10.29C.1 reconciliation (updated 2026-12-03): Product approval metadata is defined directly in `create_items_table`: `approval_status`, nullable creator/request/approver foreign keys, and `approved_at`. The temporary forward reconciliation migration was removed under the development migration policy, and MySQL was rebuilt and seeded from the consolidated migration set. Physical inspection confirmed the five expected columns, three restrictive foreign keys, Station-specific Price foreign keys and composite index, all six active roles, zero legacy Delivery users, and zero non-Admin users without a Station.

> Phase 10.29B schema decision (2026-12-02): `prices.station_id` is a required restrictive foreign key defined directly in `create_prices_table`. The active lookup index is `(station_id, item_id, is_active)`, and transactional Station/Product locking enforces one active record in supported write paths. `items.price` is nullable legacy data defined directly in `create_items_table` and is not a selling-price authority. Development schema was rebuilt from these clean table definitions.

> Phase 10.29A role decision (2026-12-02): `users.role` remains `VARCHAR(32)` and stores the active values `admin`, `manager`, `cashier`, `accounting`, `production`, and `costing`. No role or permission table is added. Development data was rebuilt with active roles directly; no Delivery-to-Production transition migration remains. Historical Delivery-domain table names remain unchanged.

> Phase 10.28G schema decision (2026-11-26): no migration is required. Existing `operational_notifications.recipient_user_id`, Delivery reference fields, read timestamp, and Delivery header/detail ownership and snapshot columns support recipient-specific notifications and role-scoped immutable history. No shared-notification pivot or second history table was added.

> Phase 10.28F schema decision (2026-11-25): no migration is required. Existing two-decimal sent/received quantities, Delivery Item snapshots, unique Station-Item balance, and movement references represent exact variance and actual-quantity posting without a variance or reconciliation table.

> Phase 10.28E schema decision (2026-11-25): no migration is needed. Existing Delivery header/detail status, quantity, note, sender/receiver, timestamp, Station balance, Inventory movement, and operational notification fields fully support locked submission and atomic receipt finalization.

> Phase 10.28D schema decision (2026-11-25): no migration is needed. Delivery uses `users.role = delivery` with optional/null `users.station_id`; sender ownership is the existing `item_deliveries.delivered_by_id`, while `item_deliveries.station_id` is the per-record target. No Delivery role, permission, ownership, or pivot table was added.

> Phase 10.28B schema decision (2026-11-24): no migration is needed. Manager Cashier management uses existing `users.role`, `users.station_id`, and `users.is_active`; deactivation preserves all historical User foreign keys and revokes tokens. No `manager_users`, `manager_cashiers`, or permission table was introduced.

> Phase 10.28A schema decision (2026-11-24): no migration is required. Manager remains a User with `users.role = manager` and one required valid `users.station_id` during create/update. The column remains nullable for roles that do not require a Station. No `managers`, Manager-Station pivot, or permission table was added.

> Phase 10.26A schema decision (2026-11-24): `privileges` and `user_privilege` remain as legacy/inert migration tables only. No active model, relation, API, resource, profile, User Management path, authorization check, factory, or seeder reads or writes them. `users.role` is the sole active authorization field.

> Phase 10.26 clean development schema (2026-11-24): the existing Item Delivery create migrations directly define status, sender/receiver notes, submitted/received timestamps, nullable receiver, `quantity_sent`, nullable `quantity_received`, and item receiver note. The temporary receiving alter migration was removed. `operational_notifications` has its own create migration. Privilege tables remain deprecated and inert.

> Phase 10.25 clean development schema (2026-11-17): MISC is stored on the existing `orders` table through `transaction_type` and three nullable audit fields. The old `misc_collections` table is removed. A clean migration creates one transaction source only; no forward alter migration is added.

> Phase 10.24 clean development schema (2026-11-16): `items.pos_shortcut` is nullable/unique. `orders` directly owns `customer_count`, `senior_count`, one nullable Senior identity (`senior_name`, `senior_id_number`), status, and full-void audit columns. No separate Senior identity table is needed. `order_item_voids` stores immutable quantity/amount/reason/actor/time rows linked to the Order and Order Item. Phase 10.25 supersedes the original standalone MISC schema. The owning create migrations contain current definitions; no Phase 10.24/10.25 alter migration remains.

> Phase 10.23H.5 schema (2026-10-26): active inventory quantity columns use `DECIMAL(12,2)` and runtime validation rejects a third fractional digit. `items.reorder_point` is defined directly in the original Items creation migration as `DECIMAL(12,2) NOT NULL DEFAULT 10.00`; the temporary forward-drop migration was removed before commit and the development database was rebuilt from the clean migration history. Historical User foreign keys remain restrictive and User deletion checks them before attempting a delete.

> Phase 10.23UI schema (2026-10-22): the original `users` creation migration defines required `sex VARCHAR(16)`. User Management validates the current values `male` and `female`; the field chooses local profile artwork and has no authorization meaning. The development database was rebuilt and seeded from the clean migration set.

> User lifecycle update (2026-10-26): `users.is_active BOOLEAN NOT NULL DEFAULT TRUE` is defined directly in the original Users creation migration and supports deactivation without deleting operational identity or orphaning history. The development database was rebuilt and seeded from the clean migration set.

> Phase 10.27 schema update (2026-11-26): the clean development migration set no longer creates `monthly_end_reports` or `monthly_end_report_items`. No active model, API, page, export, factory, seeder, or migration owns them. Existing local databases retain previously applied tables until explicitly rebuilt.

> Historical Phase 10.21 schema (superseded by Phase 10.24): `tax_settings` and nullable Order tax snapshots remain for compatibility. They are no longer active configuration; new Orders store `NON_VAT`, a null VAT rate, and final Amount Due as VAT Exempt Sales.

> Current scope decision (2026-10-09): the active schema no longer includes `consignees` or `users.consignee_id`. Consignee and Consignment Account functionality was removed after business reconciliation found no current use. The matching sections below are legacy evidence only. User and Customer records remain separate and active.

> Current implementation note (2026-09-30): The field list below is legacy discovery material, not the authoritative current schema. Refer to `backend/database/migrations` for the implemented tables. The original `create_orders_table` migration now defines nullable `cash_received` and `change_amount` for Credit Orders; `orders.customer_id` is nullable for Cash/Walk-in and references Customers. Credit checkout adds no separate Order or payment table. `station_items.quantity` remains the authoritative Station stock balance. The POS F7/F9/F10/F12 dialog follow-up adds one authenticated read endpoint and no database migration. See [[Architecture]] and [[HandOff]] for current behavior and the dated log.

<!-- withdraw table -->

withdraw_no ->int
release_by ->int
received_by ->int
date_withdrawn ->timestamp
created_at  ->datetime

<!-- withdraw_details table -->

withdraw_details_no
withdraw_no
item_id
qty


<!-- units table -->

unit_id ->int
unit_desc ->varchar(30)


<!-- station_items table -->

id ->int
itemid ->int
stationid -> int
qty > decimal



<!-- station table -->

station_id ->int
name ->varchar
location ->varchar
description ->varchar


<!-- spoilage table -->


spolaige_no ->int
item_id ->int
emp_id ->int
qty ->int
incident_date ->int
remarks ->longtext
created_at ->timestamp


<!-- receiving table -->

receiving_no ->int
receive_by -> int
date_received ->timestamp

<!-- receiving_list table -->

receiving_list_no -> int
reveiving_no -> int
pr_no ->int

<!-- receiving_list_details table -->

receiving_list_details_no ->int
receiving_list_no -> int
item_id ->int
qty -> int
price ->decimal
expiry_date ->datetime


<!-- promos table -->

promoid ->int
name ->varchar
img ->longtext
status ->bit(1,0)
date_at ->date_at


<!-- products table-->
prod_id ->int
name ->varchar
product_type_id ->int


<!-- producttype table-->
product_type_id ->int
category_name ->varhar


<!-- productcomposition table -->

pc_id ->int
prod_id ->int
item_id ->int
qty ->int
unit ->varchar



<!-- LEGACY / INERT privilege table — retired by Phase 10.26A -->

priv_no -> int
desc ->varchar [Admin, Cashier, Stock Room Incharge, Clerck, Purchaser, Collector, Baggage]

<!-- priv_assignment table -->

pa_no ->int
priv_no ->int
emp_id ->int

<!-- price table -->

price_no ->int
item_id ->int
price ->decimal
created_at ->timestamp
is_active ->int
emp_id ->int

<!-- pr table -->

pr_no ->int
created_by ->int
approved_by ->int
status ->int
pr_type ->varchar
created_at ->timestamp

<!-- pr_details table -->

prdetails_no ->int
pr_no ->int
item_id ->int
qty ->int
price ->decimal


<!-- photoads table-->

AdID ->int
title ->varchar
Description ->text
Photo ->mediumblob

<!-- payment table -->

payment_no ->int
amount ->decimal
date_paid ->timestamp
desc ->varchar
order_no ->varchar
cust_id ->int



<!-- orders table -->

order_id ->varchar  e.g format [20231016100824606]
date ->timestamp
cust_id ->int
mop ->bit
station_id ->int
is_settled ->bit
cashier ->int
remit ->timestamp
remmited_by ->int


<!-- orderdetails table -->

od_id ->int
order_id ->varchar
prod_id ->int
qty ->int
qprice ->decimal

<!-- monthlyendreport -->

monthly_end_rep_id ->int
emp_id ->int
date_created ->timestamp
month ->int
year -> int


<!-- monthlyendreportdetails table -->

mer_details_id ->int
mer_id ->int
item_id ->int
physical_count ->int
system_count ->int

<!-- items table-->

id ->int
description ->varchar
itemcode ->varchar
unitbackup  ->varchar
reorderpoint ->int
units ->varchar


<!-- itemdelivery table -->

id_id ->int
date ->timestamp
station_id ->int
emp_id ->int
received_by ->varchar


<!-- itemdeliverydetails table -->

idd_id ->->int
id_id ->int
item_id ->int
qty ->int


<!-- employee table -->

emp_id ->int
name ->varchar
email ->varchar
pwd ->varchar
station ->int
is_web ->bit

<!-- customer table -->

cust_id ->int
EmpLast ->varchar
name ->varchar
EmpMI ->varchar
Gender ->varchar
Bday ->varchar
Address ->varchar
AppCode ->int
SalaryCode ->int
FundingCode ->int
EmplCode ->int
CoMaker ->varchar
Seq ->int
credit_limit ->varchar


<!-- consigeneeproduct table -->

cp_id ->int
con_id ->int
prod_id ->int

<!-- consignees table-->

con_id ->int
name ->varchar
contact_info ->int varchar

<!-- consigment -->

consign_id ->int
date ->datetime
con_id ->int
received_by ->varchar
station_id ->int

<!-- consignmentdetails -->

cd_id ->int
consign_id ->int
prod_id ->int
qty ->int
sellingprice ->decimal
unitprice ->decimal

<!-- consignmentpayment -->

cpay_id ->int
date ->timestamp
con_id ->int
emp_id ->int
amount ->varchar

<!-- conspaymentdetails -->

cpd_id ->int
cpay_id ->int
consign_id ->int
### Historical Monthly End structures (removed from clean schema)

`monthly_end_reports` and `monthly_end_report_items` are absent from the clean development migration set. No forward drop migration was added. The following 10.22C description is historical design context only and does not describe tables created by a fresh database.

### Historical Phase 10.22C reconciliation additions

`monthly_end_report_items` includes nullable `reconciled_at`, `reconciled_by_id` → `users.id`, and `reconciliation_movement_id` → `inventory_movements.id`. A reconciled discrepancy points to one signed ADJUSTMENT movement; that movement also points back through `reference_type = monthly_end_report_item` and `reference_id = monthly_end_report_items.id`. The original System Count, Physical Count, and Item snapshots are unchanged.
# Phase 10.23A Schema

- `users.role`: `admin`, `manager`, `cashier`, `accounting`, or `delivery`.
- `customers`: `employee_number` nullable unique, `first_name`, `middle_name` nullable, `last_name`, `sex` nullable, `birth_date` nullable DATE, `address`, `credit_limit DECIMAL(12,2) DEFAULT 500.00`, `is_active`.
- `orders.or_number`: nullable unique for legacy compatibility; mandatory through checkout for every new sale. `orders.order_number` remains unique and dash-free.
- `credit_payments`: unique `payment_number`, Order FK, two-decimal amount, `paid_at`, optional description, recording User FK, timestamps. No duplicated Customer FK.
- `official_receipt_sequences`: Manila `sequence_date` primary key and locked `last_number` counter. It exists only to safely allocate one daily O.R sequence during concurrent checkout; it does not store Orders, deliveries, spoilage, or payments.

# Phase 10.24 Schema

- `items.pos_shortcut`: legacy nullable unique unsigned integer retained for backfill. Product Management writes active shortcuts to `station_item_shortcuts.shortcut`.
- `orders`: adds `status`, nullable `senior_name`, `senior_id_number`, `voided_by_id`, `voided_at`, and `void_reason`.
- `order_item_voids`: Order/Order Item FKs, two-decimal quantity and amount, reason, voiding User, void timestamp, and timestamps.
- `orders.transaction_type`: `SALE` by default or `MISC`; indexed for report separation.
- `orders.misc_reference_number`, `misc_payer_name`, `misc_description`: nullable for regular Sales. MISC checkout requires the reference and payer. Description is optional. The external reference is searchable and is not unique.
- MISC uses the existing Order Station, Cashier, Customer, payment, discount, amount, O.R, Item snapshot, and timestamp columns. There is no `misc_collections` table.
- Existing `tax_settings` and Order tax snapshots remain for history. New checkout is fixed Non-VAT and does not persist an active VAT rate.
