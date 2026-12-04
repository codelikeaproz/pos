# Phase 10.29H — Production Notifications & History

## Status and goal

Implemented in the working tree. Production can submit to Costing, receive the confirmation outcome, and review authorized history using the existing notification bell and Production detail.

## Architecture and behavior

The baseline already wrote submission and confirmation notices inside locked Production transactions. This phase adds a distinct variance event, a warning when no active same-Station Costing recipient exists, recipient-only mark-all, and authorized metadata on list responses. See [[references/notifications]] for events, authorization, read state, refresh, session isolation, and legacy compatibility.

Confirmation retains the persisted recorder as recipient when that account moves or becomes inactive. Current authorization controls what the account can see. Missing or inaccessible Production references remain stored and render an unavailable notice.

History retains Production Date, status, Product/number/recorder search, and Admin Station filtering. Links fetch current detail rather than trusting the notification's event status. Finalized details retain quantity snapshots and show signed variance with its snapshot unit.

## Database and verification

No migration or data rewrite. The existing state locks and inventory transaction were preserved. Phase 10.29G previously exercised simultaneous confirmation on isolated MariaDB. Phase 10.29H adds sequential notification regressions and does not repeat that concurrency probe.

Manual Electron walkthrough remains pending. Next is Phase 10.29I — Daily Reading.

Focused Production tests passed with 17 tests and 206 assertions. The full Laravel Feature suite passed with 233 tests and 1,912 assertions. Pint, TypeScript, and the Electron production build passed. MariaDB migration status reported all migrations applied.
