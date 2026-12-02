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
import { createDelivery, loadDeliveries, loadDelivery, loadDeliveryOptions, receiveDelivery, submitDelivery, updateDelivery } from '../services/itemDeliveryService'
import type { DeliveryList, DeliveryOptions, DeliveryStatus, ItemDelivery } from '../types/itemDelivery'
import './item-deliveries-page.css'

type CartLine = DeliveryOptions['items'][number] & { quantity: string }
type ReceiptLine = { id: number; quantityReceived: string; receiverNote: string }
const EMPTY: DeliveryList = { deliveries: [], currentPage: 1, lastPage: 1, total: 0 }
const NO_OPTIONS: DeliveryOptions = { stations: [], items: [] }
const validSent = (value: string) => /^\d{1,9}(\.\d{1,2})?$/.test(value) && Number(value) > 0
const validReceived = (value: string) => /^\d{1,9}(\.\d{1,2})?$/.test(value)
const deliveryStatusLabel = (status: DeliveryStatus) => ({ DRAFT: 'Draft', PENDING_RECEIPT: 'Pending Receipt', RECEIVED: 'Received', RECEIVED_WITH_VARIANCE: 'Received with Variance' })[status]
const receivedPreview = (sent: string, received: string) => {
  if (!validReceived(received)) return null
  const toCents = (value: string) => { const [whole, fraction = ''] = value.split('.'); return Number(whole) * 100 + Number(fraction.padEnd(2, '0')) }
  const variance = toCents(received) - toCents(sent)
  return { result: variance < 0 ? 'SHORT' : variance > 0 ? 'OVER' : 'MATCH', variance: `${variance > 0 ? '+' : ''}${(variance / 100).toFixed(2)}` }
}

