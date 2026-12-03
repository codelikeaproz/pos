# Phase 10.29G — Production Inventory Posting & POS Availability

## Status and baseline

Implemented. The existing Production workflow already handled exact variance, approval and unit validation, atomic confirmation, and Station Price scoping. This phase aligned lock ordering, added an explicit balance overflow check, rejected invalid nonpositive active Prices at POS, and added Refresh Items.

## Inventory and checkout

StationItem holds the authoritative physical balance. Confirmation adds exact hundredths of the verified quantity and creates one PRODUCTION movement per positive line. A zero line creates neither a new balance nor a movement. Confirmation and its notification roll back with stock and movements. Approval and Price saves use separate transactions. Legacy storage, Delivery history, and Order snapshots are preserved.

POS checkout independently verifies approved and active Product status, sufficient Station stock, and exactly one positive active Station Price. Priced zero stock may appear as Out of Stock. Approved unpriced stock remains in inventory and becomes sellable when a valid Station Price is set. Refresh Items preserves the open cart and checkout still checks stale prices.

## Database and concurrency

The existing Station/Product unique key protects first-balance creation. Production takes an exclusive Station lock. Checkout and spoilage take a shared Station lock before locking balances and Products. Production confirmation guards its state under a Production row lock.

An isolated MariaDB 10.4.32 probe used independent PHP workers and verified two simultaneous InnoDB lock waits in every scenario. Same Production returned 200/409 with one posting and one notice. Separate confirmations produced 17.00 in an existing balance and 12.00 in a single newly created balance. Concurrent confirmation and checkout returned 200/201 with 22.00 remaining and the corresponding PRODUCTION and SALE movements. The probe removes its isolated schema.

Physical schema and migration ledger checks passed. The development audit found zero stock rows, Production records or movements, and zero anomalies in the requested checks. No development rows were repaired and no migration was needed.

## Verification and next phase

Focused Laravel coverage passed with 59 tests and 560 assertions. The full suite passed with 228 tests and 1,814 assertions. Pint, TypeScript, the Electron production build, and git diff checks passed. Graphify rebuilt with 2,732 nodes, 6,656 edges, and 169 communities. Manual Electron walkthrough remains pending. Next is Phase 10.29H — Production Notifications & History.
