import { useCallback, useEffect, useRef, useState, type KeyboardEvent } from 'react'
import { StatusSortHeader, type StatusSort } from '../components/ui/StatusSortHeader'
import { Alert } from '../components/feedback/Alert'
import { LoadingState } from '../components/feedback/LoadingState'
import { Modal } from '../components/feedback/Modal'
import { useToast } from '../components/feedback/Toast'
import { Button } from '../components/ui/Button'
import { Badge } from '../components/ui/Badge'
import { Input } from '../components/ui/Input'
import { Label } from '../components/ui/Label'
import { Pagination, type AdminPageSize } from '../components/ui/Pagination'
import { SearchField } from '../components/ui/SearchField'
import { Table, type TableColumn } from '../components/ui/Table'
import { AppIcons, iconSize, iconStroke } from '../lib/uiIcons'
import { useAuth } from '../features/auth/AuthContext'
import { ApiError, getUserFacingApiMessage } from '../services/apiClient'
import { activatePrice, addPrice, loadPriceItemOptions, loadPrices } from '../services/priceService'
import type { PriceList, PriceOptions, PriceRecord } from '../types/price'
import './prices-page.css'

const EMPTY: PriceList = { prices: [], currentPage: 1, lastPage: 1, total: 0 }
const EMPTY_OPTIONS: PriceOptions = { items: [], stations: [], station: null }
const money = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' })

