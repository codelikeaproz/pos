# Pricing Reference

Approved selling price is Station-specific. Product identity remains global, inventory is `station_items`, and Price authority is the active `prices` record matching both `station_id` and `item_id`.

Phase 10.29C adds a separate approval gate. Price Item options and creation require an Approved, Active Product. A Production-created Pending Product remains unsellable even if it already has stock and a historical active Station Price. Costing approval does not itself create a Price.

Admin may manage any explicit Station. Costing is restricted server-side to `users.station_id`; manipulated Station inputs do not broaden access. Manager, Cashier, Accounting, and Production cannot manage Prices.

POS and checkout require exactly one active own-Station Price. Missing or conflicting Prices make the Product unsellable at that Station, with no fallback. Checkout compares the displayed amount to the same Station's current active Price and snapshots the accepted amount in `order_items.unit_price`. Reports use Order snapshots, never current Prices.

The development schema defines `prices.station_id` directly in the original Prices table migration. Development data was intentionally rebuilt, so no legacy global-Price conversion migration remains.
