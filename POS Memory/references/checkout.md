# Checkout Context

Checkout locks the Station before reading its balances and revalidates Product approval, activation, stock, and the current Price. The green Refresh Items icon updates the catalog and preserves the cart.

For keyboard entry, tap F3 to select Cash and focus Pay. Enter on Pay opens Cash Received if the tender needs confirmation. Confirm Amount returns focus to Pay. Activate Pay again to submit. F4 requires Customer selection for Credit / Utang. After a successful checkout, closing Receipt Preview returns focus to Product Search. See [[references/pos-keyboard]].

## Read

- [[Architecture]] and [[Rules]]: POS checkout, payment, discount, inventory, and transaction rules
- `../../backend/app/Http/Controllers/Api/PosCheckoutController.php`
- `../../backend/app/Models/Order.php`, `OrderItem.php`, `Price.php`, and `StationItem.php`
- `../../backend/tests/Feature/PosCheckoutApiTest.php`

## Stable invariants

- Laravel is authoritative for checkout values; the renderer submits intent and cart inputs.
- The active Price matching the authenticated POS Station and Product is authoritative. Checkout rejects Station-aware stale prices, never falls back across Stations, and locks Station stock before deduction.
- Cash and Customer-linked Credit / Utang share one atomic transaction.
- Senior Discount uses the accepted server-side formula with positive whole-number Customer/Senior counts and rejects a Senior count above the total Customer count, exactly one Senior identity per discounted Order, a Subtotal cap, and persisted snapshot values.
- Orders and Order Items preserve historical values; checkout writes a negative SALE Inventory Movement with the stock deduction.
- Any validation or write failure rolls back Order, items, stock, and movements together.
- Cart quantities use at most two decimal places, and one checkout accepts at most 100 Item rows.
- Credit checkout locks the active Customer, derives outstanding payments from persisted Credit Orders and immutable Credit Payments, and rejects totals above available credit.
- Every successful Cash or Credit checkout atomically allocates an `OR#YYYYMMDD######` daily O.R Number while retaining the dash-free internal Order Number. Checkout increments the shared Manila-day counter with one upsert and reads it while holding the write lock until commit.
- Checkout is permanently Non-VAT; active Tax Configuration no longer participates.
- Admin/Cashier full and partial voids preserve the sale/O.R, require a reason, restore inventory through `VOID` movements, and follow the Phase 10.24 eligibility rules.
- Optional Item shortcuts support `shortcut*quantity`; a bare shortcut adds quantity one. F8 adds required MISC audit details to the current cart. MISC then uses the same authoritative item, price, discount, Cash/Credit, stock, inventory-movement, O.R, and receipt checkout as a regular Order, with `transaction_type = MISC`.
