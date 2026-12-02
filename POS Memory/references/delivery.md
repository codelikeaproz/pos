# Historical Delivery Workflow Reference

> Superseded for active behavior by [[references/production|Production Workflow]] in Phase 10.29D. This file preserves the historically accurate Phase 10.28 Delivery design and must not be used as current business authority.

Use this reference only when interpreting historical Delivery records or Phase 10.28 implementation evidence. See [[phases/10.28D-delivery-role-access/CONTEXT|Phase 10.28D]] for former access boundaries, [[phases/10.28E-delivery-send-receive/CONTEXT|Phase 10.28E]] for the hardened send/receive implementation, and [[phases/10.28G-delivery-notifications-history/CONTEXT|Phase 10.28G]] for historical notification and history authority.

- Canonical lifecycle: `DRAFT → PENDING_RECEIPT → RECEIVED | RECEIVED_WITH_VARIANCE`.
- Delivery users are sender-only, need no assigned User Station, and are scoped by `item_deliveries.delivered_by_id`.
- Draft creation/editing and submission never change inventory.
- Submission freezes target Station, Item lines, and sent quantities after locked server revalidation.
- Only Admin or the target-Station Manager may confirm receipt.
- Receipt posts actual `quantity_received` to `station_items.quantity` and writes matching positive DELIVERY movements atomically.
- Exact receipt finalizes as Received; any quantity difference, including explicit zero, finalizes as Received with Variance.
- Finalized Deliveries are immutable; duplicate submission or receipt cannot repeat side effects.
- Cancellation, rejection, reversal, and Delivery export are deferred.
- Variance is `quantity_received - quantity_sent`, using exact hundredths: negative SHORT, zero MATCH, positive OVER.
- SHORT/OVER require meaningful Item-level receiver notes; an overall note does not replace them.
- Zero received is valid SHORT when sent is positive and creates no stock increase or zero movement.
- Submission notifies each active Manager assigned to the target Station; receipt notifies the original sender inside the successful receipt transaction.
- Notifications, unread counts, and mark-read are always scoped to `recipient_user_id`.
- Delivery history is sender-owned; Manager history is assigned-Station-owned and excludes unsubmitted Drafts; Admin history is global.
