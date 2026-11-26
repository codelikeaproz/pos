# Phase 10.28G — Delivery Notifications & History

## Status

Implemented; automated verification passed. Manual Electron role walkthrough remains pending.

## Goal

Close the Delivery operational loop using the existing notification and Delivery history architecture without changing the state machine or inventory posting rules.

## Existing implementation found

`operational_notifications` already stored one recipient per row, recipient-scoped listing/unread counts, idempotent mark-read, and Delivery reference metadata. Submission already selected active Managers at the target Station; receipt already notified the persisted original sender inside the receipt transaction. Item Delivery already had role-scoped lists/details, search, filters, pagination, friendly status labels, and immutable finalized records.

## Submission notification

`DRAFT → PENDING_RECEIPT` creates one notification for each active `manager` whose `station_id` equals the frozen Delivery Station. Inactive and foreign Managers, Cashier, Accounting, Delivery, and Admin are not automatic recipients. A valid submission with no active Manager succeeds and creates zero notification rows. The locked one-way transition prevents duplicate rows.

## Receipt notification

Successful receipt creates one `DELIVERY_RECEIVED` row for `item_deliveries.delivered_by_id`. The message includes Delivery number, Station, and whether receipt had variance. Creation remains inside the atomic receipt transaction; rejected/rolled-back or repeated receipt does not notify or repeat inventory effects.

## Notification security

List, unread count, and mark-read begin with the authenticated recipient. A user cannot mark another recipient's row read, and repeating mark-read preserves the original timestamp. Notification actions carry only the Delivery reference and still pass normal Delivery detail authorization. No generic create/delete/mark-all API was added.

Manager and Delivery access Notifications from a navbar bell instead of a sidebar module. The bell shows the current recipient-specific unread count and opens a compact dialog with the five latest records. Each record separately shows Read/Unread and the live Delivery state: Pending Receipt, Received, or Received with Variance. View marks the selected notification read and opens its authorized Delivery; View All Notifications retains the full-width paginated history page.

## Delivery history

- Delivery: only records where `delivered_by_id` is the authenticated user, including own Drafts.
- Manager: only non-Draft records targeting the authenticated assigned Station. Unsubmitted Drafts are sender-private.
- Admin: global history with the existing Station/status/date filters.
- Cashier and Accounting: denied by route authorization.

Authorization scope is established before search, filters, ordering, totals, and pagination, so manipulated Station/search values cannot broaden results.

## Finalized detail

Read-only detail now presents target Station, sender, status, submitted timestamp, receiver, received timestamp, sender note, overall receiver note, Item Code/name/unit snapshots, sent and actual received quantities, signed `received - sent` variance, SHORT/MATCH/OVER result, and Item receiver note. Explicit zero received remains visible as recorded data.

The Pending Receipt table gives Receiver Note the largest column share and keeps Quantity Received narrower so notes remain usable without horizontal crowding.

## Cancelled cleanup

No active Delivery `CANCELLED` status, filter, badge, API validation, resource, or test remains. Unrelated receipt-print cancellation and free-text POS void reasons are intentionally unchanged.

## Role regression

Admin remains global; Manager remains assigned-Station receiver; Delivery remains global sender-only; Cashier and Accounting retain no Delivery/notification access. `users.role` remains the authorization authority.

## Database decision

No schema change. Existing `operational_notifications`, `item_deliveries`, and `item_delivery_items` fields are sufficient.

## Test results

- Focused Delivery/Manager/notification suite: 31 tests, 331 assertions passed.
- Full Laravel suite: 220 tests, 1,890 assertions passed.
- Frontend TypeScript, Electron production build, Pint, migration status, and `git diff --check` passed.

## Manual verification

Pending native Electron walkthrough for sender submit, target Manager notification/receipt, sender receipt notification, multiple Managers, unread state, and finalized detail.

## Known gaps

No real-time push/badge polling was introduced; notifications update through the existing page refresh/navigation architecture. Notification deletion, cancellation/reversal, export, and audit-log expansion remain out of scope.

## Next phase

Phase 10.28H — Manager + Delivery End-to-End Verification.
