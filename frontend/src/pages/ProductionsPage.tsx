import { useCallback, useEffect, useState } from 'react'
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
import { formatManilaDateTime } from '../lib/dateTime'
import { AppIcons, iconSize } from '../lib/icons'
import { formatQuantity } from '../lib/posCalculations'
import { getUserFacingApiMessage } from '../services/apiClient'
import { confirmProduction, createProduction, loadProduction, loadProductionOptions, loadProductions, submitProduction, updateProduction } from '../services/productionService'
import type { Production, ProductionList, ProductionOptions, ProductionStatus } from '../types/production'
import './productions-page.css'

type CartLine = ProductionOptions['items'][number] & { quantity: string }
type ConfirmationLine = { id: number; quantityConfirmed: string; confirmationNote: string }
const EMPTY: ProductionList = { productions: [], currentPage: 1, lastPage: 1, total: 0 }
const NO_OPTIONS: ProductionOptions = { stations: [], items: [] }
const validReported = (value: string) => /^\d{1,9}(\.\d{1,2})?$/.test(value) && Number(value) > 0
const validConfirmed = (value: string) => /^\d{1,9}(\.\d{1,2})?$/.test(value)
const productionStatusLabel = (status: ProductionStatus) => ({ DRAFT: 'Draft', PENDING_CONFIRMATION: 'Pending Confirmation', CONFIRMED: 'Confirmed', CONFIRMED_WITH_VARIANCE: 'Confirmed with Variance' })[status]
const confirmationPreview = (reported: string, confirmed: string) => {
  if (!validConfirmed(confirmed)) return null
  const toCents = (value: string) => { const [whole, fraction = ''] = value.split('.'); return Number(whole) * 100 + Number(fraction.padEnd(2, '0')) }
  const variance = toCents(confirmed) - toCents(reported)
  return { result: variance < 0 ? 'SHORT' : variance > 0 ? 'OVER' : 'MATCH', variance: `${variance > 0 ? '+' : ''}${(variance / 100).toFixed(2)}` }
}

