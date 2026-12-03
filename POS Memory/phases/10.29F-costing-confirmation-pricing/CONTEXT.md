# Phase 10.29F — Costing Production Confirmation & Pricing

Review Product requires a positive whole-number POS shortcut. Costing saves it at its assigned Station. Admin uses the Station on the Production record. POS search and the shortcut directory read that Station's assignment, and another Station may use the same number.

## Existing implementation and changes

Phase 10.29E supplied Production Entry, submitted snapshots, Station-scoped review, and an atomic confirmation path. Phase 10.29F opens the Costing queue at Pending Confirmation and shows Product readiness and current Station selling prices alongside quantity verification.

## Access and review

Costing reviews submitted and finalized records at its assigned Station. Missing Station returns 409 and foreign records return 404. Admin can filter by Station and confirm globally under the same validation. Production remains the recorder. Manager, Cashier, and Accounting have no confirmation authority.

## Product and Price decisions

Review Product reuses the Product form and existing correction and approval endpoints. Corrections affect the global Product master. Submitted units and historical snapshots are preserved. A mismatch between the submitted unit and the current master unit blocks confirmation. Pending and inactive Products also block confirmation.

Retaining a Station price requires no action. Setting or changing a price is explicit and uses the existing Price endpoint and history. Positive confirmed stock can be posted without a valid active Station Price. The confirmation dialog identifies affected Products, which remain unavailable to POS until priced.

## Verification and finalization

Enter a confirmed quantity for each line or deliberately match the reported values. Short and Over require an item note. The final dialog summarizes Match, Short, and Over counts. Confirmation atomically records results, posts positive confirmed stock, writes movements, and notifies the original recorder. Product approval and price changes are saved separately.

## Database and next phase

Phase 10.29F uses the existing schema and compatibility storage. Next is Phase 10.29G — Production Inventory Posting & POS Availability. Manual Electron verification and simultaneous MySQL confirmation testing remain pending.

Focused Laravel coverage passed with 44 tests and 401 assertions. The full suite passed with 225 tests and 1,780 assertions. Pint, TypeScript, and the Electron production build passed. Physical MySQL inspection verified Product approval fields and foreign keys, Station Price keys and index, Production Date, and both compatibility tables. The local Production table contained zero records during inspection.
