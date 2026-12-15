import { useEffect, useRef, useState } from 'react'
import { Alert } from '../../components/feedback/Alert'
import { LoadingState } from '../../components/feedback/LoadingState'
import { Modal } from '../../components/feedback/Modal'
import { useToast } from '../../components/feedback/Toast'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Pagination } from '../../components/ui/Pagination'
import { Table, type TableColumn } from '../../components/ui/Table'
import { formatManilaLongDateTime } from '../../lib/dateTime'
import { formatPrice, formatQuantity } from '../../lib/posCalculations'
import { getUserFacingApiMessage } from '../../services/apiClient'
import { getAuthToken } from '../../services/authToken'
import { loadRefundDetail, loadRefundEligibility, loadRefundHistory } from '../../services/refundService'
import type { OrderDetail } from '../../types/order'
import type { RefundDetail, RefundEligibility, RefundRecord } from '../../types/refund'
import { useAuth } from '../auth/AuthContext'
import { RefundDraftDialog } from './RefundDraftDialog'
import { pendingPayouts, pendingRefunds } from './refundIntents'
import { TransactionMetadata } from '../../components/ui/TransactionMetadata'
import { RefundPayoutBadge } from './RefundPayoutBadge'
import { cents, fundingLabel, refundDocumentLabel, refundStatusLabel, refundStatusTone } from './refundPresentation'
import './refund.css'

const amount = (value: string) => formatPrice(value)
const date = (value: string) => formatManilaLongDateTime(value)

