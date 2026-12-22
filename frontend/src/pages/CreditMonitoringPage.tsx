import { ListPeriodSummary } from '../components/ui/ListPeriodSummary'
import { DatePeriodFilter, useDatePeriod } from '../components/ui/DatePeriodFilter'
import { Link } from 'react-router-dom'
import { creditSummaryRows } from '../types/creditMonitoring'
import { useCallback, useEffect, useRef, useState } from 'react'
import { Alert } from '../components/feedback/Alert'
import { LoadingState } from '../components/feedback/LoadingState'
import { Modal } from '../components/feedback/Modal'
import { useToast } from '../components/feedback/Toast'
import { TransactionMetadata } from '../components/ui/TransactionMetadata'
import { Badge } from '../components/ui/Badge'
import { Button } from '../components/ui/Button'
import { Input } from '../components/ui/Input'
import { Label } from '../components/ui/Label'
import { Pagination, type AdminPageSize } from '../components/ui/Pagination'
import { SearchField } from '../components/ui/SearchField'
import { Table, type TableColumn } from '../components/ui/Table'
import { CustomerSortHeader, type CustomerSort } from '../components/ui/CustomerSortHeader'
import { currentManilaDateTimeLocal, formatManilaDateTime } from '../lib/dateTime'
import { AppIcons, iconSize, iconStroke } from '../lib/uiIcons'
import { ApiError, getUserFacingApiMessage } from '../services/apiClient'
import { getAuthToken } from '../services/authToken'
import { loadCreditMonitoring, loadCreditOrder, recordCreditPayment } from '../services/creditMonitoringService'
import type { CreditMonitoringList, CreditOrder } from '../types/creditMonitoring'
import './credit-monitoring-page.css'
import { useAuth } from '../features/auth/AuthContext'

const EMPTY: CreditMonitoringList = { orders: [], currentPage: 1, lastPage: 1, total: 0, totalOutstanding: '0.00' }
const money = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' })

function CreditStatusBadge({ status }: { status: CreditOrder['status'] }) {
  const tone = status === 'PAID' || status === 'REFUNDED' ? 'success' : status === 'VOIDED' || status === 'UNPAID' ? 'error' : 'warning'
  return <Badge tone={tone}>{status.replaceAll('_', ' ')}</Badge>
}

function canRecordPayment(order: CreditOrder): boolean {
  return order.status !== 'VOIDED' && Number(order.outstandingBalance) > 0
}

