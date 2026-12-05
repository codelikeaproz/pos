# Phase 10.29N — Navigation & Role UX Reconciliation

## Status and goal

Reconcile navigation, role landings, and Station context against the established Laravel permissions. The [[references/role-workspaces|role access inventory]] lists all six roles, the active module routes and API actions, and the difference between sidebar, shortcut, and direct access.

## Existing behavior verified

- Admin lands on Dashboard with global administration and Station-specific operational controls. Manager lands on Dashboard with its assigned Station, Manager-scoped operations, and Cashier Management. Manager Credit Monitoring presents history without payment entry. Manager Station Inventory is read-only.
- Cashier lands on Cashier Home and enters POS from the home screen. F11 remains an in-POS Cashier Report with its print button hidden for Cashier. Standalone reporting is available to its established roles.
- Accounting lands on Accounting Dashboard. Financial queries, details, payments, remittance, and export remain Station-scoped. Shared Customer profiles and global credit limits retain existing authority.
- Production opens Production and can use draft, submit, own-record history, notification, and Product creation workflows. It cannot approve Products, set prices, or confirm Production.
- Costing opens Product Management per the explicit landing decision. Its Production page starts at Pending Confirmation. It can use Price, Daily Reading, Cashier Report, and Production notifications at the assigned Station.
- Admin can select authorized Station context where applicable. Daily Reading requires one Station, and its range presets and print snapshot remain Manila-based. Cashier Report retains historical item values, role-appropriate Station and Cashier filters, and existing print behavior.
- POS shortcuts are registered in the POS page and cleaned up on unmount. Current shortcuts include Ctrl+D, Alt+Z, F6–F12 and Esc. Notification links open the existing Production detail using the `production` query parameter. Backend tests cover recipient isolation and unavailable links.
- The shared sidebar omits empty groups. Active operational terminology is Production and Product. Legacy Delivery names in physical models/columns, old notification entity types, historical `DEL-*` identifiers, and inventory movement records serve compatibility. Delivery role, Privilege Assignment, and Monthly End are absent from active navigation.

## Defects and fixes

1. Sidebar and route guards maintained separate role lists. Route guards now read the same workspace metadata, with an explicit sidebar-only visibility distinction for Admin access to Accounting Dashboard. Unauthorized POS URLs redirect directly to the role's own landing. Protected layout matching recognizes trailing slashes.
2. A missing Station could lead to page-specific failures or misleading empty data. The protected shell shows an assignment message before mounting operational pages. Profile and logout remain available.
3. An old HTTP 401 could clear whatever token happened to be current when it returned. Requests invalidate only the token they sent. Old profile responses are ignored, and superseded exports are discarded before download. The existing workspace key remounts the shell and its page, dialog, cart, and notification state when identity, role or Station changes.
4. The Production Product Requests description implied all new Products require approval, and Product Management still used Add Item. The copy now reflects adding Products for Production; backend Product approval and eligibility rules remain authoritative.

## Database and financial verification

This phase changes renderer navigation and session handling. Laravel permissions, policy, schema, checkout, payment, remittance, and transaction locking remain as verified in Phase 10.29M and the subsequent Senior count validation. The existing MySQL concurrency evidence applies to the unchanged write paths.

## Manual verification and next phase

Automated route matrix and session race coverage complement existing Laravel authorization, Station, Production, Price, reporting, and finance tests. The six-role Electron walkthrough, desktop window sizing, live account switching and hardware printing remain pending. Phase 10.29O — End-to-End Verification is next.

The Laravel Feature suite passed 246 tests with 2,170 assertions. Pint and all 11 frontend tests passed. Graphify refreshed to 2,199 nodes, 6,160 edges, and 137 communities.
