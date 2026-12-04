import { useCallback, useEffect, useState } from 'react'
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
import { AppIcons, iconSize, iconStroke } from '../lib/icons'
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
  const [itemSearch, setItemSearch] = useState('')
  const [options, setOptions] = useState<PriceOptions>(EMPTY_OPTIONS)
  const [itemId, setItemId] = useState('')
  const [amount, setAmount] = useState('')
  const [formError, setFormError] = useState<string | null>(null)
  const [amountError, setAmountError] = useState<string | null>(null)
  const [submitting, setSubmitting] = useState(false)
  const selectedItem = options.items.find((item) => String(item.id) === itemId)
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
    const timeout = window.setTimeout(() => setItemSearch(itemSearchInput.trim()), 350)
    return () => window.clearTimeout(timeout)
  }, [itemSearchInput])

  useEffect(() => {
    const controller = new AbortController()
    void loadPriceItemOptions(itemSearch, stationId, controller.signal).then((value) => {
      if (!controller.signal.aborted) setOptions(value)
    }).catch((error) => {
      if (!controller.signal.aborted) setFormError(getUserFacingApiMessage(error))
    })
    return () => controller.abort()
  }, [itemSearch, stationId, addOpen])

  function openAdd(): void {
    setOptions((current) => ({ ...current, items: [] }))
    setItemId(''); setAmount(''); setItemSearchInput(''); setItemSearch(''); setFormError(null); setAmountError(null); setAddOpen(true)
  }

  async function save(): Promise<void> {
    if (admin && !stationId) { setFormError('Select a Station.'); return }
    if (!canSavePrice) return
    setSubmitting(true); setFormError(null); setAmountError(null)
    try {
      const result = await addPrice(admin ? Number(stationId) : null, Number(itemId), amount.trim())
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
    <Modal open={addOpen} title="Add Price" onClose={() => !submitting && setAddOpen(false)} actions={<Button disabled={submitting || !canSavePrice} onClick={() => void save()} icon={<AppIcons.save size={iconSize} strokeWidth={iconStroke} />}>Add Price</Button>}>
      <div className="price-form"><p className="price-form__note">Adding a new price activates it only for the selected Station and Product.</p><SearchField value={itemSearchInput} onChange={(value) => { setItemSearchInput(value); setItemId('') }} onClear={() => { setItemSearchInput(''); setItemId('') }} placeholder="Search item code or name..." label="Find item" /><Label htmlFor="price-item" required>Item</Label><select id="price-item" className="ui-input" value={itemId} onChange={(event) => { setItemId(event.target.value); setAmountError(null); setFormError(null) }} disabled={submitting}><option value="">Select an item</option>{options.items.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}</select>{selectedItem ? <p className={currentPrice === null ? 'price-form__note' : 'price-form__current-price'} aria-live="polite">{selectedItem.price_conflict ? 'This item has conflicting active prices.' : currentPrice === null ? 'No active selling price.' : `CURRENT ACTIVE PRICE: ${money.format(Number(currentPrice))}`}</p> : null}<Label htmlFor="price-amount" required>Selling Price</Label><Input id="price-amount" type="number" inputMode="decimal" min="0.01" step="0.01" value={amount} onChange={(event) => { setAmount(event.target.value); setAmountError(null) }} disabled={submitting} error={samePrice || Boolean(amountError) || (amount !== '' && !validAmount)} shakeOnError aria-describedby={samePrice || amountError ? 'price-amount-error' : undefined} placeholder="0.00" />{samePrice ? <span id="price-amount-error" className="price-form__amount-error" role="status">This amount is already active.</span> : null}{amountError && !samePrice ? <span id="price-amount-error" className="page__field-error">{amountError}</span> : null}{formError ? <Alert tone="error">{formError}</Alert> : null}</div>
    </Modal>
  </section>
}