export function CreditMonitoringPage() {
  const { currentUser } = useAuth()
  const { showToast } = useToast()
  const [printing, setPrinting] = useState(false)
  const [list, setList] = useState(EMPTY)
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const datePeriod = useDatePeriod('this_month')
  const { fromDate, toDate } = datePeriod
  const [page, setPage] = useState(1)
  const [pageSize, setPageSize] = useState<AdminPageSize>(10)
  const [customerSort, setCustomerSort] = useState<CustomerSort>('')
  const [status, setStatus] = useState('')
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [selected, setSelected] = useState<CreditOrder | null>(null)
  const [amount, setAmount] = useState(''), [paidAt, setPaidAt] = useState(''), [description, setDescription] = useState('')
  const [paymentError, setPaymentError] = useState<string | null>(null), [submitting, setSubmitting] = useState(false)

  const [needsHistoryRefresh, setNeedsHistoryRefresh] = useState(false)
  const paymentBusy = useRef(false)
  const detailRequest = useRef<AbortController | null>(null)
  useEffect(() => () => detailRequest.current?.abort(), [])

  useEffect(() => { const timer = window.setTimeout(() => { setPage(1); setSearch(searchInput.trim()) }, 350); return () => window.clearTimeout(timer) }, [searchInput])
  const refresh = useCallback(async (signal?: AbortSignal) => {
    setLoading(true); setError(null)
    try { const result = await loadCreditMonitoring(search, fromDate, toDate, customerSort, status, page, pageSize, signal); if (!signal?.aborted) setList(result) }
    catch (failure) { if (!signal?.aborted) { setList(EMPTY); setError(getUserFacingApiMessage(failure)) } }
    finally { if (!signal?.aborted) setLoading(false) }
  }, [customerSort, status, search, fromDate, toDate, page, pageSize])
  useEffect(() => { const controller = new AbortController(); void refresh(controller.signal); return () => controller.abort() }, [refresh])

  const columns: TableColumn<CreditOrder>[] = [
    { key: 'or', header: 'O.R Number', render: (row) => row.orNumber ?? '—' },
    { key: 'station', header: 'Station', render: (row) => row.station.name },
    { key: 'type', header: 'Type', render: (row) => row.transactionType === 'MISC' ? 'MISC' : 'Sale' },
    { key: 'date', header: 'Date', render: (row) => formatManilaDateTime(row.orderedAt) },
    { key: 'customer', header: <CustomerSortHeader value={customerSort} onChange={(value) => { setCustomerSort(value); setPage(1) }} />, render: (row) => row.customer?.name ?? '—' },
    { key: 'total', header: 'Credit Amount', align: 'right', render: (row) => money.format(Number(row.netAmount)) },
    { key: 'paid', header: 'Total Paid', align: 'right', render: (row) => money.format(Number(row.totalPaid)) },
    { key: 'outstanding', header: 'Outstanding', align: 'right', render: (row) => money.format(Number(row.outstandingBalance)) },
    { key: 'age', header: 'Age', align: 'right', render: (row) => row.ageDays },
    { key: 'status', header: 'Status', render: (row) => <CreditStatusBadge status={row.status} /> },
    { key: 'action', header: 'Actions', align: 'right', render: (row) => !canRecordPayment(row) ? <Button className="table-icon-action" variant="outline" aria-label={`View payment history for ${row.orNumber ?? row.orderNumber}`} title="View payment history" onClick={() => void openPayment(row)} icon={<AppIcons.view size={iconSize} strokeWidth={iconStroke} />} /> : <Button variant="outline" onClick={() => void openPayment(row)}>Record Payment</Button> }
  ]

  async function printCreditMonitoring() {
    const token = getAuthToken()
    const print = window.electronAPI?.printCreditMonitoring
    if (!token || !print) {
      showToast('Credit Monitoring printing requires an active desktop session.', 'error')
      return
    }
    setPrinting(true)
    try {
      const result = await print({ search, from_date: fromDate, to_date: toDate, customer_sort: customerSort, status }, token)
      if (getAuthToken() === token) showToast(result.message, result.status === 'error' ? 'error' : 'info')
    } catch (failure) {
      if (getAuthToken() === token) showToast(getUserFacingApiMessage(failure), 'error')
    } finally {
      setPrinting(false)
    }
  }

  async function openPayment(row: CreditOrder) {
    if (paymentBusy.current) return
    detailRequest.current?.abort()
    const controller = new AbortController()
    detailRequest.current = controller
    setError(null)
    try {
      const order = await loadCreditOrder(row.id, controller.signal)
      if (controller.signal.aborted) return
      setSelected(order)
      setPaymentError(null)
      setNeedsHistoryRefresh(false)
      setAmount('')
      setDescription('')
      setPaidAt(currentManilaDateTimeLocal())
    } catch (failure) {
      if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure))
    }
  }

  async function refreshPaymentHistory() {
    if (!selected || paymentBusy.current) return
    paymentBusy.current = true
    setSubmitting(true)
    try {
      setSelected(await loadCreditOrder(selected.id))
      setNeedsHistoryRefresh(false)
      setPaymentError(null)
      setAmount('')
      setDescription('')
      await refresh()
    } catch (failure) {
      setPaymentError('Payment history could not be checked. ' + getUserFacingApiMessage(failure))
    } finally {
      paymentBusy.current = false
      setSubmitting(false)
    }
  }

  async function submitPayment() {
    if (!selected || !canRecordPayment(selected) || needsHistoryRefresh || paymentBusy.current) return
    paymentBusy.current = true
    setSubmitting(true)
    setPaymentError(null)
    try {
      const response = await recordCreditPayment(selected.id, amount, paidAt, description)
      setSelected(response.order)
      setAmount('')
      setDescription('')
      showToast(response.message)
      await refresh()
    } catch (failure) {
      const uncertain = !(failure instanceof ApiError) || failure.kind !== 'http' || (failure.status ?? 500) >= 500
      setNeedsHistoryRefresh(uncertain)
      setPaymentError(uncertain
        ? 'The payment result could not be confirmed. Refresh and check payment history before recording another payment.'
        : getUserFacingApiMessage(failure))
    } finally {
      paymentBusy.current = false
      setSubmitting(false)
    }
  }

  const reconciliation = list.reconciliation ? creditSummaryRows(list.reconciliation) : null
  const canRecordSelected = selected !== null && canRecordPayment(selected)

  return <section className="page credit-monitoring-page">
    <header className="page__header"><div><h1 className="page__title">Credit Monitoring</h1><p className="page__description">{currentUser?.station && currentUser.role !== 'admin' ? 'Current balances for Credit transactions recorded at ' + currentUser.station.name + '.' : 'Current balances for Credit transactions in the selected original sale dates.'}</p></div><Button disabled={printing || loading || Boolean(error) || searchInput.trim() !== search} icon={<AppIcons.print size={iconSize} />} onClick={() => void printCreditMonitoring()}>{printing ? 'Printing…' : 'Print Credit Monitoring'}</Button></header>
    <div className="credit-monitoring-page__filters page-filter-bar"><SearchField value={searchInput} onChange={setSearchInput} onClear={() => { setSearchInput(''); setSearch(''); setPage(1) }} placeholder="Search O.R, order, Customer, or employee number..." label="Search Credit transactions" /><div><Label htmlFor="credit-status">Status</Label><select id="credit-status" className="ui-input" value={status} onChange={(event) => { setStatus(event.target.value); setPage(1) }}><option value="">All</option><option value="unpaid">Unpaid</option><option value="partially_paid">Partially Paid</option><option value="paid">Paid</option><option value="refunded">Refunded</option></select></div><DatePeriodFilter id="credit-period" value={datePeriod.value} onChange={(value) => { datePeriod.setValue(value); setPage(1) }} /></div>
    {error ? <Alert tone="error">{error}</Alert> : null}
    <ListPeriodSummary total={!loading && !error ? list.total : undefined} label="Credit transaction" from={fromDate} to={toDate} matchingRange={list.matchingRange} />
    {loading ? <LoadingState label="Loading Credit transactions…" /> : <><Table columns={columns} rows={list.orders} rowKey={(row) => String(row.id)} emptyMessage="No Credit transactions found." /><Pagination currentPage={list.currentPage} lastPage={list.lastPage} label="Credit transaction" onPageChange={setPage} pageSize={pageSize} onPageSizeChange={(value) => { setPageSize(value); setPage(1) }} />{reconciliation ? <div className="credit-monitoring__totals">
      <dl className="cashier-report__summary">{reconciliation.primary.map(({label, amount}) => <div key={label} className={label === 'Total Outstanding' ? 'cashier-report__total' : undefined}><dt>{label}</dt><dd>{money.format(Number(amount))}</dd></div>)}</dl>
      {reconciliation.historical.length ? <details><summary>Historical Refund Reconciliation</summary><dl className="cashier-report__summary">{reconciliation.historical.map(({label, amount}) => <div key={label}><dt>{label}</dt><dd>{money.format(Number(amount))}</dd></div>)}</dl></details> : null}
    </div> : null}</>}
    <Modal open={selected !== null} title={canRecordSelected ? 'Record Credit Payment' : 'Credit Payment History'} size="large" onClose={() => !paymentBusy.current && setSelected(null)} actions={needsHistoryRefresh
      ? <Button disabled={submitting} onClick={() => void refreshPaymentHistory()}>Refresh Payment History</Button>
      : canRecordSelected ? <Button disabled={submitting} onClick={() => void submitPayment()}>{submitting ? 'Recording…' : 'Record Payment'}</Button> : undefined}>
      {selected ? <div className="modal-summary">
        <TransactionMetadata>
          <div><dt>O.R Number</dt><dd>{selected.orNumber ?? '—'}</dd></div>
          <div><dt>Type</dt><dd>{selected.transactionType === 'MISC' ? 'MISC' : 'Sale'}</dd></div>
          <div><dt>Order Number</dt><dd>{selected.orderNumber}</dd></div>
          <div><dt>Status</dt><dd><CreditStatusBadge status={selected.status} /></dd></div>
          <div><dt>Date / Time</dt><dd>{formatManilaDateTime(selected.orderedAt)}</dd></div>
          <div><dt>Customer</dt><dd>{selected.customer?.name ?? '—'}</dd></div>
          <div><dt>Station</dt><dd>{selected.station.name}</dd></div>
          <div><dt>Employee Number</dt><dd>{selected.customer?.employeeNumber ?? '—'}</dd></div>
          <div><dt>Original Credit Amount</dt><dd>{money.format(Number(selected.totalAmount))}</dd></div>
          <div><dt>Payments Received</dt><dd>{money.format(Number(selected.totalPaid))}</dd></div>
          <div><dt>Outstanding Balance</dt><dd>{money.format(Number(selected.outstandingBalance))}</dd></div>
          {Number(selected.voidAmount) > 0 ? <div><dt>Credit After Voids</dt><dd>{money.format(Number(selected.netAmount))}</dd></div> : null}
          {Number(selected.receivableAdjustmentAmount) > 0 ? <div><dt>Historical Refund Debt Reduction</dt><dd>{money.format(Number(selected.receivableAdjustmentAmount))}</dd></div> : null}
        </TransactionMetadata>
        {canRecordSelected && !needsHistoryRefresh ? <><Label htmlFor="credit-payment-amount" required>Payment Amount</Label><Input id="credit-payment-amount" inputMode="decimal" value={amount} onChange={(event) => setAmount(event.target.value)} /><Label htmlFor="credit-payment-date" required>Date Paid</Label><Input id="credit-payment-date" type="datetime-local" value={paidAt} onChange={(event) => setPaidAt(event.target.value)} /><Label htmlFor="credit-payment-description">Description</Label><textarea id="credit-payment-description" className="ui-input" value={description} onChange={(event) => setDescription(event.target.value)} /></> : null}{paymentError ? <Alert tone={needsHistoryRefresh ? 'warning' : 'error'}>{paymentError}</Alert> : null}{[selected.receivableAdjustmentAmount, selected.confirmedCashReturned, selected.pendingCashPayout].some((amount) => Number(amount) > 0)
      ? <Link to={'/or-transactions?search=' + encodeURIComponent(selected.orderNumber)}>Open Original Transaction and Refund History</Link> : null}<h3>Payment History</h3>{selected.payments?.length ? <Table columns={[{ key: 'number', header: 'Payment Number', render: (p) => p.paymentNumber }, { key: 'amount', header: 'Amount', render: (p) => money.format(Number(p.amount)) }, { key: 'date', header: 'Date Paid', render: (p) => formatManilaDateTime(p.paidAt) }, { key: 'by', header: 'Recorded By', render: (p) => p.recordedBy.name }, { key: 'description', header: 'Description', render: (p) => p.description ?? '—' }]} rows={selected.payments} rowKey={(p) => String(p.id)} /> : <p>No payments recorded.</p>}</div> : null}
    </Modal>
  </section>
}