export function ItemDeliveriesPage() {
  const [searchParams, setSearchParams] = useSearchParams()
  const { currentUser } = useAuth()
  const canSend = currentUser?.role === 'admin' || currentUser?.role === 'production'
  const canReceive = currentUser?.role === 'admin' || currentUser?.role === 'manager'
  const [list, setList] = useState(EMPTY)
  const [options, setOptions] = useState(NO_OPTIONS)
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [pageSize, setPageSize] = useState<AdminPageSize>(10)
  const [stationId, setStationId] = useState('')
  const [itemSearchInput, setItemSearchInput] = useState('')
  const [itemSearch, setItemSearch] = useState('')
  const [senderNote, setSenderNote] = useState('')
  const [cart, setCart] = useState<CartLine[]>([])
  const [creating, setCreating] = useState(false)
  const [editingId, setEditingId] = useState<number | null>(null)
  const [detail, setDetail] = useState<ItemDelivery | null>(null)
  const [confirmingSubmit, setConfirmingSubmit] = useState(false)
  const [confirmingReceipt, setConfirmingReceipt] = useState(false)
  const [receipt, setReceipt] = useState<ReceiptLine[]>([])
  const [receiverNote, setReceiverNote] = useState('')
  const [loading, setLoading] = useState(true)
  const [submitting, setSubmitting] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const refresh = useCallback(async (signal?: AbortSignal) => { setLoading(true); setError(null); try { setList(await loadDeliveries(search, '', page, pageSize, signal)) } catch (failure) { if (!signal?.aborted) setError(getUserFacingApiMessage(failure)) } finally { if (!signal?.aborted) setLoading(false) } }, [search, page, pageSize])
  useEffect(() => { const timer = window.setTimeout(() => { setPage(1); setSearch(searchInput.trim()) }, 350); return () => window.clearTimeout(timer) }, [searchInput])
  useEffect(() => { const controller = new AbortController(); void refresh(controller.signal); return () => controller.abort() }, [refresh])
  useEffect(() => { const timer = window.setTimeout(() => setItemSearch(itemSearchInput.trim()), 300); return () => window.clearTimeout(timer) }, [itemSearchInput])
  useEffect(() => { if (!canSend) return; const controller = new AbortController(); void loadDeliveryOptions('', itemSearch, controller.signal).then(setOptions).catch((failure) => { if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure)) }); return () => controller.abort() }, [canSend, itemSearch])
  useEffect(() => {
    const id = Number(searchParams.get('delivery'))
    if (!Number.isInteger(id) || id < 1) return
    const controller = new AbortController()
    void loadDelivery(id, controller.signal).then((value) => {
      setDetail(value)
      setReceipt((value.items ?? []).map((line) => ({ id: line.id, quantityReceived: line.quantitySent, receiverNote: '' })))
      setSearchParams({}, { replace: true })
    }).catch((failure) => { if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure)) })
    return () => controller.abort()
  }, [searchParams, setSearchParams])

  async function view(row: ItemDelivery) { try { const value = await loadDelivery(row.id); setDetail(value); setReceipt((value.items ?? []).map((line) => ({ id: line.id, quantityReceived: line.quantitySent, receiverNote: '' }))); setReceiverNote('') } catch (failure) { setError(getUserFacingApiMessage(failure)) } }
  async function saveDraft() {
    if (!stationId || cart.length === 0 || cart.some((line) => !validSent(line.quantity))) { setError('Choose a Station and enter a positive quantity with no more than two decimals for every selected item.'); return }
    setSubmitting(true); try { const value = editingId ? await updateDelivery(editingId, Number(stationId), senderNote, cart.map((line) => ({ itemId: line.id, quantity: line.quantity }))) : await createDelivery(Number(stationId), senderNote, cart.map((line) => ({ itemId: line.id, quantity: line.quantity }))); setCreating(false); setEditingId(null); setDetail(value); setCart([]); setSenderNote(''); await refresh() } catch (failure) { setError(getUserFacingApiMessage(failure)) } finally { setSubmitting(false) }
  }
  function editDraft() {
    if (!detail?.items) return
    setStationId(String(detail.station.id)); setSenderNote(detail.senderNote ?? ''); setItemSearchInput('')
    setCart(detail.items.map((line) => ({ id: line.itemId, item_code: line.itemCode, name: line.itemName, units_backup: line.unit, quantity: line.quantitySent })))
    setEditingId(detail.id); setDetail(null); setCreating(true); setError(null)
  }
  async function submitDraft() { if (!detail) return; const id = detail.id; setSubmitting(true); try { setDetail(await submitDelivery(id)); await refresh() } catch (failure) { setError(getUserFacingApiMessage(failure)); try { setDetail(await loadDelivery(id)) } catch { /* Keep the current detail if refresh also fails. */ } } finally { setSubmitting(false); setConfirmingSubmit(false) } }
  async function confirmReceipt() {
    if (!detail || receipt.some((line) => !validReceived(line.quantityReceived))) { setError('Received quantities must be zero or greater and use no more than two decimal places.'); setConfirmingReceipt(false); return }
    const detailLines = detail.items ?? []
    if (receipt.some((line) => receivedPreview(detailLines.find((item) => item.id === line.id)?.quantitySent ?? '0', line.quantityReceived)?.result !== 'MATCH' && !line.receiverNote.trim())) { setError('A Receiver Note is required for every Short or Over item.'); setConfirmingReceipt(false); return }
    const id = detail.id
    setSubmitting(true); try { setDetail(await receiveDelivery(id, receiverNote, receipt)); await refresh() } catch (failure) { setError(getUserFacingApiMessage(failure)); try { setDetail(await loadDelivery(id)) } catch { /* Keep the current detail if refresh also fails. */ } } finally { setSubmitting(false); setConfirmingReceipt(false) }
  }

  const columns: TableColumn<ItemDelivery>[] = [
    { key: 'number', header: 'Delivery No.', render: (row) => row.deliveryNumber },
    { key: 'station', header: 'Station', render: (row) => row.station.name },
    { key: 'sender', header: 'Sender', render: (row) => row.deliveredBy.name },
    { key: 'status', header: 'Status', render: (row) => deliveryStatusLabel(row.status) },
    { key: 'date', header: 'Created', render: (row) => formatManilaDateTime(row.deliveredAt) },
    { key: 'receiver', header: 'Received By', render: (row) => row.receivedBy?.name ?? '—' },
    { key: 'view', header: 'View', align: 'center', render: (row) => <Button className="table-icon-action" variant="outline" aria-label={`View ${row.deliveryNumber}`} onClick={() => void view(row)} icon={<AppIcons.view size={iconSize} />} /> }
  ]
  const availableColumns: TableColumn<DeliveryOptions['items'][number]>[] = [
    { key: 'select', header: '', render: (row) => <input type="checkbox" aria-label={`Select ${row.name}`} checked={cart.some((line) => line.id === row.id)} onChange={(event) => setCart((current) => event.target.checked ? [...current, { ...row, quantity: '1' }] : current.filter((line) => line.id !== row.id))} /> },
    { key: 'item', header: 'Item', render: (row) => row.name },
    { key: 'code', header: 'Item Code', render: (row) => row.item_code },
    { key: 'unit', header: 'Unit', render: (row) => row.units_backup }
  ]
  const selectedColumns: TableColumn<CartLine>[] = [
    { key: 'item', header: 'Item', render: (row) => row.name }, { key: 'code', header: 'Item Code', render: (row) => row.item_code }, { key: 'unit', header: 'Unit', render: (row) => row.units_backup },
    { key: 'qty', header: 'Quantity Sent', render: (row) => <Input className="delivery-quantity-input" value={row.quantity} aria-label={`Quantity sent for ${row.name}`} onChange={(event) => setCart((current) => current.map((line) => line.id === row.id ? { ...line, quantity: event.target.value } : line))} /> },
    { key: 'remove', header: 'Action', render: (row) => <Button className="delivery-remove-action" variant="ghost" onClick={() => setCart((current) => current.filter((line) => line.id !== row.id))}>Remove</Button> }
  ]
  const detailColumns: TableColumn<NonNullable<ItemDelivery['items']>[number]>[] = [
    { key: 'code', header: 'Item Code', render: (row) => row.itemCode }, { key: 'item', header: 'Item', render: (row) => row.itemName }, { key: 'unit', header: 'Unit', render: (row) => row.unit },
    { key: 'sent', header: 'Sent', render: (row) => formatQuantity(row.quantitySent) }, { key: 'received', header: 'Received', render: (row) => row.quantityReceived === null ? '—' : formatQuantity(row.quantityReceived) },
    { key: 'variance', header: 'Variance', render: (row) => row.variance === null ? '—' : `${row.result === 'OVER' ? '+' : ''}${formatQuantity(row.variance)}` }, { key: 'result', header: 'Result', render: (row) => row.result ?? 'Awaiting receipt' },
    { key: 'note', header: 'Receiver Note', render: (row) => row.receiverNote ?? '—' }
  ]
  const receiptColumns: TableColumn<NonNullable<ItemDelivery['items']>[number]>[] = [
    { key: 'item', header: 'Item', render: (row) => row.itemName },
    { key: 'sent', header: 'Sent Quantity', render: (row) => `${formatQuantity(row.quantitySent)} ${row.unit}` },
    { key: 'received', header: 'Quantity Received', render: (row) => <Input aria-label={`Quantity received for ${row.itemName}`} value={receipt.find((item) => item.id === row.id)?.quantityReceived ?? ''} onChange={(event) => setReceipt((current) => current.map((item) => item.id === row.id ? { ...item, quantityReceived: event.target.value } : item))} /> },
    { key: 'variance', header: 'Variance', render: (row) => { const preview = receivedPreview(row.quantitySent, receipt.find((item) => item.id === row.id)?.quantityReceived ?? ''); return preview ? `${preview.result} ${preview.variance}` : 'Enter quantity' } },
    { key: 'note', header: 'Receiver Note', render: (row) => { const current = receipt.find((item) => item.id === row.id); const preview = receivedPreview(row.quantitySent, current?.quantityReceived ?? ''); const required = preview?.result === 'SHORT' || preview?.result === 'OVER'; return <Input aria-label={`Receiver note for ${row.itemName}${required ? ' (required)' : ''}`} value={current?.receiverNote ?? ''} placeholder={required ? 'Required for variance' : 'Optional'} onChange={(event) => setReceipt((items) => items.map((item) => item.id === row.id ? { ...item, receiverNote: event.target.value } : item))} /> } }
  ]

  return <section className="page item-deliveries-page"><header className="page__header"><div><h1 className="page__title">Item Delivery</h1><p className="page__description">{currentUser?.role === 'manager' ? `Station: ${currentUser.station?.name ?? 'Not assigned'}` : currentUser?.role === 'production' ? 'Prepare Drafts and submit Deliveries to target Stations.' : 'Create Drafts, submit for receipt, and post actual received quantities.'}</p></div>{canSend ? <Button onClick={() => { setCreating(true); setEditingId(null); setStationId(''); setCart([]); setSenderNote(''); setItemSearchInput(''); setError(null) }} icon={<AppIcons.add size={iconSize} />}>New Delivery</Button> : null}</header>
    <SearchField value={searchInput} onChange={setSearchInput} onClear={() => setSearchInput('')} placeholder="Search Delivery number, Station, or sender..." label="Search Deliveries" />
    {error ? <Alert tone="error">{error}</Alert> : null}
    {loading ? <LoadingState label="Loading Deliveries…" /> : <><Table columns={columns} rows={list.deliveries} rowKey={(row) => String(row.id)} emptyMessage="No Deliveries found." /><Pagination currentPage={list.currentPage} lastPage={list.lastPage} label="Delivery" onPageChange={setPage} pageSize={pageSize} onPageSizeChange={(value) => { setPageSize(value); setPage(1) }} /></>}

    <Modal open={creating} size="large" title={editingId ? 'Edit Delivery Draft' : 'New Delivery Draft'} onClose={() => !submitting && setCreating(false)} actions={<Button disabled={submitting} onClick={() => void saveDraft()}>Save Draft</Button>}>
      <div className="delivery-form"><div><Label htmlFor="delivery-station" required>Target Station</Label><select id="delivery-station" className="ui-input" value={stationId} onChange={(event) => setStationId(event.target.value)}><option value="">Select Station</option>{options.stations.map((station) => <option key={station.id} value={station.id}>{station.name}</option>)}</select></div></div>
      <div className="delivery-item-search"><span className="ui-label">Search Items</span><SearchField value={itemSearchInput} onChange={setItemSearchInput} onClear={() => setItemSearchInput('')} placeholder="Search Item code or name..." label="Search Delivery Items" /></div>
      <div className="delivery-workspace"><section className="delivery-workspace__available"><h3>Available Items</h3><Table columns={availableColumns} rows={options.items} rowKey={(row) => String(row.id)} emptyMessage="No available items." /></section><section className="delivery-workspace__selected"><h3>Selected Items</h3><Table columns={selectedColumns} rows={cart} rowKey={(row) => String(row.id)} emptyMessage="No items selected." /></section></div>
      <div className="delivery-note"><Label htmlFor="sender-note">Sender Note</Label><Input id="sender-note" value={senderNote} onChange={(event) => setSenderNote(event.target.value)} /></div>
    </Modal>

    <Modal open={detail !== null} size="wide" title={detail?.deliveryNumber ?? 'Delivery Details'} onClose={() => !submitting && setDetail(null)} actions={detail?.status === 'DRAFT' && canSend ? <><Button variant="outline" disabled={submitting} onClick={editDraft}>Edit Draft</Button><Button disabled={submitting} onClick={() => setConfirmingSubmit(true)}>Submit Delivery</Button></> : detail?.status === 'PENDING_RECEIPT' && canReceive ? <Button disabled={submitting} onClick={() => setConfirmingReceipt(true)}>Confirm Receipt</Button> : undefined}>
      {detail ? <><div className="delivery-detail-meta"><p><span>Station</span>{detail.station.name}</p><p><span>Sender</span>{detail.deliveredBy.name}</p><p><span>Status</span>{deliveryStatusLabel(detail.status)}</p><p><span>Submitted</span>{detail.submittedAt ? formatManilaDateTime(detail.submittedAt) : '—'}</p><p><span>Sender Note</span>{detail.senderNote || '—'}</p>{detail.receivedBy ? <p><span>Receiver</span>{detail.receivedBy.name}</p> : null}{detail.receivedAt ? <p><span>Received</span>{formatManilaDateTime(detail.receivedAt)}</p> : null}{detail.receivedAt ? <p><span>Overall Receiver Note</span>{detail.receiverNote || '—'}</p> : null}</div>
        {detail.status === 'PENDING_RECEIPT' && canReceive ? <div className="delivery-receipt-grid"><div className="delivery-receipt-table"><Table columns={receiptColumns} rows={detail.items ?? []} rowKey={(row) => String(row.id)} emptyMessage="No Delivery items." /></div><div className="delivery-receipt-overall"><Label htmlFor="receiver-note">Overall Receiver Note</Label><Input id="receiver-note" value={receiverNote} onChange={(event) => setReceiverNote(event.target.value)} /></div></div> : <Table columns={detailColumns} rows={detail.items ?? []} rowKey={(row) => String(row.id)} emptyMessage="No Delivery items." />}</> : null}
    </Modal>
    <Modal open={confirmingSubmit} title="Submit Delivery?" onClose={() => !submitting && setConfirmingSubmit(false)} actions={<Button disabled={submitting} onClick={() => void submitDraft()}>{submitting ? 'Submitting…' : 'Submit Delivery'}</Button>}><p>Target Station, Items, and sent quantities will be frozen. The destination Manager or an Admin will confirm receipt.</p></Modal>
    <Modal open={confirmingReceipt} title="Confirm Delivery Receipt?" onClose={() => !submitting && setConfirmingReceipt(false)} actions={<Button disabled={submitting} onClick={() => void confirmReceipt()}>{submitting ? 'Confirming…' : 'Confirm Receipt'}</Button>}><p>This finalizes the Delivery and posts the entered received quantities to Station inventory.</p></Modal>
  </section>
}