export function PricesPage() {
  const { showToast } = useToast()
  const { currentUser } = useAuth()
  const admin = currentUser?.role === 'admin'
  const [list, setList] = useState<PriceList>(EMPTY)
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [statusSort, setStatusSort] = useState<StatusSort>('')
  const [pageSize, setPageSize] = useState<AdminPageSize>(10)
  const [stationId, setStationId] = useState('')
  const [loading, setLoading] = useState(true)
  const [pageError, setPageError] = useState<string | null>(null)
  const [addOpen, setAddOpen] = useState(false)
  const [itemSearchInput, setItemSearchInput] = useState('')
  const [options, setOptions] = useState<PriceOptions>(EMPTY_OPTIONS)
  const [itemResult, setItemResult] = useState<{ query: string; error?: string } | null>(null)
  const [itemPickerOpen, setItemPickerOpen] = useState(false)
  const [activeItemId, setActiveItemId] = useState<number>()
  const [selectedItem, setSelectedItem] = useState<PriceOptions['items'][number] | null>(null)
  const activeOptionRef = useRef<HTMLLIElement>(null)
  const [amount, setAmount] = useState('')
  const [formError, setFormError] = useState<string | null>(null)
  const [amountError, setAmountError] = useState<string | null>(null)
  const [submitting, setSubmitting] = useState(false)
  const itemQuery = addOpen ? itemSearchInput.trim() : ''
  const visibleItemResult = itemResult?.query === itemQuery ? itemResult : null
  const matchingItems = visibleItemResult && !visibleItemResult.error ? options.items : []
  const activeItem = matchingItems.find((item) => item.id === activeItemId) ?? matchingItems[0]
  const currentPrice = selectedItem?.current_price ?? null
  const samePrice = currentPrice !== null && amount.trim() !== '' && Number(amount) === Number(currentPrice)
  const validAmount = /^\d{1,8}(\.\d{1,2})?$/.test(amount.trim()) && Number(amount) > 0
  const canSavePrice = Boolean(selectedItem && validAmount && !samePrice && !selectedItem.price_conflict)

  const refresh = useCallback(async (signal?: AbortSignal) => {
    setLoading(true); setPageError(null)
    try { setList(await loadPrices(search, stationId, page, pageSize, signal, statusSort)) }
    catch (error) { if (!signal?.aborted) setPageError(getUserFacingApiMessage(error)) }
    finally { if (!signal?.aborted) setLoading(false) }
  }, [search, stationId, page, pageSize, statusSort])

  useEffect(() => {
    const timeout = window.setTimeout(() => { setPage(1); setSearch(searchInput.trim()) }, 350)
    return () => window.clearTimeout(timeout)
  }, [searchInput])

  useEffect(() => {
    const controller = new AbortController()
    void refresh(controller.signal)
    return () => controller.abort()
  }, [refresh])

  useEffect(() => {
    const controller = new AbortController()
    const timer = window.setTimeout(() => {
      void loadPriceItemOptions(itemQuery, stationId, controller.signal).then((value) => {
        if (controller.signal.aborted) return
        setOptions(value)
        setItemResult({ query: itemQuery })
      }).catch((error) => {
        if (!controller.signal.aborted) setItemResult({ query: itemQuery, error: getUserFacingApiMessage(error) })
      })
    }, itemQuery ? 250 : 0)
    return () => { window.clearTimeout(timer); controller.abort() }
  }, [itemQuery, stationId, addOpen])

  useEffect(() => {
    if (itemPickerOpen && activeItemId !== undefined) activeOptionRef.current?.scrollIntoView({ block: 'nearest' })
  }, [itemPickerOpen, activeItemId])

  function openAdd(): void {
    setItemResult(null)
    setSelectedItem(null)
    setAmount('')
    setItemSearchInput('')
    setActiveItemId(undefined)
    setItemPickerOpen(false)
    setFormError(null)
    setAmountError(null)
    setAddOpen(true)
  }

  function closeAdd(): void {
    if (!submitting) setAddOpen(false)
  }

  function selectItem(item: PriceOptions['items'][number]): void {
    setSelectedItem(item)
    setActiveItemId(item.id)
    setItemPickerOpen(false)
    setAmountError(null)
    setFormError(null)
  }

  function onItemKeyDown(event: KeyboardEvent<HTMLInputElement>): void {
    if (event.nativeEvent.isComposing) return
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault()
      const direction = event.key === 'ArrowDown' ? 1 : -1
      const index = activeItem ? matchingItems.indexOf(activeItem) : 0
      const next = itemPickerOpen ? Math.max(0, Math.min(index + direction, matchingItems.length - 1)) : index
      setItemPickerOpen(true)
      setActiveItemId(matchingItems[next]?.id)
    } else if (event.key === 'Enter' && itemPickerOpen) {
      event.preventDefault()
      if (activeItem && !event.repeat) selectItem(activeItem)
    }
  }

  async function save(): Promise<void> {
    if (admin && !stationId) { setFormError('Select a Station.'); return }
    if (!canSavePrice || !selectedItem) return
    setSubmitting(true); setFormError(null); setAmountError(null)
    try {
      const result = await addPrice(admin ? Number(stationId) : null, selectedItem.id, amount.trim())
      setAddOpen(false); showToast(result.message); setPage(1); await refresh()
    } catch (error) {
      setFormError(getUserFacingApiMessage(error))
      if (error instanceof ApiError) setAmountError(error.errors.amount?.[0] ?? null)
    } finally { setSubmitting(false) }
  }

  const columns: TableColumn<PriceRecord>[] = [
    ...(admin ? [{ key: 'station', header: 'Station', render: (row: PriceRecord) => row.station.name }] : []),
    { key: 'code', header: 'Item Code', render: (row) => row.item.itemCode },
    { key: 'name', header: 'Item Name', render: (row) => row.item.name },
    { key: 'amount', header: 'Price', align: 'right', render: (row) => money.format(Number(row.amount)) },
    { key: 'status', header: <StatusSortHeader value={statusSort} onChange={(value) => { setStatusSort(value); setPage(1) }} ascendingLabel="Show Active first" descendingLabel="Show Inactive first" />, render: (row) => <Badge tone={row.isActive ? 'success' : 'error'}>{row.isActive ? 'Active' : 'Inactive'}</Badge> },
    { key: 'actions', header: 'Actions', align: 'right', render: (row) => row.isActive ? '—' : <Button className="table-icon-action" variant="outline" aria-label={`Activate ${row.item.name} price ${money.format(Number(row.amount))}`} title="Activate price" onClick={() => void activate(row.id)} icon={<AppIcons.activate size={iconSize} strokeWidth={iconStroke} />} /> }
  ]

  async function activate(id: number): Promise<void> {
    try { const result = await activatePrice(id); showToast(result.message); await refresh() }
    catch (error) { showToast(getUserFacingApiMessage(error), 'error') }
  }

  const assignedStation = options.station ?? currentUser?.station

  return <section className="page prices-page">
    <header className="page__header"><div><h1 className="page__title">Price</h1><p className="page__description">Manage product price history and active selling prices.</p></div><Button onClick={openAdd} disabled={admin && !stationId} title={admin && !stationId ? 'Select a Station first' : undefined} icon={<AppIcons.add size={iconSize} strokeWidth={iconStroke} />}>Add Price</Button></header>
    <div className="page-filter-bar">
      <SearchField value={searchInput} onChange={setSearchInput} onClear={() => { setSearchInput(''); setSearch(''); setPage(1) }} placeholder="Search by item code or name..." label="Search prices" />
      {admin ? <div className="prices-page__station"><Label htmlFor="price-station-filter">Station</Label><select id="price-station-filter" className="ui-input" value={stationId} onChange={(event) => { setStationId(event.target.value); setPage(1) }}><option value="">All Stations</option>{options.stations.map((station) => <option key={station.id} value={station.id}>{station.name}</option>)}</select></div> : <div className="prices-page__station"><Label htmlFor="price-station-filter">Station</Label><select id="price-station-filter" className="ui-input prices-page__assigned-station" value={assignedStation?.id ?? ''} disabled><option value={assignedStation?.id ?? ''}>{assignedStation?.name ?? 'Not assigned'}</option></select></div>}
    </div>
    {pageError ? <Alert tone="error" title="Prices could not be loaded">{pageError}<Button variant="outline" onClick={() => void refresh()}>Try Again</Button></Alert> : null}
    {loading ? <LoadingState label="Loading prices…" /> : <><p className="page__description">{list.total} price record{list.total === 1 ? '' : 's'}</p><Table columns={columns} rows={list.prices} rowKey={(row) => String(row.id)} rowClassName={(row) => row.isActive ? undefined : 'ui-table__row--danger'} emptyMessage="No prices found." /><Pagination currentPage={list.currentPage} lastPage={list.lastPage} label="Price" onPageChange={setPage} pageSize={pageSize} onPageSizeChange={(value) => { setPageSize(value); setPage(1) }} /></>}
    <Modal open={addOpen} title="Add Price" onClose={closeAdd} onEscape={() => itemPickerOpen ? setItemPickerOpen(false) : closeAdd()} actions={<Button disabled={submitting || !canSavePrice} onClick={() => void save()} icon={<AppIcons.save size={iconSize} strokeWidth={iconStroke} />}>Add Price</Button>}>
      <div className="price-form">
        <p className="price-form__note">Adding a new price activates it only for the selected Station and Product.</p>
        <Label htmlFor="price-item" required>Item</Label>
        <div>
          <div className="price-form__item-input">
            <Input
              id="price-item"
              role="combobox"
              aria-autocomplete="list"
              aria-expanded={itemPickerOpen}
              aria-controls={itemPickerOpen ? 'price-item-options' : undefined}
              aria-activedescendant={itemPickerOpen && activeItem ? `price-item-option-${activeItem.id}` : undefined}
              aria-required="true"
              autoComplete="off"
              value={selectedItem?.name ?? itemSearchInput}
              disabled={submitting}
              placeholder="Search item code or name…"
              onClick={() => setItemPickerOpen(true)}
              onBlur={() => setItemPickerOpen(false)}
              onKeyDown={onItemKeyDown}
              onChange={(event) => {
                setItemSearchInput(event.target.value)
                setSelectedItem(null)
                setActiveItemId(undefined)
                setItemPickerOpen(true)
                setAmountError(null)
                setFormError(null)
              }}
            />
            <AppIcons.chevronDown size={iconSize} strokeWidth={iconStroke} aria-hidden="true" />
          </div>
          {itemPickerOpen ? <div className="price-form__item-results">
            <ul id="price-item-options" role="listbox" aria-label="Matching items" onMouseDown={(event) => event.preventDefault()}>
              {matchingItems.map((item) => <li
                key={item.id}
                id={`price-item-option-${item.id}`}
                role="option"
                aria-selected={activeItem?.id === item.id}
                ref={activeItem?.id === item.id ? activeOptionRef : undefined}
                onClick={() => selectItem(item)}
              >{item.name}</li>)}
            </ul>
            {matchingItems.length === 0 ? <p role="status">{visibleItemResult?.error ?? (visibleItemResult ? 'No matching items.' : 'Searching items…')}</p> : null}
          </div> : null}
        </div>
        {selectedItem ? <p className={currentPrice === null ? 'price-form__note' : 'price-form__current-price'} aria-live="polite">{selectedItem.price_conflict ? 'This item has conflicting active prices.' : currentPrice === null ? 'No active selling price.' : `CURRENT ACTIVE PRICE: ${money.format(Number(currentPrice))}`}</p> : null}
        <Label htmlFor="price-amount" required>Selling Price</Label>
        <Input id="price-amount" type="number" inputMode="decimal" min="0.01" step="0.01" value={amount} onChange={(event) => { setAmount(event.target.value); setAmountError(null) }} disabled={submitting} error={samePrice || Boolean(amountError) || (amount !== '' && !validAmount)} shakeOnError aria-describedby={samePrice || amountError ? 'price-amount-error' : undefined} placeholder="0.00" />
        {samePrice ? <span id="price-amount-error" className="price-form__amount-error" role="status">This amount is already active.</span> : null}
        {amountError && !samePrice ? <span id="price-amount-error" className="page__field-error">{amountError}</span> : null}
        {formError ? <Alert tone="error">{formError}</Alert> : null}
      </div>
    </Modal>
  </section>
}
