# Phase 10.29O.6H — Application stability and sidebar navigation

See [[HandOff#Phase 10.29O.6H — Application stability and sidebar navigation|the current handoff]] for the desktop, POS, reporting, and numbering follow-ups.

Follow-up verification passed 323 Laravel Feature tests and 46 frontend tests, plus PHP 8.3 Pint, TypeScript checking, and the Electron production build. The regression tests cover Manila midnight, Station isolation, independent Refund pagination, numbering, and distinct visible sidebar icons across the six roles.

## Profile and application recovery

The old `SidebarProfileMenu` read `user.privileges.length` in the account menu and profile details. Git history shows that both reads were already removed before this work. Current authentication returns the user’s role and Station without a `privileges` property. The phase adds regression coverage for the actual current-user contract and the profile trigger.

The adjoining header had a separate unguarded notification-list path. A successful HTTP response with pagination but missing or invalid `data` was accepted by the typed adapter and reached the header’s array rendering. The adapter now rejects invalid envelopes and entries, normalizes supported optional row fields, and distinguishes loading, empty, and unavailable notification states in the header and notification history. Scope changes remount the header and sidebar. Session restoration checks the original token before accepting a result, and a stale notification read cannot refresh a replacement session.

Both login and workspace routes use a standalone React Router Application Error fallback. It uses the supplied `Application Error.webp` mascot, existing typography and green button, and a manual Reload Page action. The screen does not expose an exception, stack or invented diagnostic reference. Reload does not submit any transaction. Verify authorized transaction history before retrying an uncertain Checkout, Refund, Credit Payment or Sale Remittance. Unsaved work can be lost and physical cash handover must be reconciled separately.

## Sidebar hierarchy and access

Dashboard and POS remain standalone where they were already visible. Accounting’s Dashboard keeps its distinct route. Operations contains Product Management, Station Inventory, Price, Production, and Spoilage. Transactions contains Credit Monitoring, O.R. Transactions, MISC Orders, and Sale Remittance. Reports uses Sales, Reading, and Cashier as sidebar labels and keeps the report URLs and page titles. Management contains Customer Management, User Management, and Station Management. See [[references/role-workspaces|Role workspaces]] for the current icon choices.

| Role | Standalone | Operations | Transactions | Reports | Management |
| --- | --- | --- | --- | --- | --- |
| Admin | Dashboard, POS | All five | All four | Sales, Reading, Cashier | Customer, User, Station |
| Manager | Dashboard, POS | All five | All four | Sales, Reading, Cashier | Customer, User |
| Accounting | Dashboard | — | All four | Sales, Cashier | Customer |
| Cashier | Cashier Home opens POS | — | — | — | — |
| Production | — | Product Requests, Production | — | — | — |
| Costing | — | Product Management, Price, Production | — | Reading, Cashier | — |

Notifications remain in the header and at their existing direct route. Cashier Home and Transaction History remain directly available to their existing authorized roles. Accounting Dashboard remains directly accessible to Admin through its existing route. System is defined as a reusable group with no entries and stays hidden. Station and API authorization still use the existing boundaries.

`SidebarGroup` uses a native button and links. Each group controls its own state. Navigating to a child opens its group while users can collapse an active group and keep others open. Going into POS hides the sidebar while keeping its state for the current workspace. Changing role, Station, or authenticated session resets that state. The active child uses a solid CMU green treatment and its parent a soft green tint. Child links use indentation and a distinct module icon. Grid rows expand from `0fr` to `1fr` over 220 ms, chevrons rotate over 180 ms, collapsed content is inert, and reduced motion disables the transitions. Desktop sidebar width and header profile placement stay in use. The narrow layout uses bounded vertical scrolling.

## Verification

All 46 frontend tests passed, including the Electron IPC suites. TypeScript, the Electron production build and `git diff --check` passed. Graphify rebuilt 3,949 nodes and 9,851 edges. Backend runtime and contracts did not change, so the phase did not rerun SQLite or MySQL regression suites.

The isolated Electron build matched all six role sidebars, with 17 Admin, 16 Manager, eight Accounting, two Production and five Costing links. Cashier Home retained the separate POS entry. Native checks covered active parents and links, direct routes, manual collapse, independent group expansion, state when returning from POS, profile access, logout, and account change. Enter and Space toggled groups, Tab skipped collapsed children, and the reduced-motion preference removed both transitions. The 1024 × 640 navigation scrolled vertically without horizontal overflow. Additional screenshots were captured at 1366 × 768 and 1920 × 1080.

Timed Electron frame measurements recorded 13 intermediate heights in each direction for the 220 ms transition. A short recording contains 128 live Electron frames. Controlled missing, loading, empty, populated, and failed notification cases stayed in the workspace. A separate controlled render failure showed the branded error without stack details, and Reload Page restored the dashboard. See the [native Electron evidence index](<C:/Users/User/Documents/Codex/pos-o6g42-ui-verification/g5-acceptance-8247bb00/o6h-5b8fa437/evidence.md>).

## Changed frontend files

- `AppSidebar.tsx`, `SidebarGroup.tsx`, `app-sidebar.css`, `AppShell.tsx`, and `navigation.ts` provide the groups, styling, and state. `sidebarIcons.ts` defines animated Jiggicons for navigation, and `uiIcons.ts` provides shared Lucide icons for interface controls.
- `AppHeader.tsx`, `NotificationsPage.tsx`, `notificationService.ts`, `notification.ts`, and `AuthContext.tsx` handle the notification contract and stale session results.
- `ApplicationError.tsx`, `application-error.css`, and `routes/index.tsx` add the branded route fallback.
- `workspace-access.test.mjs` covers role parity, the current profile contract, notification validation, session isolation and fallback markup.

## Manual acceptance

The new Electron lab uses a disposable SQLite copy on loopback port 8831. The backend returned HTTP 200, and the interactive window was reopened for developer testing. The prior Refund lab files were preserved. Use the established lab accounts listed in the [Refund lab guide](../10.29O.6G.5-cash-refund-final-acceptance/manual-acceptance.md). Sign in, compare the group hierarchy with the role matrix, then open multiple groups together and check that profile and notifications are available for the intended roles.

The developer accepted Phase 10.29O.6H and reported no regressions. Phase 10.29O.7A — Audit Log Foundation is next. System Error Logs, the remaining HTTP error pages, BIR changes, operational Refund activation, and deployment remain deferred.
