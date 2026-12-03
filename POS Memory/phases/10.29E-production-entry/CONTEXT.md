# Phase 10.29E — Production Entry

Production users enter Item Code, Item Name, and Unit when creating or editing a Product request. Admin and Costing manage POS shortcuts.

Product Requests and the draft picker both show active approved Products, including those created by Costing or Admin. Production can use these Products in drafts. Only the recorder's own legacy Pending requests at their assigned Station are editable by Production.

The Phase 10.29D draft, submission, and confirmation workflow remains the foundation.

Production users work with their own records at their assigned Station. The page provides New Production, status/date filters, and search by Production number or Product name/code. Drafts can be edited and submitted. Submitted records are read-only for the recorder.

Production Date defaults to Manila today and accepts past dates. The original compatibility-table migration defines the nullable Production Date. Legacy records display their recorded Manila date.

Active approved Products are available through search. New Products created by Production are immediately eligible for drafts without a separate approval action. Inline creation adds the Product and its unit with quantity blank for the recorder to enter. Costing confirms quantities after submission. Existing Pending Products retain their legacy approval workflow. Production Entry does not create or change a Price.

Reported quantities must be positive with no more than two decimals. Duplicate Products are rejected. Draft saves and submission do not post stock.

Manual Electron walkthrough remains pending. Next phase is 10.29F — Costing Production Confirmation & Pricing.
