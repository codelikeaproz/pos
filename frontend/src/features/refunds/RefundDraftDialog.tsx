import { useEffect, useId, useMemo, useRef, useState, type ReactNode } from 'react'
import { Alert } from '../../components/feedback/Alert'
import { Modal } from '../../components/feedback/Modal'
import { Button } from '../../components/ui/Button'
import { Input } from '../../components/ui/Input'
import { Label } from '../../components/ui/Label'
import { Table, type TableColumn } from '../../components/ui/Table'
import { formatPrice, formatQuantity, quantityToHundredths } from '../../lib/posCalculations'
import { getUserFacingApiMessage } from '../../services/apiClient'
import { getAuthToken } from '../../services/authToken'
import { confirmRefundPayout, loadRefundDetail, postRefund, previewRefund } from '../../services/refundService'
import type { OrderDetail } from '../../types/order'
import type { RefundDetail, RefundEligibility, RefundIntent, RefundLine, RefundPreview, RefundSelection } from '../../types/refund'
import { buildSelection, quantityError } from './refundSelection'
import { pendingPayouts, pendingRefunds } from './refundIntents'
import { Badge } from '../../components/ui/Badge'
import { TransactionMetadata } from '../../components/ui/TransactionMetadata'
import { RefundPayoutBadge } from './RefundPayoutBadge'
import { cents, refundDocumentLabel, uncertainWrite, units } from './refundPresentation'

type Props = {
  order: OrderDetail
  eligibility: RefundEligibility | null
  onClose: () => void
  initialRecord?: RefundDetail
  onPosted: (refund: RefundDetail) => void
  onConfirmed: (refund: RefundDetail) => void
  onPrint: (refund: RefundDetail) => void
  printBusy: boolean
  printError: string | null
  onRefresh: () => void
  onHistory: () => void
  renderDetails?: (record: RefundDetail) => ReactNode
}

