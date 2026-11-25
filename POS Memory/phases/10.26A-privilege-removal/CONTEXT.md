# Phase 10.26A — Remove Privilege and Privilege Assignment

**STATUS: IMPLEMENTED — AUTOMATED VERIFICATION PASSED**

## Goal

Retire Privilege and Privilege Assignment as active application concepts while preserving fixed role authorization.

## Removed UI

- No Privilege or Privilege Assignment sidebar entries, routes, pages, forms, selectors, types, or API client functions remain.
- User Management and My Profile expose System Role and Station without Privilege fields.
- Unused Privilege icons and profile styling are removed.

## Removed API and authorization dependencies

- No Privilege routes, controllers, requests, resources, policies, middleware, models, or User relations remain.
- Authentication and User resources do not return Privilege data.
- Factories and seeders do not create Privilege rows or assignments.
- `users.role` is the sole active authorization authority. Existing Station scope remains unchanged.

## Legacy database decision

The committed `privileges` and `user_privilege` migrations remain unchanged for historical compatibility. Their tables are inert: active code never reads or writes them. No new migration is added.

## Current roles

The current repository already implements Admin, Manager, Cashier, Accounting, and Delivery. Phase 10.26A does not add or alter those roles; it only removes obsolete Privilege remnants.

## Verification

- Focused Auth, User Management, and Accounting authorization: 40 tests / 218 assertions passed.
- Complete Laravel suite: 181 tests / 1,529 assertions passed.
- Pint, TypeScript checking, Electron production build, runtime-reference search, and `git diff --check` passed.
- Migration status confirms both retained legacy Privilege migrations remain applied; no schema or seed change was required.
- Graphify refreshed to 2,374 nodes, 5,890 edges, and 155 communities.
- Manual Electron role/sidebar and direct-old-URL checks remain for stakeholder confirmation.

## Next

The original roadmap named Phase 10.26B as Manager Role and Station Scope. That work and the later Delivery subphases are already complete in the current repository; do not reimplement them. Future configurable RBAC remains deferred.
