# Application errors and recovery

## Implemented and previously verified

O.6H shipped a standalone React Router fallback on the login and protected workspace routes. It displays **Application Error**, the local `Application Error.webp` mascot, a manual **Reload Page** button, and advice to check transaction history before retrying. The accepted Electron lab demonstrated the fallback and reload. This reconciliation inspected source only.

The current wildcard route redirects to the role landing. API handling already distinguishes network, timeout and HTTP failures, using contextual handling and existing authentication and validation paths. Refund recording and cash handover already have recovery paths for uncertain outcomes, with separate request identities. The current source has no shared classification layout, dedicated pages for the other seven entries, or `Retry-After` handling in the shared API client. Local artwork is not evidence of a wired page.

## Approved scope for future implementation

| Classification | Exact title | Accent | Employee-facing message | Recovery |
| --- | --- | --- | --- | --- |
| 403 | Access Denied | `#B91C1C` | You do not have permission to access this page. | Go to Home for a denied route. Keep action-level denials contextual when the page remains usable. |
| 404 | Page Not Found | `#00491E` | The page you are looking for does not exist or is no longer available. | Go to Home |
| 408 | Request Timed Out | `#B45309` | The request took too long to complete. Please try again. | Try Again for safe reads |
| 409 | Transaction Conflict | `#B45309` | The transaction information has changed. Please review it before continuing. | Review Transaction. Use an applicable business-specific message when the conflict is known. |
| 500 | Server Error | `#B91C1C` | Something went wrong on the server. Please try again or contact your administrator. | Try Again for safe reads |
| Offline | Connection Lost | `#B45309` | Unable to connect to the POS server. Please check your connection. | Reconnect |
| Application Error | Unexpected Application Error | `#B91C1C` | Something went wrong while running the application. Please reload the page to continue. | Reload Page |
| 429 | Too Many Requests | `#00491E` | Too many requests were made in a short period. Please wait before trying again. | Try Again when allowed. Honor an actual `Retry-After` header. Avoid repeated requests during the limit or claiming a server-provided wait when none was sent. |

Offline and Application Error are application classifications. Additional branded classifications require developer approval. The revised Application Error title and copy are approved for future work. The accepted O.6H screen retains its current wording.

Use a single reusable layout with code or classification, title, mascot, employee message, recovery action, and genuine diagnostic reference and timestamp when available. Use existing typography, the `#FBFBFA` background, and primary button colors `#00491E` with `#003716` hover and `#FFFFFF` text. Use approved local artwork or a local Lucide fallback. The fallback must work without the backend. Accent colors are independent of technical severity. Keep raw stacks, SQL, tokens, credentials, source paths and unrestricted exception details out of employee UI.

Keep 400 invalid requests, 401 authentication and session handling, 405 unsupported actions, 422 inline validation, and 502/503/504 generic API handling in existing employee-safe flows. Use a full page for a denied route, a missing route, unsafe render, blocked startup, or unusable page. Use contextual messages when work can continue, including conflicts, stock shortages, expired Refund previews, rate limits, temporary network failures, validation, and printer failures. Preserve employee input and transaction state wherever safe.

## Financial recovery

Checkout, MISC Checkout, Credit Payment, Void, Refund recording, Refund cash handover, and Sale Remittance can have an uncertain outcome after timeout, connection loss, crash, or server error. Use the operation’s authorized recovery path and preserve any existing idempotency protections. Generic recovery actions must never resubmit a financial mutation or repeat physical handover automatically. Where the result cannot be established, use this contextual message:

**Transaction Status Uncertain**

The application could not confirm whether the transaction was successfully recorded.

Please verify the transaction history before submitting it again.

## Scheduled phases

| Phase | Scope |
| --- | --- |
| O.7A | Audit Log Foundation |
| O.7B | Financial Transaction Audit Logging |
| O.7C | Operations Audit Logging |
| O.7D | Administrative and Authentication Logging |
| O.7E | Audit Logs UI and Authorization |
| O.7F | Audit Log Integrity and Verification |
| O.7G | Centralized Backend Error Handling, including safe defaults and response metadata |
| O.7H | Approved Custom Branded Error Pages, including the eight classifications and shared design |
| O.7I | Technical Logging Infrastructure, including genuine diagnostic references and timestamps |
| O.7J | System Error Logs UI |
| O.7K | Error Recovery and Final Verification, including safe read retry and uncertain financial outcomes |
