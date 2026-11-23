# Tax Context

## Read

- [[Architecture]] and [[Rules]]: Phase 10.21 tax rules
- [[phases/10.21-tax/Phase 10.21 Tax Context|Phase 10.21 context]]
- Current Tax Setting, checkout, Order resource, receipt, printing, and tests

## Stable invariants

- Current business status is permanently `NON_VAT`; there is no active Tax Configuration API or page.
- The legacy `tax_settings` row and nullable Order snapshots are retained only for historical compatibility.
- Every new Order persists `NON_VAT`, no VAT rate, and authoritative final Amount Due as `VAT Exempt Sales (X)`, including Senior-discounted Orders.
- VAT Registered operation, charging/extraction, product tax classes, mixed classes, and VAT/BIR reporting are outside approved behavior.
