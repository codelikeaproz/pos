# Production Notifications

- `PRODUCTION_SUBMITTED` goes to each active Costing user at the recorded Station. If none are assigned, submission still succeeds, the recorder receives a warning, and Admin can review the pending record.
- `PRODUCTION_CONFIRMED` and `PRODUCTION_CONFIRMED_WITH_VARIANCE` go only to the persisted recorder. The variance event identifies a successful confirmation with discrepancies.
- Events are created in the existing locked transactions. A failed or repeated transition cannot add a successful-event notice. Product approval and Price changes remain independent.
- The bell refreshes on route changes, on open, after read actions, and every 30 seconds. Account, role, or Station changes remount the workspace. Polls are canceled on cleanup. The badge caps at 99+ while the API returns the actual unread count.
- Individual and bulk read actions only change the recipient's `read_at`. The API sorts newest first with ID as the tie-breaker. Unavailable links are masked on read without editing historical text or ownership in storage.
- Links open current Production detail. Production sees its own records at its assigned Station. Costing sees submitted and finalized records at its assigned Station. Admin has global history. Finalized snapshots remain read-only.
- Historical Delivery notifications and IDs are preserved. Linked legacy statuses are translated by the Production model. The existing notification table supports the phase without a schema change.
