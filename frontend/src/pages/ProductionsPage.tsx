import { ListPeriodSummary } from '../components/ui/ListPeriodSummary'
import { DatePeriodFilter, useDatePeriod } from '../components/ui/DatePeriodFilter'
import { useCallback, useEffect, useRef, useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { Alert } from '../components/feedback/Alert'
import { LoadingState } from '../components/feedback/LoadingState'
import { Modal } from '../components/feedback/Modal'
import { Button } from '../components/ui/Button'
import { Input } from '../components/ui/Input'
import { Label } from '../components/ui/Label'
import { Pagination, type AdminPageSize } from '../components/ui/Pagination'
import { SearchField } from '../components/ui/SearchField'
import { Table, type TableColumn } from '../components/ui/Table'
import { useAuth } from '../features/auth/AuthContext'
import { ItemForm } from '../features/items/ItemForm'
import { currentManilaDateTimeLocal, formatManilaDateTime } from '../lib/dateTime'
import { AppIcons, iconSize } from '../lib/uiIcons'
import { formatQuantity } from '../lib/posCalculations'
import { createItem, loadItem, loadItems } from '../services/itemService'
import { ApiError, getUserFacingApiMessage } from '../services/apiClient'
import { confirmProduction, createProduction, loadProduction, loadProductionOptions, loadProductions, removeProductionDraft, submitProduction, updateProduction } from '../services/productionService'
import type { Production, ProductionList, ProductionOptions, ProductionStatus } from '../types/production'
import { ProductionReviewAction } from '../features/production/ProductionReviewAction'
import { ITEM_UNITS, mergeUnitSuggestions, type Item, type ItemInput } from '../types/item'
import './productions-page.css'

type CartLine = ProductionOptions['items'][number] & { quantity: string }
type ConfirmationLine = { id: number; quantityConfirmed: string; confirmationNote: string }
const EMPTY: ProductionList = { productions: [], currentPage: 1, lastPage: 1, total: 0 }
const NO_OPTIONS: ProductionOptions = { stations: [], items: [] }
const validReported = (value: string) => /^\d{1,9}(\.\d{1,2})?$/.test(value) && Number(value) > 0
const validConfirmed = (value: string) => /^\d{1,9}(\.\d{1,2})?$/.test(value)
const productionStatusLabel = (status: ProductionStatus) => ({ DRAFT: 'Draft', PENDING_CONFIRMATION: 'Pending Confirmation', CONFIRMED: 'Confirmed', CONFIRMED_WITH_VARIANCE: 'Confirmed with Variance' })[status]
const productionStatusRowClass: Partial<Record<ProductionStatus, string>> = {
  PENDING_CONFIRMATION: 'ui-table__row--danger',
  CONFIRMED: 'ui-table__row--success',
  CONFIRMED_WITH_VARIANCE: 'ui-table__row--warning'
}
const confirmationPreview = (reported: string, confirmed: string) => {
  if (!validConfirmed(confirmed)) return null
  const toCents = (value: string) => { const [whole, fraction = ''] = value.split('.'); return Number(whole) * 100 + Number(fraction.padEnd(2, '0')) }
  const variance = toCents(confirmed) - toCents(reported)
  return { result: variance < 0 ? 'SHORT' : variance > 0 ? 'OVER' : 'MATCH', variance: `${variance > 0 ? '+' : ''}${(variance / 100).toFixed(2)}` }
}

export function ProductionsPage() {
  const [searchParams, setSearchParams] = useSearchParams()
  const { currentUser } = useAuth()
  const isManager = currentUser?.role === 'manager'
  const isStationRecorder = isManager || currentUser?.role === 'production'
  const canSend = currentUser?.role === 'admin' || isStationRecorder
  const canReview = currentUser?.role === 'admin' || currentUser?.role === 'costing' || isManager
  const [list, setList] = useState(EMPTY)
  const [options, setOptions] = useState(NO_OPTIONS)
  const [optionsVersion, setOptionsVersion] = useState(0)
  const [status, setStatus] = useState(currentUser?.role === 'costing' || isManager ? 'PENDING_CONFIRMATION' : '')
  const [stationFilter, setStationFilter] = useState('')
  const [review, setReview] = useState<{ item: Item | null; priceItemId: number | null } | null>(null)
  const datePeriod = useDatePeriod('this_month')
  const { fromDate: from, toDate: to } = datePeriod
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [pageSize, setPageSize] = useState<AdminPageSize>(10)
  const [stationId, setStationId] = useState('')
  const [itemSearchInput, setItemSearchInput] = useState('')
  const [itemSearch, setItemSearch] = useState('')
  const [productionDate, setProductionDate] = useState(() => currentManilaDateTimeLocal().slice(0, 10))
  const [addingProduct, setAddingProduct] = useState(false)
  const [unitSuggestions, setUnitSuggestions] = useState<readonly string[]>(ITEM_UNITS)
  const [productionNote, setProductionNote] = useState('')
  const [cart, setCart] = useState<CartLine[]>([])
  const [creating, setCreating] = useState(false)
  const [draftRevision, setDraftRevision] = useState(0)
  const [editingId, setEditingId] = useState<number | null>(null)
  const [detail, setDetail] = useState<Production | null>(null)
  const [confirmingRemove, setConfirmingRemove] = useState(false)
  const draftMutationInFlight = useRef(false)
  const [confirmingSubmit, setConfirmingSubmit] = useState(false)
  const [submissionWarning, setSubmissionWarning] = useState<string | null>(null)
  const [confirmingProduction, setConfirmingProduction] = useState(false)
  const [confirmation, setConfirmation] = useState<ConfirmationLine[]>([])
  const [confirmationNote, setConfirmationNote] = useState('')
  const [loading, setLoading] = useState(true)
  const [submitting, setSubmitting] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const canConfirm = canReview
  const productFormOpen = addingProduct || Boolean(review?.item)

  useEffect(() => {
    if (!productFormOpen) return
    const controller = new AbortController()
    void loadItems('', 1, 10, controller.signal)
      .then(({ usedUnits }) => {
        if (!controller.signal.aborted) setUnitSuggestions(mergeUnitSuggestions(ITEM_UNITS, usedUnits))
      })
      .catch(() => {
        // Suggestions are optional. The form still accepts a typed unit.
      })
    return () => controller.abort()
  }, [productFormOpen])

  const refresh = useCallback(async (signal?: AbortSignal) => { setLoading(true); setError(null); try { const result = await loadProductions(search, stationFilter, page, pageSize, signal, { status, from, to }); if (!signal?.aborted) setList(result) } catch (failure) { if (!signal?.aborted) setError(getUserFacingApiMessage(failure)) } finally { if (!signal?.aborted) setLoading(false) } }, [search, stationFilter, page, pageSize, status, from, to])
  useEffect(() => { const timer = window.setTimeout(() => { setPage(1); setSearch(searchInput.trim()) }, 350); return () => window.clearTimeout(timer) }, [searchInput])
  useEffect(() => { const controller = new AbortController(); void refresh(controller.signal); return () => controller.abort() }, [refresh])
  useEffect(() => { const timer = window.setTimeout(() => setItemSearch(itemSearchInput.trim()), 300); return () => window.clearTimeout(timer) }, [itemSearchInput])
  useEffect(() => {
    if (!canSend) return
    const controller = new AbortController()
    void loadProductionOptions('', itemSearch, controller.signal).then((value) => {
      if (controller.signal.aborted) return
      setOptions(value)
      if (isStationRecorder && value.stations[0]) setStationId(String(value.stations[0].id))
    }).catch((failure) => {
      if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure))
    })
    return () => controller.abort()
  }, [canSend, isStationRecorder, itemSearch, optionsVersion])
  useEffect(() => {
    const id = Number(searchParams.get('production'))
    if (!Number.isInteger(id) || id < 1) return
    setDetail(null)
    setError(null)
    const controller = new AbortController()
    void loadProduction(id, controller.signal).then((value) => {
      if (controller.signal.aborted) return
      showProductionDetail(value)
      setSearchParams({}, { replace: true })
    }).catch((failure) => { if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure)) })
    return () => controller.abort()
  }, [searchParams, setSearchParams])

  async function view(row: Production) { setError(null); try { const value = await loadProduction(row.id); showProductionDetail(value) } catch (failure) { setError(getUserFacingApiMessage(failure)) } }
  async function addProduct(input: ItemInput) {
    setSubmitting(true)
    setError(null)
    try {
      const { item } = await createItem(input, true)
      setCart((lines) => [...lines, { ...item, quantity: '' }])
      setOptionsVersion((version) => version + 1)
      setAddingProduct(false)
    } catch (failure) {
      setError(getUserFacingApiMessage(failure))
    } finally {
      setSubmitting(false)
    }
  }
  async function saveDraft() {
    if (draftMutationInFlight.current) return
    if (cart.length === 0) { setError(editingId ? 'Select at least one product to save. Use Remove Draft to discard this draft.' : 'Select at least one product to create a draft.'); return }
    if (!stationId || cart.some((line) => !validReported(line.quantity))) { setError('Choose a Production Station and enter a positive reported quantity with no more than two decimals for every selected Product.'); return }
    setError(null)
    const items = cart.map((line) => ({ itemId: line.id, quantity: line.quantity }))
    draftMutationInFlight.current = true
    setSubmitting(true)
    try {
      const saved = editingId
        ? await updateProduction(editingId, Number(stationId), productionDate, productionNote, items, draftRevision)
        : await createProduction(Number(stationId), productionDate, productionNote, items)
      setCreating(false)
      setEditingId(null)
      setDetail(saved)
      setCart([])
      setProductionNote('')
      await refresh()
    } catch (failure) {
      setError(getUserFacingApiMessage(failure))
    } finally {
      draftMutationInFlight.current = false
      setSubmitting(false)
    }
  }
  function editDraft() {
    if (!detail?.items) return
    setProductionDate(detail.productionDate); setStationId(String(detail.station.id)); setProductionNote(detail.productionNote ?? ''); setItemSearchInput('')
    setCart(detail.items.map((line) => ({ id: line.itemId, item_code: line.itemCode, name: line.itemName, units_backup: line.unit, approval_status: line.approvalStatus ?? undefined, quantity: line.quantityReported })))
    setDraftRevision(detail.draftRevision)
    setEditingId(detail.id); setDetail(null); setCreating(true); setError(null)
  }
  function showProductionDetail(production: Production) {
    setDetail(production)
    setConfirmation((production.items ?? []).map((line) => ({ id: line.id, quantityConfirmed: '', confirmationNote: '' })))
    setConfirmationNote('')
  }
  async function submitDraft() {
    if (!detail || draftMutationInFlight.current) return
    draftMutationInFlight.current = true
    const { id, draftRevision: reviewedRevision } = detail
    setError(null)
    setSubmitting(true)
    try {
      const { production, warning } = await submitProduction(id, reviewedRevision)
      showProductionDetail(production)
      setSubmissionWarning(warning)
      await refresh()
    } catch (failure) {
      setError(getUserFacingApiMessage(failure))
      try {
        const current = await loadProduction(id)
        showProductionDetail(current)
        if (failure instanceof ApiError && failure.status === 409 && current.status === 'DRAFT' && current.draftRevision !== reviewedRevision) {
          setError('A newer version of this draft is shown below. Review the quantities before submitting.')
        }
      } catch { /* Preserve the original error if the refresh fails. */ }
    } finally {
      draftMutationInFlight.current = false
      setSubmitting(false)
      setConfirmingSubmit(false)
    }
  }
  async function removeDraft() {
    const draft = detail ?? (editingId ? { id: editingId, draftRevision } : null)
    if (!draft || draftMutationInFlight.current) return
    draftMutationInFlight.current = true
    setSubmitting(true)
    setError(null)
    try {
      await removeProductionDraft(draft.id, draft.draftRevision)
      setDetail(null)
      setCreating(false)
      setEditingId(null)
      setCart([])
      await refresh()
    } catch (failure) {
      setError(getUserFacingApiMessage(failure))
    } finally {
      draftMutationInFlight.current = false
      setSubmitting(false)
      setConfirmingRemove(false)
    }
  }
  async function openProductReview(itemId: number) {
    setSubmitting(true)
    setError(null)
    try {
      setReview({ item: await loadItem(itemId, detail?.station.id), priceItemId: null })
    } catch (failure) {
      setError(getUserFacingApiMessage(failure))
    } finally {
      setSubmitting(false)
    }
  }

  const verification = (detail?.items ?? []).map((line) => {
    const input = confirmation.find((entry) => entry.id === line.id)
    return { line, input, preview: confirmationPreview(line.quantityReported, input?.quantityConfirmed ?? '') }
  })
  const blockedProducts = verification.filter(({ line }) => line.approvalStatus !== 'APPROVED' || !line.productActive || line.currentUnit?.toUpperCase() !== line.unit.toUpperCase())
  const incompleteVerification = verification.some(({ input, preview }) => !preview || (preview.result !== 'MATCH' && !input?.confirmationNote.trim()))
  const hasPriceIssues = verification.some(({ line }) => line.priceConflict || !line.currentSellingPrice)
  const canFinalize = !submitting && blockedProducts.length === 0 && !incompleteVerification && !hasPriceIssues && verification.length > 0

  async function finalizeConfirmation() {
    if (!detail || confirmation.some((line) => !validConfirmed(line.quantityConfirmed))) { setError('Confirmed quantities must be zero or greater and use no more than two decimal places.'); setConfirmingProduction(false); return }
    const detailLines = detail.items ?? []
    if (confirmation.some((line) => confirmationPreview(detailLines.find((item) => item.id === line.id)?.quantityReported ?? '0', line.quantityConfirmed)?.result !== 'MATCH' && !line.confirmationNote.trim())) { setError('A Confirmation Note is required for every Short or Over item.'); setConfirmingProduction(false); return }
    const id = detail.id
    setSubmitting(true); try { setDetail(await confirmProduction(id, confirmationNote, confirmation)); await refresh() } catch (failure) { setError(getUserFacingApiMessage(failure)); try { setDetail(await loadProduction(id)) } catch { /* Keep the current detail if refresh also fails. */ } } finally { setSubmitting(false); setConfirmingProduction(false) }
  }

  const columns: TableColumn<Production>[] = [
    { key: 'number', header: 'Production No.', render: (row) => row.productionNumber },
    { key: 'station', header: 'Station', render: (row) => row.station.name },
    { key: 'recorder', header: 'Recorded By', render: (row) => row.recordedBy.name },
    { key: 'status', header: 'Status', render: (row) => productionStatusLabel(row.status) },
    { key: 'date', header: 'Production Date', render: (row) => row.productionDate },
    { key: 'count', header: 'Products', render: (row) => row.itemCount },
    { key: 'submitted', header: 'Submitted', render: (row) => row.submittedAt ? formatManilaDateTime(row.submittedAt) : '—' },
    { key: 'confirmed', header: 'Confirmed', render: (row) => row.confirmedAt ? formatManilaDateTime(row.confirmedAt) : '—' },
    { key: 'view', header: 'View', align: 'center', render: (row) => <Button className="table-icon-action" variant="outline" aria-label={`View ${row.productionNumber}`} onClick={() => void view(row)} icon={<AppIcons.view size={iconSize} />} /> }
  ]
  const selectedIds = new Set(cart.map((line) => line.id))
  const visibleIds = new Set(options.items.map((item) => item.id))
  const allVisibleSelected = options.items.length > 0 && options.items.every((item) => selectedIds.has(item.id))
  const someVisibleSelected = options.items.some((item) => selectedIds.has(item.id))

  function selectVisibleProducts(checked: boolean) {
    setCart((current) => {
      if (!checked) return current.filter((line) => !visibleIds.has(line.id))
      const existingIds = new Set(current.map((line) => line.id))
      const added = options.items.filter((item) => !existingIds.has(item.id))
      return [...current, ...added.map((item) => ({ ...item, quantity: '1' }))]
    })
  }

  const availableColumns: TableColumn<ProductionOptions['items'][number]>[] = [
    { key: 'select', header: <input type="checkbox" aria-label="Select all visible products" title="Select all visible products"
      checked={allVisibleSelected} disabled={submitting || options.items.length === 0}
      ref={(input) => { if (input) input.indeterminate = someVisibleSelected && !allVisibleSelected }}
      onChange={(event) => selectVisibleProducts(event.currentTarget.checked)} />,
    render: (row) => <input type="checkbox" aria-label={`Select ${row.name}`} checked={selectedIds.has(row.id)} onChange={(event) => setCart((current) => event.target.checked ? [...current, { ...row, quantity: '1' }] : current.filter((line) => line.id !== row.id))} /> },
    { key: 'item', header: 'Item', render: (row) => row.approval_status === 'PENDING' ? `${row.name} · Pending Approval` : row.name },
    { key: 'unit', header: 'Unit', render: (row) => <span className="production-unit" title={row.units_backup}>{row.units_backup}</span> }
  ]
  const selectedColumns: TableColumn<CartLine>[] = [
    { key: 'item', header: 'Item', render: (row) => row.approval_status === 'PENDING' ? `${row.name} · Pending Approval` : row.name },
    { key: 'code', header: 'Item Code', render: (row) => row.item_code },
    { key: 'unit', header: 'Unit', render: (row) => <span className="production-unit" title={row.units_backup}>{row.units_backup}</span> },
    { key: 'qty', header: 'Qty Produced', render: (row) => <Input className="production-quantity-input" value={row.quantity} aria-label={`Quantity produced for ${row.name}`} onChange={(event) => setCart((current) => current.map((line) => line.id === row.id ? { ...line, quantity: event.target.value } : line))} /> },
    { key: 'remove', header: 'Action', render: (row) => <Button className="production-remove-action" variant="ghost" onClick={() => setCart((current) => current.filter((line) => line.id !== row.id))}>Remove</Button> }
  ]
  const detailColumns: TableColumn<NonNullable<Production['items']>[number]>[] = [
    { key: 'code', header: 'Item Code', render: (row) => row.itemCode }, { key: 'item', header: 'Item', render: (row) => row.approvalStatus === 'PENDING' ? `${row.itemName} · Pending Approval` : row.itemName }, { key: 'unit', header: 'Unit', render: (row) => row.unit },
    { key: 'reported', header: 'Reported', render: (row) => formatQuantity(row.quantityReported) }, { key: 'confirmed', header: 'Confirmed', render: (row) => row.quantityConfirmed === null ? '—' : formatQuantity(row.quantityConfirmed) },
    { key: 'variance', header: 'Variance', render: (row) => row.variance === null ? '—' : `${row.result === 'OVER' ? '+' : ''}${row.variance} ${row.unit}` }, { key: 'result', header: 'Result', render: (row) => row.result ?? 'Awaiting confirmation' },
    { key: 'note', header: 'Confirmation Note', render: (row) => row.confirmationNote ?? '—' }
  ]
  const confirmationColumns: TableColumn<NonNullable<Production['items']>[number]>[] = [
    { key: 'item', header: 'Item', render: (row) => row.approvalStatus === 'PENDING' ? `${row.itemName} · Pending Approval` : row.itemName },
    { key: 'reported', header: 'Reported Quantity', render: (row) => `${formatQuantity(row.quantityReported)} ${row.unit}` },
    { key: 'confirmed', header: 'Confirmed Quantity', render: (row) => <Input className="production-confirmed-quantity" inputMode="decimal" aria-label={`Confirmed quantity for ${row.itemName}`} value={confirmation.find((item) => item.id === row.id)?.quantityConfirmed ?? ''} onChange={(event) => setConfirmation((current) => current.map((item) => item.id === row.id ? { ...item, quantityConfirmed: event.target.value } : item))} /> },
    { key: 'variance', header: 'Variance', render: (row) => { const preview = confirmationPreview(row.quantityReported, confirmation.find((item) => item.id === row.id)?.quantityConfirmed ?? ''); return preview ? `${preview.result} ${preview.variance}` : 'Enter quantity' } },
    { key: 'note', header: 'Confirmation Note', render: (row) => { const current = confirmation.find((item) => item.id === row.id); const preview = confirmationPreview(row.quantityReported, current?.quantityConfirmed ?? ''); const required = preview?.result === 'SHORT' || preview?.result === 'OVER'; return <Input aria-label={`Confirmation note for ${row.itemName}${required ? ' (required)' : ''}`} value={current?.confirmationNote ?? ''} placeholder={required ? 'Required for variance' : 'Optional'} onChange={(event) => setConfirmation((items) => items.map((item) => item.id === row.id ? { ...item, confirmationNote: event.target.value } : item))} /> } }
  ]

  return <section className="page productions-page"><header className="page__header"><div><h1 className="page__title">Production</h1><p className="page__description">{currentUser?.role === 'costing' ? `Confirm reported Production for ${currentUser.station?.name ?? 'your Station'}.` : currentUser?.role === 'production' ? `Record Production for ${currentUser.station?.name ?? 'your assigned Station'}.` : 'Record and review Station Production.'}</p></div>{canSend ? <Button onClick={() => { setCreating(true); setEditingId(null); setStationId(isStationRecorder && currentUser?.station ? String(currentUser.station.id) : ''); setCart([]); setProductionDate(currentManilaDateTimeLocal().slice(0, 10)); setProductionNote(''); setItemSearchInput(''); setError(null) }} icon={<AppIcons.add size={iconSize} />}>New Production</Button> : null}</header>
    <div className="page-filter-bar">
      <SearchField value={searchInput} onChange={setSearchInput} onClear={() => setSearchInput('')} placeholder="Search Production number, Product name, or Item Code…" label="Search Production" />
      <div><Label htmlFor="production-status">Status</Label><select id="production-status" className="ui-input" value={status} onChange={(event) => { setStatus(event.target.value); setPage(1) }}><option value="">All statuses</option>{(['DRAFT', 'PENDING_CONFIRMATION', 'CONFIRMED', 'CONFIRMED_WITH_VARIANCE'] as const).filter((value) => canSend || value !== 'DRAFT').map((value) => <option key={value} value={value}>{productionStatusLabel(value)}</option>)}</select></div>
      {currentUser?.role === 'admin' ? <div><Label htmlFor="production-station-filter">Station</Label><select id="production-station-filter" className="ui-input" value={stationFilter} onChange={(event) => { setStationFilter(event.target.value); setPage(1) }}><option value="">All Stations</option>{options.stations.map((station) => <option value={station.id} key={station.id}>{station.name}</option>)}</select></div> : null}
      <DatePeriodFilter id="production-period" value={datePeriod.value} onChange={(value) => { datePeriod.setValue(value); setPage(1) }} />
    </div>
    {error ? <Alert tone="error">{error}</Alert> : null}
    {submissionWarning ? <Alert tone="warning">{submissionWarning}</Alert> : null}
    <ListPeriodSummary total={!loading && !error ? list.total : undefined} label="Production record" from={from} to={to} matchingRange={list.matchingRange} />
    {loading ? <LoadingState label="Loading Production…" /> : <>
      <Table
        columns={columns}
        rows={list.productions}
        rowKey={(row) => String(row.id)}
        rowClassName={(row) => productionStatusRowClass[row.status]}
        emptyMessage="No Production records found."
      />
      <Pagination currentPage={list.currentPage} lastPage={list.lastPage} label="Production" onPageChange={setPage} pageSize={pageSize} onPageSizeChange={(value) => { setPageSize(value); setPage(1) }} />
    </>}

    <Modal open={creating} size="large" title={editingId ? 'Edit Production Draft' : 'New Production Draft'} onClose={() => !submitting && setCreating(false)} actions={<>{editingId ? <Button variant="outline" className="production-remove-draft" disabled={submitting} onClick={() => setConfirmingRemove(true)}>Remove Draft</Button> : null}<Button disabled={submitting} onClick={() => void saveDraft()}>Save Draft</Button></>}>
      {error ? <Alert tone="error">{error}</Alert> : null}
      <div className="production-form">
        <div>
          <Label htmlFor="production-station" required>Production Station</Label>
          <select id="production-station" className="ui-input" value={stationId} disabled={isStationRecorder} onChange={(event) => setStationId(event.target.value)}>
            <option value="">Select Station</option>
            {options.stations.map((station) => <option key={station.id} value={station.id}>{station.name}</option>)}
          </select>
        </div>
        <div>
          <Label htmlFor="production-date" required>Production Date</Label>
          <Input id="production-date" type="date" value={productionDate} max={currentManilaDateTimeLocal().slice(0, 10)} onChange={(event) => setProductionDate(event.target.value)} />
        </div>
      </div>
      <div className="production-item-search">
        <div>
          <span className="ui-label">Search Products</span>
          <SearchField value={itemSearchInput} onChange={setItemSearchInput} onClear={() => setItemSearchInput('')} placeholder="Search Product code or name..." label="Search Production Products" />
        </div>
        {isStationRecorder ? <Button variant="danger" disabled={submitting} onClick={() => { setAddingProduct(true); setError(null) }}>New Product</Button> : null}
      </div>
      <div className="production-workspace"><section className="production-workspace__available"><h3>Available Products</h3><Table columns={availableColumns} rows={options.items} rowKey={(row) => String(row.id)} emptyMessage="No available Products." /></section><section className="production-workspace__selected"><h3>Selected Products</h3><Table columns={selectedColumns} rows={cart} rowKey={(row) => String(row.id)} emptyMessage="No Products selected." /></section></div>
      <div className="production-note"><Label htmlFor="production-note">Production Note</Label><Input id="production-note" value={productionNote} onChange={(event) => setProductionNote(event.target.value)} /></div>
    </Modal>

    <Modal open={addingProduct} title="New Product" onClose={() => !submitting && setAddingProduct(false)} actions={<Button type="submit" form="production-new-product" disabled={submitting}>Create Product</Button>}>
      {error ? <Alert tone="error">{error}</Alert> : null}
      {addingProduct ? <ItemForm formId="production-new-product" errors={{}} unitSuggestions={unitSuggestions} disabled={submitting} showStatus={false} showShortcut={false} onSubmit={(input) => void addProduct(input)} /> : null}
    </Modal>
    <Modal open={detail !== null} size="wide" title={detail?.productionNumber ?? 'Production Details'} onClose={() => !submitting && setDetail(null)} actions={detail?.status === 'DRAFT' && canSend && (currentUser?.role !== 'production' || !detail.takenOverById) ? <><Button variant="outline" className="production-remove-draft" disabled={submitting} onClick={() => setConfirmingRemove(true)}>Remove Draft</Button><Button variant="outline" disabled={submitting} onClick={editDraft}>{isManager && detail.recordedBy.id !== currentUser.id ? "Continue Draft" : "Edit Draft"}</Button><Button disabled={submitting} onClick={() => setConfirmingSubmit(true)}>Submit Production</Button></> : detail?.status === 'PENDING_CONFIRMATION' && canConfirm ? <Button disabled={!canFinalize} onClick={() => setConfirmingProduction(true)}>Confirm Production</Button> : undefined}>
      {error ? <Alert tone="error">{error}</Alert> : null}
      {detail ? <><div className="production-detail-meta"><p><span>Production Station</span>{detail.station.name}</p><p><span>Production Date</span>{detail.productionDate}</p><p><span>Recorded By</span>{detail.recordedBy.name}</p><p><span>Status</span>{productionStatusLabel(detail.status)}</p><p><span>Submitted</span>{detail.submittedAt ? formatManilaDateTime(detail.submittedAt) : '—'}</p><p><span>Production Note</span>{detail.productionNote || '—'}</p>{detail.confirmedBy ? <p><span>Confirmed By</span>{detail.confirmedBy.name}</p> : null}{detail.confirmedAt ? <p><span>Confirmed</span>{formatManilaDateTime(detail.confirmedAt)}</p> : null}{detail.confirmedAt ? <p><span>Overall Confirmation Note</span>{detail.confirmationNote || '—'}</p> : null}</div>
        {detail.status === 'PENDING_CONFIRMATION' && canConfirm ? <div className="production-confirmation-grid"><section aria-label="Product readiness">
          {hasPriceIssues ? <Alert tone="warning">Each Product needs one active selling price above zero at this Station before you can confirm.</Alert> : null}
          <Table rows={detail.items ?? []} rowKey={(line) => String(line.id)} emptyMessage="No Products." columns={[
            { key: 'product', header: 'Product', render: (line) => line.itemName },
            { key: 'approval', header: 'Product Status', render: (line) => <>{!line.productActive ? 'Inactive Product' : line.approvalStatus === 'PENDING' ? 'Pending Approval' : 'Approved Product'}{line.currentUnit?.toUpperCase() !== line.unit.toUpperCase() ? <div>Unit mismatch: reported {line.unit}, current {line.currentUnit ?? 'unavailable'}</div> : null}</> },
            { key: 'price', header: 'Current Station Selling Price', render: (line) => line.priceConflict ? 'Conflicting prices' : line.currentSellingPrice ? `₱${line.currentSellingPrice} / ${line.currentUnit}` : 'No Selling Price' },
            { key: 'actions', header: 'Actions', render: (line) => <><Button variant="ghost" disabled={submitting} onClick={() => void openProductReview(line.itemId)}>Review Product</Button>{line.productActive && line.approvalStatus === 'APPROVED' && !line.priceConflict && line.currentSellingPrice == null ? <Button variant="ghost" disabled={submitting} onClick={() => setReview({ item: null, priceItemId: line.itemId })}>Set Selling Price</Button> : null}</> }
          ]} />
        </section>
        {blockedProducts.length > 0 ? <p>Resolve inactive, pending, or mismatched Products before confirming.</p> : null}
        {incompleteVerification ? <p>Verify every quantity and enter a note for each shortage or overage.</p> : null}
        <div><Button variant="danger" disabled={submitting} onClick={() => setConfirmation((entries) => entries.map((entry) => ({ ...entry, quantityConfirmed: detail.items?.find((line) => line.id === entry.id)?.quantityReported ?? '' })))}>Match Reported Quantities</Button></div>
        <div className="production-confirmation-table"><Table columns={confirmationColumns} rows={detail.items ?? []} rowKey={(row) => String(row.id)} emptyMessage="No Production items." /></div><div className="production-confirmation-overall"><Label htmlFor="confirmation-note">Overall Confirmation Note</Label><Input id="confirmation-note" value={confirmationNote} onChange={(event) => setConfirmationNote(event.target.value)} /></div></div> : <Table columns={detailColumns} rows={detail.items ?? []} rowKey={(row) => String(row.id)} emptyMessage="No Production items." />}</> : null}
    </Modal>
    <Modal open={confirmingRemove} title="Remove Production Draft?" onClose={() => !submitting && setConfirmingRemove(false)} actions={<Button variant="danger" disabled={submitting} onClick={() => void removeDraft()}>Remove Draft</Button>}>
      <p>This permanently removes the draft and its selected products.</p>
    </Modal>
    <Modal open={confirmingSubmit} title="Submit Production?" onClose={() => !submitting && setConfirmingSubmit(false)} actions={<Button disabled={submitting} onClick={() => void submitDraft()}>{submitting ? 'Submitting…' : 'Submit Production'}</Button>}><p>The Production Station, Products, and reported quantities will be frozen. An authorized reviewer will confirm the report.</p></Modal>
    {detail && review ? <ProductionReviewAction production={detail} {...review} unitSuggestions={unitSuggestions} onClose={() => setReview(null)} onRefresh={async () => setDetail(await loadProduction(detail.id))} /> : null}
    <Modal open={confirmingProduction} title="Confirm Production?" onClose={() => !submitting && setConfirmingProduction(false)} actions={<Button disabled={!canFinalize} onClick={() => void finalizeConfirmation()}>{submitting ? 'Confirming…' : 'Confirm Production'}</Button>}>
      <p>Confirmed quantities will be added to Station Inventory. The Production record will become final and read-only.</p>
    </Modal>
  </section>
}
