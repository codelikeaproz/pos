import { useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { Modal } from '../components/feedback/Modal'
import { useToast } from '../components/feedback/Toast'
import { Button } from '../components/ui/Button'
import { Input } from '../components/ui/Input'
import { Label } from '../components/ui/Label'
import logo from '../assets/cmuhomestaylogo.webp'
import { useAuth } from '../features/auth/AuthContext'
import { roleLabel } from '../types/auth'
import { parsePosShortcutCommand } from '../lib/posShortcut'
import { CurrentOrderTable } from '../features/pos/CurrentOrderTable'
import { CashReceivedDialog } from '../features/pos/CashReceivedDialog'
import { CustomerSelector } from '../features/pos/CustomerSelector'
import { PaymentPanel } from '../features/pos/PaymentPanel'
import { PaymentReceipt } from '../features/pos/PaymentReceipt'
import { MiscCollectionDialog } from '../features/pos/MiscCollectionDialog'
import { PosItemSearch } from '../features/pos/PosItemSearch'
import { PosShortcutDirectory } from '../features/pos/PosShortcutDirectory'
import { PosStationInventoryDialog } from '../features/pos/PosStationInventoryDialog'
import { PosTransactionsDialog } from '../features/pos/PosTransactionsDialog'
import { blocksPosActivation } from '../features/pos/posKeyboard'
import { usePosRows } from '../features/pos/usePosRows'
import { SeniorDiscountDialog } from '../features/pos/SeniorDiscountDialog'
import { CashierReportDialog } from '../features/reports/CashierReportDialog'
import { AppIcons, iconSize, iconStroke } from '../lib/uiIcons'
import { cartTotalCents, formatPesoCents, formatPosQuantity, formatQuantity, moneyToCents, normalizeQuantity, quantityToHundredths, seniorDiscountCents, validateCartQuantity, validateManualQuantity } from '../lib/posCalculations'
import { getAuthToken } from '../services/authToken'
import { ApiError, getUserFacingApiMessage } from '../services/apiClient'
import { checkoutOrder, loadPosItems, loadPosShortcuts } from '../services/posService'
import type { CartItem, CheckoutOrder, MiscOrderDetails, PosItem, PosItemList, SeniorDiscount } from '../types/pos'
import type { PosCustomer } from '../types/customer'
import './orders-page.css'
import '../features/pos/header-actions.css'

const EMPTY_LIST: PosItemList = { items: [], station: { id: 0, name: '' }, currentPage: 1, lastPage: 1, total: 0 }

export function OrdersPage() {
  const navigate = useNavigate()
  const { currentUser } = useAuth()
  const { showToast } = useToast()
  const [list, setList] = useState(EMPTY_LIST)
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [cart, setCart] = useState<CartItem[]>([])
  const [activeCartItem, setActiveCartItem] = useState<number>()
  const [activePickerItem, setActivePickerItem] = useState<number>()
  const [editing, setEditing] = useState<CartItem | null>(null)
  const [quantityPickerOpen, setQuantityPickerOpen] = useState(false)
  const [quantityInput, setQuantityInput] = useState('')
  const [quantityError, setQuantityError] = useState<string | null>(null)
  const quantityInputRef = useRef<HTMLInputElement>(null)
  const pickerFocusRef = useRef<HTMLButtonElement>(null)
  const searchRef = useRef<HTMLInputElement>(null)
  const refreshRef = useRef<HTMLButtonElement>(null)
  const payRef = useRef<HTMLButtonElement>(null)
  const [newOrderOpen, setNewOrderOpen] = useState(false)
  const [exitOpen, setExitOpen] = useState(false)
  const [transactionsOpen, setTransactionsOpen] = useState(false)
  const [orTransactionsOpen, setOrTransactionsOpen] = useState(false)
  const [discountDialogOpen, setDiscountDialogOpen] = useState(false)
  const [seniorDiscount, setSeniorDiscount] = useState<SeniorDiscount | null>(null)
  const [stationInventoryOpen, setStationInventoryOpen] = useState(false)
  const [shortcutDirectoryOpen, setShortcutDirectoryOpen] = useState(false)
  const [miscCollectionOpen, setMiscCollectionOpen] = useState(false)
  const [miscDetails, setMiscDetails] = useState<MiscOrderDetails | null>(null)
  const [cashierReportOpen, setCashierReportOpen] = useState(false)
  const [cashReceived, setCashReceived] = useState('')
  const [cashDialogOpen, setCashDialogOpen] = useState(false)
  const [paymentMethod, setPaymentMethod] = useState<'cash' | 'credit'>('cash')
  const [selectedCustomer, setSelectedCustomer] = useState<PosCustomer | null>(null)
  const [customerSelectorOpen, setCustomerSelectorOpen] = useState(false)
  const [paymentError, setPaymentError] = useState<string | null>(null)
  const [processingPayment, setProcessingPayment] = useState(false)
  const checkoutInFlight = useRef(false)
  const [completedOrder, setCompletedOrder] = useState<CheckoutOrder | null>(null)
  const [printing, setPrinting] = useState(false)
  const drawerRequestedOrders = useRef(new Set<string>())
  const [now, setNow] = useState(() => new Date())
  const [focusRequest, setFocusRequest] = useState<{ target: 'search' | 'pay' } | null>({ target: 'search' })
  const dialogOpen = Boolean(editing || quantityPickerOpen || newOrderOpen || exitOpen || cashDialogOpen || customerSelectorOpen || discountDialogOpen || orTransactionsOpen || transactionsOpen || stationInventoryOpen || shortcutDirectoryOpen || miscCollectionOpen || cashierReportOpen || completedOrder)
  const pickerRows = usePosRows(quantityPickerOpen ? cart.map((item) => item.itemId) : [], activePickerItem, setActivePickerItem)

  useLayoutEffect(() => {
    if (!focusRequest || dialogOpen || processingPayment) return
    const target = focusRequest.target === 'pay' && !payRef.current?.disabled ? payRef.current : null
    ;(target ?? searchRef.current)?.focus({ preventScroll: true })
    setFocusRequest(null)
  }, [dialogOpen, focusRequest, processingPayment])

  useEffect(() => {
    const timer = window.setInterval(() => setNow(new Date()), 1000)
    return () => window.clearInterval(timer)
  }, [])

  const [inventoryRefresh, setInventoryRefresh] = useState(0)
  const [refreshingItems, setRefreshingItems] = useState(false)
  const loadItems = useCallback(async (signal?: AbortSignal) => {
    setLoading(true); setError(null)
    try { setList(await loadPosItems(search, page, signal)) }
    catch (loadError) { if (!signal?.aborted) { setList(EMPTY_LIST); setError(getUserFacingApiMessage(loadError)) } }
    finally {
      if (!signal?.aborted) {
        setLoading(false)
        setRefreshingItems(false)
      }
    }
  }, [page, search])

  useEffect(() => {
    const timeout = window.setTimeout(() => { setPage(1); setSearch(searchInput.trim()) }, 350)
    return () => window.clearTimeout(timeout)
  }, [searchInput])

  useEffect(() => {
    const controller = new AbortController()
    void loadItems(controller.signal)
    return () => controller.abort()
  }, [loadItems, inventoryRefresh])

  const subtotal = useMemo(() => cartTotalCents(cart), [cart])
  const discount = useMemo(() => seniorDiscount ? seniorDiscountCents(subtotal, seniorDiscount.customerCount, seniorDiscount.seniorCount) : 0n, [seniorDiscount, subtotal])
  const total = subtotal - discount
  const cashCents = useMemo(() => moneyToCents(cashReceived), [cashReceived])
  const changeCents = cashCents !== null && cashCents >= total ? cashCents - total : null
  const cashNeedsCorrection = paymentMethod === 'cash' && cashCents !== null && cashCents < total
  const stationId = list.station.id || currentUser?.station?.id || 0

  useEffect(() => {
    if (cart.length === 0 && seniorDiscount) setSeniorDiscount(null)
  }, [cart.length, seniorDiscount])

  function addItem(item: PosItem): boolean {
    return addItemQuantity(item, '1')
  }

  function addItemQuantity(item: PosItem, requestedQuantity: string): boolean {
    if (checkoutInFlight.current) return false
    const existing = cart.find((cartItem) => cartItem.itemId === item.id)
    const requested = quantityToHundredths(requestedQuantity)
    const current = existing ? quantityToHundredths(existing.quantity) : 0n
    if (requested === null || requested <= 0n || current === null) { showToast('Quantity must be positive and use no more than two decimal places.', 'warning'); return false }
    const combined = current + requested
    const nextQuantity = formatPosQuantity(`${combined / 100n}.${(combined % 100n).toString().padStart(2, '0')}`)
    const validationError = validateCartQuantity(nextQuantity, item.available_quantity)
    if (validationError) { showToast(validationError, 'info'); return false }
    setCart(existing
      ? cart.map((cartItem) => cartItem.itemId === item.id ? { ...cartItem, quantity: nextQuantity, availableQuantity: item.available_quantity } : cartItem)
      : [...cart, { itemId: item.id, itemCode: item.item_code, name: item.name, unit: item.unit, unitPrice: item.price, quantity: nextQuantity, availableQuantity: item.available_quantity }])
    setSearchInput(''); setSearch(''); setPage(1)
    return true
  }

  async function executeShortcutCommand(value: string, signal: AbortSignal): Promise<boolean> {
    const command = parsePosShortcutCommand(value)
    if (!command) return false
    if (!command.valid || quantityToHundredths(command.quantity) === 0n) { showToast('Use a shortcut like 1.1 or 1.1.2*3. Quantity must be positive and use no more than two decimal places.', 'warning'); return true }
    const { code, quantity } = command
    try {
      const items = await loadPosShortcuts(code, signal)
      if (signal.aborted) return true
      const item = items.find((candidate) => String(candidate.pos_shortcut) === code)
      if (!item) { showToast(`No sellable Item uses POS Shortcut ${code}.`, 'warning'); return true }
      if (addItemQuantity(item, quantity)) setFocusRequest({ target: 'search' })
    } catch (failure) { if (!signal.aborted) showToast(getUserFacingApiMessage(failure), 'warning') }
    return true
  }

  function openQuantityEditor(item: CartItem): void {
    setEditing(item); setQuantityInput(formatPosQuantity(item.quantity)); setQuantityError(null)
  }

  function chooseQuantity(): void {
    if (cart.length === 0) { showToast('Add an item before changing quantity.', 'info'); return }
    setActivePickerItem(activeCartItem)
    setQuantityPickerOpen(true)
  }

  function openTransactions(): void {
    if (!stationId) { showToast('This account is not assigned to a Station.', 'info'); return }
    setTransactionsOpen(true)
  }

  function openOrTransactions(): void {
    if (!stationId) { showToast('This account is not assigned to a Station.', 'info'); return }
    setOrTransactionsOpen(true)
  }

  function openDiscount(): void {
    if (cart.length === 0) { showToast('Add an item before applying a discount.', 'info'); return }
    setDiscountDialogOpen(true)
  }

  const closeCashDialog = useCallback(() => setCashDialogOpen(false), [])

  function openCashDialog(): void {
    setPaymentError(null)
    setCashDialogOpen(true)
  }

  function selectCash(): void {
    setPaymentMethod('cash')
    setSelectedCustomer(null)
    setPaymentError(null)
    setFocusRequest({ target: 'pay' })
  }

  function openCreditDialog(): void {
    setPaymentError(null)
    setCustomerSelectorOpen(true)
  }

  function closeCustomerSelector(): void {
    setCustomerSelectorOpen(false)
    if (!selectedCustomer) setPaymentMethod('cash')
  }

  function updateQuantity(): void {
    if (!editing) return
    const validationError = validateManualQuantity(quantityInput, editing.availableQuantity)
    if (validationError) { setQuantityError(validationError); quantityInputRef.current?.focus(); return }
    const normalizedQuantity = normalizeQuantity(quantityInput)
    if (!normalizedQuantity) { setQuantityError('Enter a valid quantity.'); quantityInputRef.current?.focus(); return }
    setCart((current) => current.map((item) => item.itemId === editing.itemId ? { ...item, quantity: normalizedQuantity } : item))
    setEditing(null); setQuantityError(null)
    setQuantityPickerOpen(false)
    setFocusRequest({ target: 'pay' })
  }

  function stepQuantity(direction: 1 | -1): void {
    if (!editing) return
    const current = quantityInput.trim() ? quantityToHundredths(quantityInput) : 0n
    if (current === null) { setQuantityError('Enter a valid quantity before using the arrows.'); return }
    const next = current + BigInt(direction) * 100n
    if (next <= 0n) { setQuantityError('Quantity must be greater than zero.'); return }
    const nextValue = formatPosQuantity(`${next / 100n}.${(next % 100n).toString().padStart(2, '0')}`)
    const validationError = validateCartQuantity(nextValue, editing.availableQuantity)
    if (validationError) { setQuantityError(validationError); return }
    setQuantityInput(nextValue); setQuantityError(null)
  }

  function startNewOrder(): void {
    if (cart.length === 0) { clearCart(); return }
    setNewOrderOpen(true)
  }

  function exitPos(): void {
    if (cart.length > 0) { setExitOpen(true); return }
    navigate(currentUser?.role === 'admin' || currentUser?.role === 'manager' ? '/dashboard' : '/cashier-home')
  }

  useEffect(() => {
    function onShortcut(event: KeyboardEvent): void {
      if (!currentUser || event.defaultPrevented || event.isComposing) return
      const discountShortcut = event.ctrlKey && event.key.toLowerCase() === 'd'
      const directoryShortcut = event.altKey && event.key.toLowerCase() === 'z'
      const isPosShortcut = discountShortcut || directoryShortcut || ['F3', 'F4', 'F6', 'F7', 'F8', 'F9', 'F10', 'F11', 'F12', 'Escape'].includes(event.key)
      if (!isPosShortcut) return
      event.preventDefault()
      if (event.repeat || dialogOpen || processingPayment || document.querySelector('[aria-modal="true"]')) return
      if (discountShortcut) { openDiscount(); return }
      if (directoryShortcut) { setShortcutDirectoryOpen(true); return }
      if (event.key === 'F3') selectCash()
      if (event.key === 'F4') {
        if (selectedCustomer) setFocusRequest({ target: 'pay' })
        else openCreditDialog()
      }
      if (event.key === 'F6') { event.preventDefault(); openOrTransactions() }
      if (event.key === 'F7') { event.preventDefault(); openTransactions() }
      if (event.key === 'F8') { event.preventDefault(); setMiscCollectionOpen(true) }
      if (event.key === 'F9') { event.preventDefault(); chooseQuantity() }
      if (event.key === 'F10') { event.preventDefault(); startNewOrder() }
      if (event.key === 'F11') { event.preventDefault(); setCashierReportOpen(true) }
      if (event.key === 'F12') { event.preventDefault(); setStationInventoryOpen(true) }
      if (event.key === 'Escape') { event.preventDefault(); exitPos() }
    }
    window.addEventListener('keydown', onShortcut)
    return () => window.removeEventListener('keydown', onShortcut)
  })

  function clearCart(): void {
    setCart([]); setCashReceived(''); setPaymentMethod('cash'); setSelectedCustomer(null); setSeniorDiscount(null); setMiscDetails(null); setPaymentError(null); setEditing(null); setQuantityPickerOpen(false); setNewOrderOpen(false); showToast('New order ready.', 'info')
    setFocusRequest({ target: 'search' })
  }

  async function pay(): Promise<void> {
    if (checkoutInFlight.current || completedOrder || cart.length === 0) return
    if (paymentMethod === 'cash' && (cashCents === null || cashCents < total)) { openCashDialog(); return }
    if (paymentMethod === 'credit' && !selectedCustomer) { setPaymentError('Select a Customer for Credit / Utang.'); setCustomerSelectorOpen(true); return }
    checkoutInFlight.current = true
    setProcessingPayment(true); setPaymentError(null)
    try {
      const order = await checkoutOrder(cart, paymentMethod, cashReceived, selectedCustomer?.id ?? null, seniorDiscount, miscDetails)
      setCompletedOrder(order); setCart([]); setCashReceived(''); setPaymentMethod('cash'); setSelectedCustomer(null); setSeniorDiscount(null); setMiscDetails(null)
      if (order.paymentMethod === 'cash' && !drawerRequestedOrders.current.has(order.orderNumber)) {
        drawerRequestedOrders.current.add(order.orderNumber)
        void window.electronAPI.openCashDrawer().then((result) => {
          if (result.status === 'not_configured') showToast('AQ405A cash drawer controller is not configured. The sale was completed successfully.', 'info')
          else if (result.status !== 'success') showToast('Cash drawer did not open. The sale was completed successfully.', 'info')
        }).catch(() => showToast('Cash drawer did not open. The sale was completed successfully.', 'info'))
      }
      await loadItems()
    } catch (checkoutError) {
      setPaymentError(getUserFacingApiMessage(checkoutError))
      setFocusRequest({ target: 'pay' })
      if (checkoutError instanceof ApiError && checkoutError.status === 409 && checkoutError.currentPrices.length > 0) {
        const prices = new Map(checkoutError.currentPrices.map(({ itemId, price }) => [itemId, price]))
        setCart((current) => current.map((item) => ({ ...item, unitPrice: prices.get(item.itemId) ?? item.unitPrice })))
        await loadItems()
      } else if (checkoutError instanceof ApiError && checkoutError.status === 422) await loadItems()
    } finally { checkoutInFlight.current = false; setProcessingPayment(false) }
  }

  async function printReceipt(): Promise<void> {
    const token = getAuthToken()
    if (!completedOrder || printing || !token) return
    setPrinting(true)
    try {
      const printers = await window.electronAPI.getPrinters()
      if (getAuthToken() !== token) return
      if (printers.length === 0) showToast('No installed printers were discovered. Check Windows printer settings.', 'info')
      const result = await window.electronAPI.printReceipt(completedOrder)
      if (getAuthToken() === token) showToast(result.message, result.status === 'success' ? 'success' : 'info')
    } catch (printError) {
      if (getAuthToken() === token) showToast(`Printing failed: ${printError instanceof Error ? printError.message : 'Printer service unavailable'}. The completed Order remains saved.`, 'info')
    } finally { setPrinting(false) }
  }

  const stationName = list.station.name || currentUser?.station?.name || 'Not assigned'
  const currentTime = new Intl.DateTimeFormat('en-PH', { timeZone: 'Asia/Manila', dateStyle: 'full', timeStyle: 'medium' }).format(now)

  return <section className="page pos-page" onKeyDownCapture={(event) => {
    const button = event.target instanceof HTMLElement && event.target.closest('button, [role="button"]')
    const activationKey = event.key === 'Enter' || event.key === ' ' && button
    if (activationKey && blocksPosActivation(event.nativeEvent) && (button || !event.nativeEvent.isComposing)) {
      event.preventDefault()
      event.stopPropagation()
    }
  }}>
    <header className="pos-masthead">
      <div className="pos-masthead__brand">
        <img src={logo} alt="CMU HomeStay" />
        <div><p className="pos-masthead__eyebrow">POINT OF SALE AND INVENTORY SYSTEM</p><h1>{stationName}</h1></div>
      </div>
      <div className="pos-masthead__identity">
        <span>Role: <strong>{currentUser ? roleLabel(currentUser.role) : 'Unknown'}</strong></span>
        <span>User: <strong>{currentUser?.name ?? 'Unknown user'}</strong></span>
      </div>
    </header>
    <div className="pos-layout" inert={processingPayment}>
      <div className="pos-left-column"><section className="pos-panel pos-inventory"><div className="pos-panel__heading"><div><h2>Available Items</h2><p>{list.total} item{list.total === 1 ? '' : 's'} assigned to this Station</p></div>
        <Button
          variant="ghost"
          className="pos-refresh-items"
          ref={refreshRef}
          tabIndex={-1}
          aria-label="Refresh items"
          aria-busy={refreshingItems}
          title="Refresh items"
          icon={<AppIcons.refresh size={iconSize} strokeWidth={2.75} aria-hidden="true" />}
          disabled={loading || processingPayment}
          onClick={() => {
            setRefreshingItems(true)
            setInventoryRefresh((value) => value + 1)
            searchRef.current?.focus({ preventScroll: true })
          }}
        />
      </div><PosItemSearch inline inputRef={searchRef} refreshRef={refreshRef} value={searchInput} search={search} list={list} loading={loading} error={error} suspended={dialogOpen || processingPayment} onChange={setSearchInput} onClear={() => { setSearchInput(''); setSearch(''); setPage(1) }} onPageChange={setPage} onAdd={addItem} onCommand={executeShortcutCommand} /></section></div>
      <section className="pos-right-column"><div className="pos-transaction-top"><div><span className="pos-transaction-top__label">Transaction Number</span><strong>Assigned after payment</strong></div><div><span className="pos-transaction-top__label">Customer</span><strong>{paymentMethod === 'credit' ? selectedCustomer?.name ?? 'Select Customer' : 'Walk-in'}</strong></div></div><section className="pos-panel pos-order"><div className="pos-panel__heading"><div><h2>{miscDetails ? 'Current MISC Order' : 'Current Order'}</h2><p>{miscDetails ? `MISC · ${miscDetails.payerName}` : `${cart.length} item${cart.length === 1 ? '' : 's'} in cart`}</p></div></div><div className="pos-order__table" data-pos-scroll tabIndex={-1}><CurrentOrderTable items={cart} selected={activeCartItem} onSelect={setActiveCartItem} onEmpty={() => { if (!dialogOpen && !processingPayment) searchRef.current?.focus({ preventScroll: true }) }} onEdit={openQuantityEditor} onRemove={(itemId) => setCart((current) => current.filter((item) => item.itemId !== itemId))} /></div></section><PaymentPanel subtotal={formatPesoCents(subtotal)} discount={formatPesoCents(discount)} total={formatPesoCents(total)} cashReceived={cashReceived} change={changeCents === null ? '—' : formatPesoCents(changeCents)} paymentMethod={paymentMethod} customer={selectedCustomer} isMisc={miscDetails !== null} onCashSelect={openCashDialog} onCreditSelect={openCreditDialog} error={paymentError ?? (cashNeedsCorrection ? 'Cash Received is below the current total. Select Pay to update it.' : null)} processing={processingPayment} disabled={cart.length === 0} payRef={payRef} onPay={() => void pay()} /></section>
    </div>
    <footer className="pos-action-strip"><time className="pos-action-strip__clock" dateTime={now.toISOString()}>{currentTime}</time><div className="pos-action-strip__shortcuts"><button type="button" onClick={openDiscount} disabled={processingPayment}>Ctrl+D · Apply Discount</button><button type="button" onClick={() => setShortcutDirectoryOpen(true)} disabled={processingPayment}>Alt+Z · Shortcuts</button><button type="button" onClick={openOrTransactions} disabled={processingPayment}>F6 · O.R Transactions</button><button type="button" onClick={openTransactions} disabled={processingPayment}>F7 · Current Station Transactions</button><button type="button" onClick={() => setMiscCollectionOpen(true)} disabled={processingPayment}>F8 · MISC</button><button type="button" onClick={chooseQuantity} disabled={processingPayment}>F9 · Qty</button><button type="button" onClick={startNewOrder} disabled={processingPayment}>F10 · New Order</button><button type="button" onClick={() => setCashierReportOpen(true)} disabled={processingPayment}>F11 · Cashier Report</button><button type="button" onClick={() => setStationInventoryOpen(true)} disabled={processingPayment}>F12 · Station Inventory</button></div><button type="button" className="pos-action-strip__exit" onClick={exitPos} disabled={processingPayment}>Esc · Exit POS</button></footer>
    <Modal open={quantityPickerOpen} title="Select Item to Change Quantity" initialFocusRef={pickerFocusRef} onClose={() => setQuantityPickerOpen(false)}><div className="pos-quantity-picker">
      <p className="pos-quantity-picker__hint">Choose an Item from the current order.</p>
      <div className="pos-quantity-picker__header" aria-hidden="true"><span>Item</span><span>Item Code</span><span>Current Qty</span></div>
      <div ref={pickerRows.rootRef} data-pos-scroll className="pos-quantity-picker__list" tabIndex={-1}>{cart.map((item) => <button key={item.itemId} ref={pickerRows.active === item.itemId ? pickerFocusRef : undefined} type="button" aria-label={`Change quantity for ${item.name}`} {...pickerRows.rowProps(item.itemId, () => openQuantityEditor(item))} onClick={() => openQuantityEditor(item)}><span>{item.name}</span><span>{item.itemCode}</span><span>{formatPosQuantity(item.quantity)} {item.unit}</span></button>)}</div>
    </div></Modal>
    <Modal open={editing !== null} title="Change Quantity" initialFocusRef={quantityInputRef} onClose={() => setEditing(null)} actions={<Button onClick={updateQuantity} icon={<AppIcons.save size={iconSize} strokeWidth={iconStroke} />}>Update Quantity</Button>}><div className="pos-quantity-dialog">
      <div className="modal-summary__grid">
        <div className="modal-summary__field"><span>Item</span><strong>{editing?.name}</strong></div>
        <div className="modal-summary__field"><span>Item Code</span><strong>{editing?.itemCode}</strong></div>
        <div className="modal-summary__field"><span>Current Qty</span><strong>{editing ? `${formatPosQuantity(editing.quantity)} ${editing.unit}` : ''}</strong></div>
        <div className="modal-summary__field"><span>Available Stock</span><strong>{editing ? `${formatQuantity(editing.availableQuantity)} ${editing.unit}` : ''}</strong></div>
      </div>
      <div className="pos-quantity-dialog__entry"><Label htmlFor="cart-quantity" required>New Quantity</Label><div className="pos-quantity-control"><Input ref={quantityInputRef} id="cart-quantity" type="text" inputMode="decimal" autoComplete="off" value={quantityInput} onFocus={(event) => event.currentTarget.select()} onChange={(event) => { setQuantityInput(event.target.value); setQuantityError(null) }} onKeyDown={(event) => { if (event.nativeEvent.isComposing) return; if (event.key === 'Enter') { event.preventDefault(); if (!event.repeat) updateQuantity() } else if (event.key === 'ArrowUp' || event.key === 'ArrowDown') { event.preventDefault(); stepQuantity(event.key === 'ArrowUp' ? 1 : -1) } }} error={Boolean(quantityError)} /><div className="pos-quantity-control__steps"><button type="button" aria-label="Increase quantity by one" title="Increase by one" onClick={() => { stepQuantity(1); quantityInputRef.current?.focus() }}>▲</button><button type="button" aria-label="Decrease quantity by one" title="Decrease by one" onClick={() => { stepQuantity(-1); quantityInputRef.current?.focus() }}>▼</button></div></div>{quantityError ? <span className="page__field-error">{quantityError}</span> : null}<p>Type the quantity and press Enter to update.</p></div>
    </div></Modal>
    <Modal open={newOrderOpen} title="Start New Order?" onClose={() => setNewOrderOpen(false)} actions={<Button onClick={clearCart} icon={<AppIcons.newOrder size={iconSize} strokeWidth={iconStroke} />}>Start New Order</Button>}><div className="pos-new-order-warning"><AppIcons.warning size={24} /><p>The current order contains items that have not been paid. Starting a new order will clear the current cart.</p></div></Modal>
    <Modal open={exitOpen} title="Exit POS?" onClose={() => setExitOpen(false)} actions={<><Button variant="outline" onClick={() => setExitOpen(false)}>Stay in POS</Button><Button onClick={() => navigate(currentUser?.role === 'admin' || currentUser?.role === 'manager' ? '/dashboard' : '/cashier-home')}>Exit POS</Button></>}><p>Your current cart will be cleared.</p></Modal>
    <CashReceivedDialog open={cashDialogOpen} totalCents={total} currentAmount={cashReceived} onClose={closeCashDialog} onConfirm={(amount) => { setCashReceived(amount); setPaymentMethod('cash'); setSelectedCustomer(null); setPaymentError(null); setCashDialogOpen(false); setFocusRequest({ target: 'pay' }) }} />
    <SeniorDiscountDialog open={discountDialogOpen} subtotalCents={subtotal} value={seniorDiscount} onClose={() => setDiscountDialogOpen(false)} onApply={(value) => { setSeniorDiscount(value); setDiscountDialogOpen(false); setPaymentError(null) }} onRemove={() => { setSeniorDiscount(null); setDiscountDialogOpen(false); setPaymentError(null) }} />
    <CustomerSelector open={customerSelectorOpen} selected={selectedCustomer} onClose={closeCustomerSelector} onSelect={(customer) => { setSelectedCustomer(customer); setPaymentMethod('credit'); setCashReceived(''); setPaymentError(customer ? null : 'Select a Customer before submitting Credit / Utang.'); setCustomerSelectorOpen(false); if (customer) setFocusRequest({ target: 'pay' }) }} />
    <PosTransactionsDialog open={orTransactionsOpen} stationId={stationId} mode="or" onClose={() => setOrTransactionsOpen(false)} />
    <PosTransactionsDialog open={transactionsOpen} stationId={stationId} onClose={() => setTransactionsOpen(false)} onInventoryChanged={loadItems} />
    <PosStationInventoryDialog open={stationInventoryOpen} onClose={() => setStationInventoryOpen(false)} />
    <PosShortcutDirectory open={shortcutDirectoryOpen} onClose={() => setShortcutDirectoryOpen(false)} onAdd={(item) => { if (!addItem(item)) return false; setFocusRequest({ target: 'search' }); return true }} />
    <MiscCollectionDialog open={miscCollectionOpen} value={miscDetails} onClose={() => setMiscCollectionOpen(false)} onApply={(details) => { setMiscDetails(details); setMiscCollectionOpen(false); setPaymentError(null) }} onClear={() => { setMiscDetails(null); setMiscCollectionOpen(false); setPaymentError(null) }} />
    <CashierReportDialog open={cashierReportOpen} stationId={stationId} onClose={() => setCashierReportOpen(false)} />
    <Modal open={completedOrder !== null} title="Receipt Preview" onClose={() => { if (!printing) { setCompletedOrder(null); setFocusRequest({ target: 'search' }) } }} actions={<Button onClick={() => void printReceipt()} disabled={printing} icon={<AppIcons.print size={iconSize} strokeWidth={iconStroke} />}>{printing ? 'Printing...' : 'Print Receipt'}</Button>}>{completedOrder ? <PaymentReceipt order={completedOrder} /> : null}</Modal>
  </section>
}