export function RefundDraftDialog({
  order, eligibility, initialRecord, onClose, onPosted, onConfirmed, onPrint, printBusy, printError, onRefresh, onHistory, renderDetails
}: Props) {
  const [scope, setScope] = useState<RefundSelection['scope']>('PARTIAL')
  const errorPrefix = useId()
  const [selected, setSelected] = useState<Record<number, string>>({})
  const [restock, setRestock] = useState<Record<number, string>>({})
  const [restocking, setRestocking] = useState(false)
  const [record, setRecord] = useState(initialRecord)
  const [reference, setReference] = useState('')
  const [acknowledged, setAcknowledged] = useState(false)
  const [reason, setReason] = useState('')
  const [preview, setPreview] = useState<{ selection: RefundSelection; value: RefundPreview } | null>(null)
  const [previewError, setPreviewError] = useState<string | null>(null)
  const [previewAttempt, setPreviewAttempt] = useState(0)
  const [error, setError] = useState<string | null>(null)
  const [reviewing, setReviewing] = useState(false)
  const [saving, setSaving] = useState(false)
  const [pending, setPending] = useState(() => pendingRefunds.get(order.id))
  const inFlight = useRef(false)
  const mounted = useRef(false)
  const selection = useMemo(() => buildSelection(eligibility, scope, selected, restock), [eligibility, scope, selected, restock])
  const verifiedPayout = record?.payout.status === 'PAID_OUT'
  const payoutIntent = record && !verifiedPayout ? pendingPayouts.get(record.id) : undefined
  const stage = record ? verifiedPayout ? 'completed' : 'handover' : pending ? 'recovery' : reviewing ? 'review' : 'selection'
  const stageHeading = useRef<HTMLHeadingElement>(null)
  useEffect(() => {
    if (stage !== 'selection') stageHeading.current?.focus()
  }, [stage])
  const currentPreview = preview?.selection === selection ? preview?.value : undefined

  useEffect(() => {
    mounted.current = true
    return () => { mounted.current = false }
  }, [])

  useEffect(() => {
    setPreview(null)
    setPreviewError(null)
    if (!selection || pending || record) return
    const controller = new AbortController()
    const token = getAuthToken()
    const timer = window.setTimeout(() => {
      void previewRefund(order.id, selection, controller.signal).then((value) => {
        if (!controller.signal.aborted && getAuthToken() === token) setPreview({ selection, value })
      }).catch((failure) => {
        if (!controller.signal.aborted && getAuthToken() === token) setPreviewError(getUserFacingApiMessage(failure))
      })
    }, 250)
    return () => { window.clearTimeout(timer); controller.abort() }
  }, [order.id, pending, previewAttempt, record, selection])

  async function submit(intent: RefundIntent, recovering: boolean): Promise<void> {
    const token = getAuthToken()
    if (inFlight.current || !token) return
    inFlight.current = true
    pendingRefunds.set(order.id, intent)
    setSaving(true)
    setError(null)
    try {
      const refund = await postRefund(order.id, intent)
      if (getAuthToken() !== token) return
      pendingRefunds.delete(order.id)
      if (mounted.current) {
        setPending(undefined)
        setRecord(refund)
        onPosted(refund)
      }
    } catch (failure) {
      if (getAuthToken() !== token) return
      if (recovering || uncertainWrite(failure)) {
        if (mounted.current) setPending(intent)
      } else {
        pendingRefunds.delete(order.id)
        if (mounted.current) {
          setPreview(null)
          setReviewing(false)
          onRefresh()
        }
      }
      if (mounted.current) setError(getUserFacingApiMessage(failure))
    } finally {
      inFlight.current = false
      if (mounted.current && getAuthToken() === token) setSaving(false)
    }
  }

  async function confirmHandover(): Promise<void> {
    const token = getAuthToken()
    if (!token || !record || inFlight.current || verifiedPayout) return
    if (!payoutIntent && (!record.payout.can_confirm || !acknowledged || !reference.trim())) return
    const intent = payoutIntent ?? { idempotency_key: crypto.randomUUID(), handover_reference: reference.trim() }
    inFlight.current = true
    pendingPayouts.set(record.id, intent)
    setSaving(true)
    setError(null)
    try {
      const current = payoutIntent ? await loadRefundDetail(record.id) : record
      if (!mounted.current || getAuthToken() !== token) return
      const saved = current.payout.status === 'PAID_OUT' ? current : await confirmRefundPayout(record.id, intent)
      if (getAuthToken() !== token) return
      pendingPayouts.delete(record.id)
      if (mounted.current) {
        setRecord(saved)
        onConfirmed(saved)
      }
    } catch (failure) {
      if (mounted.current && getAuthToken() === token) setError(getUserFacingApiMessage(failure))
    } finally {
      inFlight.current = false
      if (mounted.current && getAuthToken() === token) setSaving(false)
    }
  }

  const lines = eligibility?.lines.filter((line) => line.remaining_quantity > 0) ?? []
  const canRestock = eligibility?.restock_testing_enabled && lines.some((line) => !line.restock_block)
  const columns: TableColumn<RefundLine>[] = [
    { key: 'item', header: 'Item', render: (line) => <>{line.item_name}<small>{line.item_code} · {line.unit}</small></> },
    { key: 'price', header: 'Historical Unit Price', align: 'right', render: (line) => cents(line.historical_unit_price_cents) },
    { key: 'qty', header: 'Refundable Qty', align: 'right', render: (line) => units(line.remaining_quantity) },
    { key: 'selection', header: 'Refund Qty', render: (line) => {
      const id = line.order_item_id
      const quantity = scope === 'FULL' ? units(line.remaining_quantity) : selected[id] ?? ''
      const message = quantityError(quantityToHundredths(quantity.trim() || '0'), BigInt(line.remaining_quantity), 'refund')
      const errorId = `${errorPrefix}-refund-${id}`
      return <div className="refund-quantity-field">
        <Input aria-label={'Refund quantity for ' + line.item_name} inputMode="decimal" maxLength={13} value={quantity} placeholder="0"
          error={Boolean(message)} shakeOnError aria-describedby={message ? errorId : undefined}
          onChange={(event) => {
            const value = event.target.value
            const quantities = scope === 'FULL' ? Object.fromEntries(lines.map((item) => [item.order_item_id, units(item.remaining_quantity)])) : selected
            setScope('PARTIAL')
            setSelected({ ...quantities, [id]: value })
            if (!value.trim() || Number(value) === 0) setRestock((previous) => ({ ...previous, [id]: '' }))
          }} />
        {message ? <small id={errorId}>{message}</small> : null}
      </div>
    } },
    ...restocking ? [{ key: 'restock', header: 'Restock Qty', render: (line: RefundLine) => {
      if (line.restock_block) return <small>{line.restock_block}</small>
      const id = line.order_item_id
      const value = restock[id] ?? ''
      const refundUnits = scope === 'FULL' ? BigInt(line.remaining_quantity) : quantityToHundredths(selected[id] ?? '')
      const disabled = refundUnits === null || refundUnits === 0n || refundUnits > BigInt(line.remaining_quantity)
      const message = disabled ? undefined : quantityError(quantityToHundredths(value.trim() || '0'), refundUnits, 'restock')
      const errorId = `${errorPrefix}-restock-${id}`
      return <div className="refund-quantity-field refund-quantity-field--inline">
        <Input aria-label={'Restock quantity for ' + line.item_name} inputMode="decimal" maxLength={13} placeholder="0" value={value}
          disabled={disabled} error={Boolean(message)} shakeOnError aria-describedby={message ? errorId : undefined}
          onChange={(event) => setRestock((previous) => ({ ...previous, [id]: event.target.value }))} />
        {message ? <small id={errorId}>{message}</small> : null}
      </div>
    } }] : [],
    { key: 'amount', header: 'Refund Amount', align: 'right', render: (line) => {
      const amount = currentPreview?.lines.find((item) => item.order_item_id === line.order_item_id)
      return amount ? cents(amount.net_cents) : '—'
    } }
  ]

  const close = () => { if (!saving) onClose() }
  return <Modal open title={initialRecord ? 'Refund Details' : 'Process Refund'} size="large" onClose={close}
    actions={record ? <>
      <Button variant={verifiedPayout ? 'primary' : 'outline'} disabled={saving || printBusy} onClick={() => onPrint(record)}>
        {printBusy ? 'Opening Print…' : refundDocumentLabel(record)}
      </Button>
      {!verifiedPayout && (record.payout.can_confirm || payoutIntent) ? <Button
        disabled={saving || (!payoutIntent && (!acknowledged || !reference.trim()))}
        onClick={() => void confirmHandover()}
      >{saving ? 'Checking…' : payoutIntent ? 'Check and Retry Confirmation' : 'Confirm Cash Handover'}</Button> : null}
    </> : pending ? <>
      <Button variant="outline" disabled={saving} onClick={onHistory}>View Refund History</Button>
      <Button disabled={saving} onClick={() => void submit(pending, true)}>{saving ? 'Checking…' : 'Retry Same Refund'}</Button>
    </> : reviewing ? <>
      <Button variant="outline" disabled={saving} onClick={() => setReviewing(false)}>Back</Button>
      <Button disabled={saving || !selection || !currentPreview} onClick={() => {
        if (selection && currentPreview && !inFlight.current) void submit({ ...selection, reason: reason.trim(), idempotency_key: crypto.randomUUID(), preview_token: currentPreview.preview_token }, false)
      }}>{saving ? 'Recording…' : 'Record Refund'}</Button>
    </> : <>
      <Button variant="outline" onClick={close}>Cancel</Button>
      <Button disabled={!currentPreview || !reason.trim()} onClick={() => setReviewing(true)}>Review Refund</Button>
    </>}>
    <div className="refund-dialog">
      <TransactionMetadata>
        <div><dt>O.R Number</dt><dd>{order.orNumber ?? '—'}</dd></div>
        <div><dt>Station</dt><dd>{order.station.name}</dd></div>
        <div><dt>Mode of Payment</dt><dd>{order.paymentMethod === 'credit' ? 'Credit / Utang' : 'Cash'}</dd></div>
        {order.miscReferenceNumber ? <div><dt>MISC Reference</dt><dd>{order.miscReferenceNumber}</dd></div> : null}
        {!record && eligibility ? <div><dt>Refundable Amount</dt><dd>{cents(eligibility.remaining_cents)}</dd></div> : null}
      </TransactionMetadata>
      {record ? <>
        <h3 tabIndex={-1} ref={stageHeading}>{verifiedPayout ? 'Refund Completed' : 'Refund Recorded — Pending Payout'}</h3>
        <div className="refund-cash-amount">
          <span>{verifiedPayout ? 'Cash Returned' : payoutIntent ? 'Cash Payout Under Review' : 'Amount to Return to Customer'}</span>
          <strong>{formatPrice(verifiedPayout ? record.payout.confirmed_amount : record.payout.pending_amount)}</strong>
        </div>
        <TransactionMetadata>
          <div><dt>Refund Number</dt><dd>{record.refund_number}</dd></div>
          <div><dt>{record.payment_method === 'cash' ? 'Total Cash Refund' : 'Cash Component'}</dt><dd>{formatPrice(record.cash_refund_amount)}</dd></div>
          <div><dt>Refund Status</dt><dd><Badge tone="info">RECORDED</Badge></dd></div>
          <div><dt>Payout Status</dt><dd><RefundPayoutBadge status={record.payout.status} /></dd></div>
        </TransactionMetadata>
        {verifiedPayout ? <Alert tone="success">Cash handover confirmed.</Alert>
          : payoutIntent ? <Alert tone="warning">Confirmation may already be recorded. Do not hand over cash again. Verify the physical handover and check the recorded status before taking further action.</Alert>
          : <>
            <p>You can close this dialog and reopen the pending payout from Refund History. An affected unremitted Order remains on hold while payout is pending.</p>
            {record.payout.funding_source === 'ACCOUNTING_REFUND_FUNDS' ? <Alert tone="info">This historical payout requires separate authorization. The original remittance stays complete.</Alert> : null}
            {record.payout.can_confirm ? <fieldset disabled={saving} className="refund-handover-fields">
              <div><Label htmlFor="refund-handover" required>Handover Reference</Label>
                <Input id="refund-handover" maxLength={120} value={reference} onChange={(event) => setReference(event.target.value)} />
              </div>
              <label className="refund-quantity"><input type="checkbox" checked={acknowledged} onChange={(event) => setAcknowledged(event.target.checked)} />
                I confirm that the cash has been returned to the Customer.
              </label>
            </fieldset> : <Alert tone="info">Cash handover confirmation is unavailable in this session.</Alert>}
          </>}
        {renderDetails ? <details className="refund-record-details">
          <summary>Refund record and items</summary>
          {renderDetails(record)}
        </details> : null}
      </> : pending ? <>
        <h3 tabIndex={-1} ref={stageHeading}>Recover Refund</h3>
        <Alert tone="warning">The Refund may already be recorded. Check Refund History or retry the same request before creating another Refund.</Alert>
      </> : reviewing ? <>
        <h3 tabIndex={-1} ref={stageHeading}>Review Refund</h3>
        <p>Recording the Refund creates a pending payout. Confirm the physical handover separately.</p>
        {currentPreview ? <Table rows={currentPreview.lines} rowKey={(line) => String(line.order_item_id)} columns={[
          { key: 'item', header: 'Item', render: (line) => line.item_name_snapshot },
          { key: 'price', header: 'Historical Unit Price', align: 'right', render: (line) => cents(line.historical_unit_price_cents) },
          { key: 'qty', header: 'Refund Qty', render: (line) => formatQuantity(line.refunded_quantity) + ' ' + line.unit_snapshot },
          { key: 'restock', header: 'Restock Qty', render: (line) => formatQuantity(line.restock_quantity) },
          { key: 'total', header: 'Refund Amount', align: 'right', render: (line) => cents(line.net_cents) }
        ]} /> : null}
        <p className="refund-reason"><strong>Refund Reason</strong><br />{reason.trim()}</p>
      </> : <>
        <div className="refund-toolbar">
          <h3>Refund Items</h3>
          <Button variant="danger" disabled={lines.length === 0 || scope === 'FULL'} onClick={() => setScope('FULL')}>Full Refund</Button>
        </div>
        {canRestock ? <label className="refund-quantity refund-restock-toggle"><input type="checkbox" checked={restocking} onChange={(event) => {
          setRestocking(event.target.checked)
          if (!event.target.checked) setRestock({})
        }} /> Return Eligible Items to Inventory</label> : null}
        {restocking ? <p className="page__field-help">Enter only the quantities you checked and approved for resale. Leave other quantities at zero.</p> : null}
        <Table columns={columns} rows={lines} rowKey={(line) => String(line.order_item_id)} emptyMessage="No remaining refundable quantities." />
        <div><Label htmlFor="refund-reason" required>Refund Reason</Label>
          <textarea id="refund-reason" className="ui-input" maxLength={500} value={reason} onChange={(event) => setReason(event.target.value)} />
        </div>
      </>}
      {currentPreview && !pending && !record ? <dl className="transaction-detail__totals">
        {currentPreview.discount_cents > 0 ? <>
          <div><dt>Gross Refund</dt><dd>{cents(currentPreview.gross_cents)}</dd></div>
          <div><dt>Less: Allocated Senior Discount</dt><dd>{cents(currentPreview.discount_cents)}</dd></div>
        </> : null}
        <div><dt>Total Cash Refund</dt><dd><strong>{cents(currentPreview.cash_component_cents)}</strong></dd></div>
        {reviewing ? <>
          <div><dt>Remaining Sale Amount</dt><dd>{cents(currentPreview.remaining_economic_cents)}</dd></div>
        </> : null}
      </dl> : null}
      {selection && !currentPreview && !previewError && !pending && !record ? <p role="status">Calculating Refund preview…</p> : null}
      {previewError && !record ? <>
        <Alert tone="error">{previewError}</Alert>
        <div><Button variant="outline" onClick={() => setPreviewAttempt((value) => value + 1)}>Retry Refund Preview</Button></div>
      </> : null}
      {error ? <Alert tone="error">{error}</Alert> : null}
      {printError ? <Alert tone="error">{printError}</Alert> : null}
    </div>
  </Modal>
}
