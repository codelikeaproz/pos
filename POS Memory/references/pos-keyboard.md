# POS Keyboard Shortcuts

The POS masthead uses the assigned Station name as its heading and shows the signed-in user's role and name. Available Items shows Name, Item Code, and Unit Price. Stock quantities remain in F12 Station Inventory and the Product Shortcut Directory. Stock still controls row availability and keyboard selection.

POS and dialogs opened within it use 16 px main text and inputs, 14 px labels and table headings, 20 px section and dialog titles, 24 px Total and Change amounts, and 13 px footer shortcuts. Dense tables and the shortcut strip scroll when necessary. Standard workspaces and printed receipts keep their existing typography.

POS footer shortcuts sit edge to edge within their group, with a gap between the group and the clock and Exit POS. Hover and keyboard focus fill the button's full height, and keyboard focus adds an inset outline.

POS opens with Product Search focused. Tab moves from Search to Available Items, Current Order, Mode of Payment, and Pay or Submit Credit. Shift+Tab reverses that order. Empty lists and disabled Pay are skipped. Footer actions follow the primary controls.

| Control | Keyboard behavior |
| --- | --- |
| Product Search | Enter submits a name, Item Code, shortcut, or `shortcut*quantity`. Shortcuts are exact Station-scoped codes such as `1`, `1.1`, and `1.1.2`. A bare code adds one unit. `1.1.2*2.5` adds 2.5 units. Down Arrow moves to the available row. Up Arrow reaches Refresh Items. |
| Available Items | Up/Down moves through visible rows with stock. Enter adds one unit. Page Up/Down changes the result page. |
| Current Order | Up/Down selects a cart row. Enter opens quantity editing. Right Arrow focuses the row's Remove button, and Left Arrow on Remove returns to the row. |
| Mode of Payment | Arrow keys move between Cash and Credit / Utang. Enter or Space activates the focused control. |
| Pay / Submit Credit | Enter or Space activates the current payment action when enabled. |
| F3 | Selects Cash and focuses Pay if available. Pay prompts for sufficient tender when needed. Confirm Amount returns to Pay for a separate submit. |
| F4 | Opens Customer Search if needed or focuses Submit Credit when a Customer is already selected. Down Arrow enters the Customer list. Enter or Space chooses an entry, then Select confirms it. |
| Ctrl+D | Opens the Senior Discount dialog. |
| Alt+Z | Opens the Product Shortcut Directory at its search field. Use Up/Down and Enter to add an eligible product and return to POS Search. |
| F6 / F7 / F8 | Opens O.R. Transactions, Station Transactions, or MISC. In F6, O.R. Number, Order Number, and Amount size to their contents and stay on one line. The table scrolls horizontally when needed. |
| F9 | Opens the picker at the current or first cart row. Enter opens the selected quantity input with its text selected. A valid save focuses Pay. Escape returns from the editor to the picker, then to the previous POS control. |
| F10 / F11 / F12 | Starts a New Order, opens Cashier Report, or opens Station Inventory. New Order retains its existing confirmation when the cart has items. |
| Escape | Closes the topmost dialog. Without a dialog, invokes Exit POS. |

See [[references/checkout|Checkout]] for validation and [[phases/10.29O.1-pos-keyboard-navigation/CONTEXT|Phase 10.29O.1]] for verification.
