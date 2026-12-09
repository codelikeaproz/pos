# Production Notifications

## Current Manager policy

[[phases/10.29O.4G-full-manager-operational-authority/CONTEXT|Phase 10.29O.4G]] supersedes the earlier O.4A–O.4F restrictions on Product creation, editing and approval, Production takeover and confirmation, global Customer Credit Limit editing, and local Production notifications. The earlier phase records describe their original behavior.


- `PRODUCTION_SUBMITTED` goes to active Costing users and Managers at the recorded Station. Submission still succeeds when those recipients are unavailable, with a warning that Admin can review.
- `PRODUCTION_CONFIRMED` and `PRODUCTION_CONFIRMED_WITH_VARIANCE` go only to the persisted recorder, including a Manager who recorded Production. The variance event identifies a successful confirmation with discrepancies.
- Events are created in the existing locked transactions. A failed or repeated transition cannot add a successful-event notice. Product approval and Price changes remain independent.
- The bell refreshes on route changes, on open, after read actions, and every 30 seconds. Account, role, or Station changes remount the workspace. Polls are canceled on cleanup. The badge caps at 99+ while the API returns the actual unread count.
- Individual and bulk read actions only change the recipient's `read_at`. The API sorts newest first with ID as the tie-breaker. Unavailable links are masked on read without editing historical text or ownership in storage.
- Links open current authorized Production detail. Production sees its own records at its assigned Station. Costing sees submitted and finalized records there. Manager sees eligible drafts and Production history at the assigned Station. Admin has global history. Finalized snapshots are read-only.
- Historical Delivery notifications and IDs are preserved. Linked legacy statuses are translated by the Production model. The existing notification table supports the phase without a schema change.