export function ProductionsPage() {
  const [searchParams, setSearchParams] = useSearchParams()
  const { currentUser } = useAuth()
  const canSend = currentUser?.role === 'admin' || currentUser?.role === 'production'
  const canConfirm = currentUser?.role === 'admin' || currentUser?.role === 'costing'
  const [list, setList] = useState(EMPTY)
  const [options, setOptions] = useState(NO_OPTIONS)
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [pageSize, setPageSize] = useState<AdminPageSize>(10)
  const [stationId, setStationId] = useState('')
  const [itemSearchInput, setItemSearchInput] = useState('')
  const [itemSearch, setItemSearch] = useState('')
  const [productionNote, setProductionNote] = useState('')
  const [cart, setCart] = useState<CartLine[]>([])
  const [creating, setCreating] = useState(false)
  const [editingId, setEditingId] = useState<number | null>(null)
  const [detail, setDetail] = useState<Production | null>(null)
  const [confirmingSubmit, setConfirmingSubmit] = useState(false)
  const [confirmingProduction, setConfirmingProduction] = useState(false)
  const [confirmation, setConfirmation] = useState<ConfirmationLine[]>([])
  const [confirmationNote, setConfirmationNote] = useState('')
  const [loading, setLoading] = useState(true)
  const [submitting, setSubmitting] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const refresh = useCallback(async (signal?: AbortSignal) => { setLoading(true); setError(null); try { setList(await loadProductions(search, '', page, pageSize, signal)) } catch (failure) { if (!signal?.aborted) setError(getUserFacingApiMessage(failure)) } finally { if (!signal?.aborted) setLoading(false) } }, [search, page, pageSize])
  useEffect(() => { const timer = window.setTimeout(() => { setPage(1); setSearch(searchInput.trim()) }, 350); return () => window.clearTimeout(timer) }, [searchInput])
  useEffect(() => { const controller = new AbortController(); void refresh(controller.signal); return () => controller.abort() }, [refresh])
  useEffect(() => { const timer = window.setTimeout(() => setItemSearch(itemSearchInput.trim()), 300); return () => window.clearTimeout(timer) }, [itemSearchInput])
  useEffect(() => { if (!canSend) return; const controller = new AbortController(); void loadProductionOptions('', itemSearch, controller.signal).then((value) => { setOptions(value); if (currentUser?.role === 'production' && value.stations[0]) setStationId(String(value.stations[0].id)) }).catch((failure) => { if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure)) }); return () => controller.abort() }, [canSend, currentUser?.role, itemSearch])
  useEffect(() => {
    const id = Number(searchParams.get('production'))
    if (!Number.isInteger(id) || id < 1) return
    const controller = new AbortController()
    void loadProduction(id, controller.signal).then((value) => {
      setDetail(value)
      setConfirmation((value.items ?? []).map((line) => ({ id: line.id, quantityConfirmed: line.quantityReported, confirmationNote: '' })))
      setSearchParams({}, { replace: true })
    }).catch((failure) => { if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure)) })
    return () => controller.abort()
  }, [searchParams, setSearchParams])

  async function view(row: Production) { try { const value = await loadProduction(row.id); setDetail(value); setConfirmation((value.items ?? []).map((line) => ({ id: line.id, quantityConfirmed: line.quantityReported, confirmationNote: '' }))); setConfirmationNote('') } catch (failure) { setError(getUserFacingApiMessage(failure)) } }
  async function saveDraft() {
    if (!stationId || cart.length === 0 || cart.some((line) => !validReported(line.quantity))) { setError('Choose a Production Station and enter a positive reported quantity with no more than two decimals for every selected Product.'); return }
    setSubmitting(true); try { const value = editingId ? await updateProduction(editingId, Number(stationId), productionNote, cart.map((line) => ({ itemId: line.id, quantity: line.quantity }))) : await createProduction(Number(stationId), productionNote, cart.map((line) => ({ itemId: line.id, quantity: line.quantity }))); setCreating(false); setEditingId(null); setDetail(value); setCart([]); setProductionNote(''); await refresh() } catch (failure) { setError(getUserFacingApiMessage(failure)) } finally { setSubmitting(false) }
  }
  function editDraft() {
    if (!detail?.items) return
    setStationId(String(detail.station.id)); setProductionNote(detail.productionNote ?? ''); setItemSearchInput('')
    setCart(detail.items.map((line) => ({ id: line.itemId, item_code: line.itemCode, name: line.itemName, units_backup: line.unit, quantity: line.quantityReported })))
    setEditingId(detail.id); setDetail(null); setCreating(true); setError(null)
  }
  async function submitDraft() { if (!detail) return; const id = detail.id; setSubmitting(true); try { setDetail(await submitProduction(id)); await refresh() } catch (failure) { setError(getUserFacingApiMessage(failure)); try { setDetail(await loadProduction(id)) } catch { /* Keep the current detail if refresh also fails. */ } } finally { setSubmitting(false); setConfirmingSubmit(false) } }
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
    { key: 'date', header: 'Recorded', render: (row) => formatManilaDateTime(row.recordedAt) },
    { key: 'confirmer', header: 'Confirmed By', render: (row) => row.confirmedBy?.name ?? '—' },
    { key: 'view', header: 'View', align: 'center', render: (row) => <Button className="table-icon-action" variant="outline" aria-label={`View ${row.productionNumber}`} onClick={() => void view(row)} icon={<AppIcons.view size={iconSize} />} /> }
  ]
  const availableColumns: TableColumn<ProductionOptions['items'][number]>[] = [
    { key: 'select', header: '', render: (row) => <input type="checkbox" aria-label={`Select ${row.name}`} checked={cart.some((line) => line.id === row.id)} onChange={(event) => setCart((current) => event.target.checked ? [...current, { ...row, quantity: '1' }] : current.filter((line) => line.id !== row.id))} /> },
    { key: 'item', header: 'Item', render: (row) => row.name },
    { key: 'code', header: 'Item Code', render: (row) => row.item_code },
    { key: 'unit', header: 'Unit', render: (row) => row.units_backup }
  ]
  const selectedColumns: TableColumn<CartLine>[] = [
    { key: 'item', header: 'Item', render: (row) => row.name }, { key: 'code', header: 'Item Code', render: (row) => row.item_code }, { key: 'unit', header: 'Unit', render: (row) => row.units_backup },
    { key: 'qty', header: 'Quantity Produced', render: (row) => <Input className="production-quantity-input" value={row.quantity} aria-label={`Quantity produced for ${row.name}`} onChange={(event) => setCart((current) => current.map((line) => line.id === row.id ? { ...line, quantity: event.target.value } : line))} /> },
    { key: 'remove', header: 'Action', render: (row) => <Button className="production-remove-action" variant="ghost" onClick={() => setCart((current) => current.filter((line) => line.id !== row.id))}>Remove</Button> }
  ]
  const detailColumns: TableColumn<NonNullable<Production['items']>[number]>[] = [
    { key: 'code', header: 'Item Code', render: (row) => row.itemCode }, { key: 'item', header: 'Item', render: (row) => row.itemName }, { key: 'unit', header: 'Unit', render: (row) => row.unit },
    { key: 'reported', header: 'Reported', render: (row) => formatQuantity(row.quantityReported) }, { key: 'confirmed', header: 'Confirmed', render: (row) => row.quantityConfirmed === null ? '—' : formatQuantity(row.quantityConfirmed) },
    { key: 'variance', header: 'Variance', render: (row) => row.variance === null ? '—' : `${row.result === 'OVER' ? '+' : ''}${formatQuantity(row.variance)}` }, { key: 'result', header: 'Result', render: (row) => row.result ?? 'Awaiting confirmation' },
    { key: 'note', header: 'Confirmation Note', render: (row) => row.confirmationNote ?? '—' }
  ]
  const confirmationColumns: TableColumn<NonNullable<Production['items']>[number]>[] = [
    { key: 'item', header: 'Item', render: (row) => row.itemName },
    { key: 'reported', header: 'Reported Quantity', render: (row) => `${formatQuantity(row.quantityReported)} ${row.unit}` },
    { key: 'confirmed', header: 'Confirmed Quantity', render: (row) => <Input aria-label={`Confirmed quantity for ${row.itemName}`} value={confirmation.find((item) => item.id === row.id)?.quantityConfirmed ?? ''} onChange={(event) => setConfirmation((current) => current.map((item) => item.id === row.id ? { ...item, quantityConfirmed: event.target.value } : item))} /> },
    { key: 'variance', header: 'Variance', render: (row) => { const preview = confirmationPreview(row.quantityReported, confirmation.find((item) => item.id === row.id)?.quantityConfirmed ?? ''); return preview ? `${preview.result} ${preview.variance}` : 'Enter quantity' } },
    { key: 'note', header: 'Confirmation Note', render: (row) => { const current = confirmation.find((item) => item.id === row.id); const preview = confirmationPreview(row.quantityReported, current?.quantityConfirmed ?? ''); const required = preview?.result === 'SHORT' || preview?.result === 'OVER'; return <Input aria-label={`Confirmation note for ${row.itemName}${required ? ' (required)' : ''}`} value={current?.confirmationNote ?? ''} placeholder={required ? 'Required for variance' : 'Optional'} onChange={(event) => setConfirmation((items) => items.map((item) => item.id === row.id ? { ...item, confirmationNote: event.target.value } : item))} /> } }
  ]

  return <section className="page productions-page"><header className="page__header"><div><h1 className="page__title">Production</h1><p className="page__description">{currentUser?.role === 'costing' ? `Confirm reported Production for ${currentUser.station?.name ?? 'your Station'}.` : currentUser?.role === 'production' ? `Record Production for ${currentUser.station?.name ?? 'your assigned Station'}.` : 'Record and review Station Production.'}</p></div>{canSend ? <Button onClick={() => { setCreating(true); setEditingId(null); setStationId(currentUser?.role === 'production' && currentUser.station ? String(currentUser.station.id) : ''); setCart([]); setProductionNote(''); setItemSearchInput(''); setError(null) }} icon={<AppIcons.add size={iconSize} />}>New Production</Button> : null}</header>
    <SearchField value={searchInput} onChange={setSearchInput} onClear={() => setSearchInput('')} placeholder="Search Production number, Station, or recorder..." label="Search Production" />
    {error ? <Alert tone="error">{error}</Alert> : null}
    {loading ? <LoadingState label="Loading Production…" /> : <><Table columns={columns} rows={list.productions} rowKey={(row) => String(row.id)} emptyMessage="No Production records found." /><Pagination currentPage={list.currentPage} lastPage={list.lastPage} label="Production" onPageChange={setPage} pageSize={pageSize} onPageSizeChange={(value) => { setPageSize(value); setPage(1) }} /></>}

    <Modal open={creating} size="large" title={editingId ? 'Edit Production Draft' : 'New Production Draft'} onClose={() => !submitting && setCreating(false)} actions={<Button disabled={submitting} onClick={() => void saveDraft()}>Save Draft</Button>}>
      <div className="production-form"><div><Label htmlFor="production-station" required>Production Station</Label><select id="production-station" className="ui-input" value={stationId} disabled={currentUser?.role === 'production'} onChange={(event) => setStationId(event.target.value)}><option value="">Select Station</option>{options.stations.map((station) => <option key={station.id} value={station.id}>{station.name}</option>)}</select></div></div>
      <div className="production-item-search"><span className="ui-label">Search Products</span><SearchField value={itemSearchInput} onChange={setItemSearchInput} onClear={() => setItemSearchInput('')} placeholder="Search Product code or name..." label="Search Production Products" /></div>
      <div className="production-workspace"><section className="production-workspace__available"><h3>Available Products</h3><Table columns={availableColumns} rows={options.items} rowKey={(row) => String(row.id)} emptyMessage="No available Products." /></section><section className="production-workspace__selected"><h3>Selected Products</h3><Table columns={selectedColumns} rows={cart} rowKey={(row) => String(row.id)} emptyMessage="No Products selected." /></section></div>
      <div className="production-note"><Label htmlFor="production-note">Production Note</Label><Input id="production-note" value={productionNote} onChange={(event) => setProductionNote(event.target.value)} /></div>
    </Modal>

    <Modal open={detail !== null} size="wide" title={detail?.productionNumber ?? 'Production Details'} onClose={() => !submitting && setDetail(null)} actions={detail?.status === 'DRAFT' && canSend ? <><Button variant="outline" disabled={submitting} onClick={editDraft}>Edit Draft</Button><Button disabled={submitting} onClick={() => setConfirmingSubmit(true)}>Submit Production</Button></> : detail?.status === 'PENDING_CONFIRMATION' && canConfirm ? <Button disabled={submitting} onClick={() => setConfirmingProduction(true)}>Confirm Production</Button> : undefined}>
      {detail ? <><div className="production-detail-meta"><p><span>Production Station</span>{detail.station.name}</p><p><span>Recorded By</span>{detail.recordedBy.name}</p><p><span>Status</span>{productionStatusLabel(detail.status)}</p><p><span>Submitted</span>{detail.submittedAt ? formatManilaDateTime(detail.submittedAt) : '—'}</p><p><span>Production Note</span>{detail.productionNote || '—'}</p>{detail.confirmedBy ? <p><span>Confirmed By</span>{detail.confirmedBy.name}</p> : null}{detail.confirmedAt ? <p><span>Confirmed</span>{formatManilaDateTime(detail.confirmedAt)}</p> : null}{detail.confirmedAt ? <p><span>Overall Confirmation Note</span>{detail.confirmationNote || '—'}</p> : null}</div>
        {detail.status === 'PENDING_CONFIRMATION' && canConfirm ? <div className="production-confirmation-grid"><div className="production-confirmation-table"><Table columns={confirmationColumns} rows={detail.items ?? []} rowKey={(row) => String(row.id)} emptyMessage="No Production items." /></div><div className="production-confirmation-overall"><Label htmlFor="confirmation-note">Overall Confirmation Note</Label><Input id="confirmation-note" value={confirmationNote} onChange={(event) => setConfirmationNote(event.target.value)} /></div></div> : <Table columns={detailColumns} rows={detail.items ?? []} rowKey={(row) => String(row.id)} emptyMessage="No Production items." />}</> : null}
    </Modal>
    <Modal open={confirmingSubmit} title="Submit Production?" onClose={() => !submitting && setConfirmingSubmit(false)} actions={<Button disabled={submitting} onClick={() => void submitDraft()}>{submitting ? 'Submitting…' : 'Submit Production'}</Button>}><p>The Production Station, Products, and reported quantities will be frozen. Costing or an Admin will confirm the report.</p></Modal>
    <Modal open={confirmingProduction} title="Confirm Production?" onClose={() => !submitting && setConfirmingProduction(false)} actions={<Button disabled={submitting} onClick={() => void finalizeConfirmation()}>{submitting ? 'Confirming…' : 'Confirm Production'}</Button>}><p>This finalizes Production and posts the confirmed quantities to Station inventory.</p></Modal>
  </section>
}