const resultColumns: TableColumn<RefundDetail['items'][number]>[] = [
  { key: 'item', header: 'Product', render: (item) => <>{item.item_name_snapshot}<small>{item.item_code_snapshot} · {item.unit_snapshot}</small></> },
  { key: 'quantity', header: 'Refunded', render: (item) => formatQuantity(item.refunded_quantity) },
  { key: 'price', header: 'Historical Price', render: (item) => amount(item.historical_unit_price) },
  { key: 'gross', header: 'Gross', render: (item) => amount(item.gross_refund_amount) },
  { key: 'discount', header: 'Discount', render: (item) => amount(item.allocated_discount_amount) },
  { key: 'net', header: 'Net Refund', render: (item) => amount(item.refund_amount) },
  { key: 'restock', header: 'Restocked / Not Restocked', render: (item) => <>
    {formatQuantity(item.restock_quantity)} / {formatQuantity(item.non_restocked_quantity)}
    {item.inventory_movement_id ? <small>Movement #{item.inventory_movement_id}</small> : null}
  </> }
]

type WorkspaceProps = { order: OrderDetail; onPosted?: () => void; onActivity?: () => void }

export function RefundWorkspace(props: WorkspaceProps) {
  const { currentUser } = useAuth()
  if (!currentUser) return null
  return <RefundSession key={[getAuthToken(), currentUser.id, currentUser.role, currentUser.station?.id].join(':')} {...props} />
}

function RefundSession({ order, onPosted, onActivity }: WorkspaceProps) {
  const { currentUser } = useAuth()
  const { showToast } = useToast()
  const isCash = order.paymentMethod === 'cash'
  const canReview = currentUser?.role === 'admin' || currentUser?.role === 'manager' || currentUser?.role === 'accounting'
  const canProcess = currentUser?.role === 'admin' || currentUser?.role === 'manager'
  const [version, setVersion] = useState(0)
  const [eligibility, setEligibility] = useState<RefundEligibility | null>(null)
  const [reviewError, setReviewError] = useState<string | null>(null)
  const [mode, setMode] = useState<'flow' | 'history' | 'detail' | null>(null)
  const [rows, setRows] = useState<RefundRecord[]>([])
  const [page, setPage] = useState(1)
  const [lastPage, setLastPage] = useState(1)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [detail, setDetail] = useState<RefundDetail | null>(null)
  const [detailId, setDetailId] = useState<number | null>(null)
  const [printBusy, setPrintBusy] = useState(false)
  const [initialRecord, setInitialRecord] = useState<RefundDetail>()
  const live = useRef(false)
  const refresh = () => setVersion((value) => value + 1)

  useEffect(() => {
    live.current = true
    return () => { live.current = false }
  }, [])

  useEffect(() => {
    if (!canReview || !isCash) return
    const controller = new AbortController()
    const token = getAuthToken()
    setReviewError(null)
    setEligibility(null)
    void loadRefundEligibility(order.id, controller.signal).then((value) => {
      if (!controller.signal.aborted && getAuthToken() === token) setEligibility(value)
    }).catch((failure) => {
      if (!controller.signal.aborted && getAuthToken() === token) { setEligibility(null); setReviewError(getUserFacingApiMessage(failure)) }
    })
    return () => controller.abort()
  }, [canReview, isCash, order.id, version])

  useEffect(() => {
    if (mode !== 'history' && (mode !== 'detail' || detailId === null)) return
    const controller = new AbortController()
    const token = getAuthToken()
    const current = () => !controller.signal.aborted && getAuthToken() === token
    setLoading(true)
    setError(null)
    const load = mode === 'history'
      ? loadRefundHistory(order.id, page, controller.signal).then((response) => {
        if (current()) { setRows(response.data); setLastPage(response.meta.last_page) }
      })
      : loadRefundDetail(detailId!, controller.signal).then((record) => {
        if (current()) {
          setDetail(record)
          if (record.payout.status === 'PAID_OUT') pendingPayouts.delete(record.id)
          if (record.payout.status === 'PENDING_PAYOUT' && (record.payout.can_confirm || pendingPayouts.has(record.id))) {
            setInitialRecord(record)
            setMode('flow')
          }
        }
      })
    void load.catch((failure) => { if (current()) setError(getUserFacingApiMessage(failure)) }).finally(() => { if (current()) setLoading(false) })
    return () => controller.abort()
  }, [detailId, mode, order.id, page, version])

  async function print(record: RefundDetail): Promise<void> {
    const token = getAuthToken()
    if (printBusy || !token) return
    const bridge = window.electronAPI?.printRefund
    if (!bridge) { setError('Refund printing is available in the desktop app.'); return }
    setPrintBusy(true)
    setError(null)
    try {
      const result = await bridge(record.id, token)
      if (!live.current || getAuthToken() !== token) return
      if (result.status === 'error') setError(result.message)
      else showToast(result.message, result.status === 'success' ? 'success' : 'info')
    } catch {
      if (live.current && getAuthToken() === token) setError('Unable to open Refund printing. The Refund remains recorded.')
    } finally {
      if (live.current && getAuthToken() === token) setPrintBusy(false)
    }
  }

  function showDetail(id: number): void {
    setError(null)
    setDetail(null)
    setDetailId(id)
    setLoading(true)
    setMode('detail')
  }

  function showHistory(): void {
    setError(null)
    setLoading(true)
    setPage(1)
    setMode('history')
  }

  function openFlow(): void {
    setError(null)
    setInitialRecord(undefined)
    setMode('flow')
  }

  function posted(): void {
    refresh()
    onPosted?.()
    onActivity?.()
    showToast('Refund recorded. Cash payout is pending.', 'success')
  }

  const remitted = isCash && Boolean(order.remittedAt)
  const available = isCash && !remitted && eligibility?.can_post
  const denial = remitted
    ? 'This transaction has already been remitted. Refunds are only allowed before remittance.'
    : eligibility?.posting_message
  const recovery = isCash && pendingRefunds.has(order.id)
  const status = eligibility?.refund_status ?? order.refundStatus
  if (!isCash && !order.hasRefunds) return null

  const historyColumns: TableColumn<RefundRecord>[] = [
    { key: 'refund', header: 'Refund No.', render: (record) => record.refund_number },
    { key: 'date', header: 'Date', render: (record) => date(record.refunded_at) },
    { key: 'amount', header: 'Refund', render: (record) => amount(record.refund_amount) },
    { key: 'processor', header: 'Processed By', render: (record) => record.processor_name },
    { key: 'status', header: 'Refund Status', render: () => <Badge tone="info">RECORDED</Badge> },
    { key: 'payout', header: 'Payout', render: (record) => <RefundPayoutBadge status={record.payout.status} /> },
    { key: 'view', header: 'Action', render: (record) =>
      <Button variant="outline" onClick={() => showDetail(record.id)}>View Details</Button> }
  ]
  return <section className="refund-workspace">
    <div className="refund-heading">
      <h3>Refunds</h3>
      {status !== 'NOT_REFUNDED' ? <Badge tone={refundStatusTone[status]}>{refundStatusLabel[status]}</Badge> : null}
      <div className="refund-actions">
        <Button onClick={showHistory}>Refund History</Button>
        {canProcess && (available || recovery) ? <Button variant={recovery ? 'outline' : 'danger'} onClick={() => openFlow()}>{recovery ? 'Recover Refund' : 'Process Refund'}</Button> : null}
      </div>
    </div>
    {isCash ? <dl className="refund-summary">
      <div><dt>Original Sale</dt><dd>{amount(order.totalAmount)}</dd></div>
      <div><dt>Total Refund</dt><dd>{eligibility ? cents(eligibility.previous_refunds_cents) : amount(order.refundAmount)}</dd></div>
      {eligibility ? <div><dt>Refundable Amount</dt><dd>{cents(eligibility.remaining_cents)}</dd></div> : null}
    </dl> : null}
    {isCash && !available && (remitted || !recovery) && denial ? <p className="page__field-help">{denial}</p> : null}
    {reviewError ? <Alert tone="warning">{reviewError}</Alert> : null}
    {mode === 'flow' ? <RefundDraftDialog order={order} eligibility={eligibility} initialRecord={initialRecord} onRefresh={refresh} onPosted={posted}
      onConfirmed={() => { onActivity?.(); showToast('Cash handover confirmation recorded.', 'success') }}
      onPrint={(record) => void print(record)} printBusy={printBusy} printError={error}
      onClose={initialRecord ? showHistory : () => setMode(null)} onHistory={showHistory}
      renderDetails={initialRecord ? (record) => <RefundDetailContent detail={record} /> : undefined} /> : null}
    {mode === 'history' ? <Modal open title="Refund History" size="large" onClose={() => { setMode(null); onActivity?.() }}>
      {loading ? <LoadingState label="Loading Refund history…" /> : error ? <Alert tone="error">{error}</Alert> : <>
        <div className="refund-history-table">
          <Table rows={rows} columns={historyColumns} rowKey={(record) => String(record.id)} emptyMessage="No Refunds recorded." />
        </div>
        <Pagination currentPage={page} lastPage={lastPage} label="Refund" onPageChange={setPage} />
      </>}
    </Modal> : null}
    {mode === 'detail' ? <Modal open title={detail?.refund_number ?? 'Refund Details'} size="large" onClose={() => setMode(null)} actions={<>
      <Button variant="outline" onClick={showHistory}>Refund History</Button>
      {detail && !loading ? <Button disabled={printBusy} onClick={() => void print(detail)}>{printBusy ? 'Opening Print…' : refundDocumentLabel(detail)}</Button> : null}
    </>}>
      {loading ? <LoadingState label="Loading Refund details…" /> : null}
      {detail && !loading ? <RefundDetailContent detail={detail} /> : null}
      {error ? <Alert tone="error">{error}</Alert> : null}
    </Modal> : null}
  </section>
}

function RefundDetailContent({ detail }: { detail: RefundDetail }) {
  const isCash = detail.payment_method === 'cash'
  return <div className="refund-dialog">
    <TransactionMetadata>
      <div><dt>O.R Number</dt><dd>{detail.or_number ?? '—'}</dd></div><div><dt>Original Sale Date</dt><dd>{date(detail.ordered_at)}</dd></div>
      <div><dt>Station</dt><dd>{detail.station_name}</dd></div><div><dt>Mode of Payment</dt><dd>{detail.payment_method === 'credit' ? 'Credit / Utang' : 'Cash'}</dd></div>
      {detail.misc_reference_number ? <div><dt>MISC Reference</dt><dd>{detail.misc_reference_number}</dd></div> : null}
      <div><dt>Refund Date</dt><dd>{date(detail.refunded_at)}</dd></div><div><dt>Processed By</dt><dd>{detail.processor_name}</dd></div>
      <div><dt>Payout Status</dt><dd><RefundPayoutBadge status={detail.payout.status} /></dd></div>
      {detail.payout.funding_source === 'ACCOUNTING_REFUND_FUNDS' ? <div><dt>Historical Funding</dt><dd>{fundingLabel(detail.payout.funding_source)}</dd></div> : null}
      {detail.payout.paid_at ? <>
        <div><dt>Handover Confirmed By</dt><dd>{detail.payout.paid_by_name}</dd></div><div><dt>Confirmed At</dt><dd>{date(detail.payout.paid_at)}</dd></div>
        <div><dt>Handover Reference</dt><dd>{detail.payout.handover_reference}</dd></div>
      </> : null}
    </TransactionMetadata>
    {detail.payout.status === 'PENDING_PAYOUT' && !detail.payout.can_confirm ? <Alert tone="warning">Cash payout is still pending. Confirmation is unavailable in this session.</Alert> : null}
    <p className="refund-reason"><strong>Reason</strong><br />{detail.reason}</p>
    <Table rows={detail.items} columns={resultColumns} rowKey={(item) => String(item.order_item_id)} />
    <dl className="transaction-detail__totals">
      <div><dt>Gross Refund</dt><dd>{amount(detail.gross_amount)}</dd></div>
      {Number(detail.discount_amount) > 0 ? <div><dt>Allocated Senior Discount</dt><dd>{amount(detail.discount_amount)}</dd></div> : null}
      <div><dt>{isCash ? 'Total Cash Refund' : 'Total Refund'}</dt><dd>{amount(detail.refund_amount)}</dd></div>
      {!isCash ? <>
        <div><dt>Receivable Reduction</dt><dd>{amount(detail.receivable_adjustment_amount)}</dd></div>
        <div><dt>Cash Component</dt><dd>{amount(detail.cash_refund_amount)}</dd></div>
      </> : null}
      <div><dt>Cash Returned</dt><dd>{amount(detail.payout.confirmed_amount)}</dd></div>
      <div><dt>Pending Payout</dt><dd>{amount(detail.payout.pending_amount)}</dd></div>
    </dl>
  </div>
}
