import { useEffect, useRef, useState } from 'react'
import { Alert } from '../components/feedback/Alert'
import { LoadingState } from '../components/feedback/LoadingState'
import { Modal } from '../components/feedback/Modal'
import { Badge } from '../components/ui/Badge'
import { Button } from '../components/ui/Button'
import { Input } from '../components/ui/Input'
import { Label } from '../components/ui/Label'
import { Pagination, type AdminPageSize } from '../components/ui/Pagination'
import { SearchField } from '../components/ui/SearchField'
import { Table, type TableColumn } from '../components/ui/Table'
import { OrderDetailView } from '../features/orders/OrderDetailView'
import { useAuth } from '../features/auth/AuthContext'
import { formatManilaDateTime } from '../lib/dateTime'
import { AppIcons, iconStroke } from '../lib/icons'
import { formatPrice } from '../lib/posCalculations'
import { getUserFacingApiMessage } from '../services/apiClient'
import { exportSalesReport, loadSalesReport, loadSalesReportDetail } from '../services/salesReportService'
import type { OrderDetail, OrderHistoryRow } from '../types/order'
import { salesRefundColumns } from '../features/refunds/RefundReportTable'
import type { SalesReportData, SalesReportPeriod } from '../types/salesReport'
import './sales-report-page.css'

export function SalesReportPage() {
  const { currentUser } = useAuth()
  const stationScoped = currentUser?.role !== 'admin'
  const [period, setPeriod] = useState<SalesReportPeriod>('this_month')
  const [from, setFrom] = useState('')
  const [to, setTo] = useState('')
  const [stationId, setStationId] = useState('')
  const [paymentMethod, setPaymentMethod] = useState('')
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [refundPage, setRefundPage] = useState(1)
  const [page, setPage] = useState(1)
  const [pageSize, setPageSize] = useState<AdminPageSize>(10)
  const [response, setResponse] = useState<{ key: string; data: SalesReportData } | null>(null)
  const [stations, setStations] = useState<SalesReportData['stations']>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [detail, setDetail] = useState<OrderDetail | null>(null)
  const [detailLoading, setDetailLoading] = useState(false)
  const [exporting, setExporting] = useState(false)
  const detailAbort = useRef<AbortController | null>(null)
  const requestKey = JSON.stringify([period, from, to, stationId, paymentMethod, search, page, refundPage, pageSize])
  const data = response?.key === requestKey ? response.data : null
  const needsDates = period === 'custom' && (!from || !to)

  useEffect(() => { const timeout = window.setTimeout(() => { setSearch(searchInput.trim()); setPage(1); setRefundPage(1) }, 350); return () => window.clearTimeout(timeout) }, [searchInput])
  useEffect(() => {
    if (needsDates) { setLoading(false); setError(null); return }
    const controller = new AbortController(); setLoading(true); setError(null)
    void loadSalesReport({ period, from, to, stationId, paymentMethod, search, page, refundPage, perPage: pageSize }, controller.signal)
      .then((result) => {
        if (!controller.signal.aborted) {
          setResponse({ key: requestKey, data: result })
          setStations(result.stations)
        }
      })
      .catch((failure) => { if (!controller.signal.aborted) { setResponse(null); setError(getUserFacingApiMessage(failure)) } })
      .finally(() => { if (!controller.signal.aborted) setLoading(false) })
    return () => controller.abort()
  }, [from, needsDates, page, pageSize, paymentMethod, period, refundPage, requestKey, search, stationId, to])

  useEffect(() => () => detailAbort.current?.abort(), [])

  async function view(order: OrderHistoryRow) {
    detailAbort.current?.abort(); const controller = new AbortController(); detailAbort.current = controller; setDetailLoading(true); setError(null)
    try { const result = await loadSalesReportDetail(order.id, controller.signal); if (!controller.signal.aborted) setDetail(result) }
    catch (failure) { if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure)) }
    finally { if (!controller.signal.aborted) setDetailLoading(false) }
  }

  async function exportExcel() {
    if (period === 'custom' && (!from || !to)) { setError('Select both From and To dates before exporting.'); return }
    setExporting(true); setError(null)
    try { await exportSalesReport({ period, from, to, stationId, paymentMethod, search }) }
    catch (failure) { setError(getUserFacingApiMessage(failure) === 'Unable to connect' ? 'Unable to export Sales Report.' : getUserFacingApiMessage(failure)) }
    finally { setExporting(false) }
  }

  const columns: TableColumn<OrderHistoryRow>[] = [
    { key: 'date', header: 'Date', render: (row) => formatManilaDateTime(row.orderedAt) },
    { key: 'order', header: 'Order No.', render: (row) => row.orderNumber },
    { key: 'type', header: 'Type', render: (row) => row.transactionType === 'MISC' ? 'MISC' : 'Product Sale' },
    { key: 'customer', header: 'Customer', render: (row) => row.customer?.name ?? 'Walk-in' },
    { key: 'mop', header: 'MOP', render: (row) => row.paymentMethod === 'credit' ? 'Credit / Utang' : 'Cash' },
    ...(!stationScoped ? [{ key: 'station', header: 'Station', render: (row: OrderHistoryRow) => row.station.name }] : []),
    { key: 'cashier', header: 'Cashier', render: (row) => row.cashier.name },
    { key: 'discount', header: 'Discount', align: 'right', render: (row) => formatPrice(row.discountAmount) },
    { key: 'status', header: 'Status', render: (row) => row.status === 'COMPLETED' ? 'Completed' : <Badge tone={row.status === 'VOIDED' ? 'error' : 'warning'}>{row.status === 'VOIDED' ? 'Voided' : 'Partially voided'}</Badge> },
    { key: 'void', header: 'Void', align: 'right', render: (row) => formatPrice(row.voidAmount) },
    { key: 'total', header: 'Amount', align: 'right', render: (row) => formatPrice(row.netAmount) },
    { key: 'view', header: 'View', align: 'center', render: (row) => <Button variant="outline" className="table-icon-action" icon={<AppIcons.view size={18} strokeWidth={iconStroke} />} aria-label={`View ${row.orderNumber ?? row.orNumber}`} title={`View ${row.orderNumber ?? row.orNumber}`} onClick={() => void view(row)} /> }
  ]
  const summary = data?.summary

  return <section className="page sales-report-page">
    <header className="page__header"><div><h1 className="page__title">Sales Report</h1><p className="page__description">{currentUser?.role === 'manager' ? `Station: ${currentUser.station?.name}` : 'Review historical sales and transaction activity.'}</p></div><Button variant="outline" disabled={exporting || loading || !data || searchInput.trim() !== search} onClick={() => void exportExcel()} icon={<AppIcons.exportExcel size={18} />}>{exporting ? 'Exportingâ€¦' : 'Export Excel'}</Button></header>
    <div className="page-filter-bar">
      <SearchField value={searchInput} onChange={setSearchInput} onClear={() => { setSearchInput(''); setSearch(''); setPage(1); setRefundPage(1) }} placeholder={stationScoped ? 'Search Order, Customer, or Cashier...' : 'Search Order, Customer, Cashier, or Station...'} label="Search sales transactions" />
      <div><Label htmlFor="report-period">Period</Label><select id="report-period" className="ui-input" value={period} onChange={(event) => { setPeriod(event.target.value as SalesReportPeriod); setPage(1); setRefundPage(1) }}><option value="today">Today</option><option value="yesterday">Yesterday</option><option value="this_week">This Week</option><option value="this_month">This Month</option><option value="custom">Custom Range</option></select></div>
      {!stationScoped ? <div><Label htmlFor="report-station">Station</Label><select id="report-station" className="ui-input" value={stationId} onChange={(event) => { setStationId(event.target.value); setPage(1); setRefundPage(1) }}><option value="">All Stations</option>{stations.map((station) => <option key={station.id} value={station.id}>{station.name}</option>)}</select></div> : null}
      <div><Label htmlFor="report-payment">Payment Method</Label><select id="report-payment" className="ui-input" value={paymentMethod} onChange={(event) => { setPaymentMethod(event.target.value); setPage(1); setRefundPage(1) }}><option value="">All</option><option value="cash">Cash</option><option value="credit">Credit / Utang</option></select></div>
      <div><Label htmlFor="report-from">From</Label><Input id="report-from" type="date" disabled={period !== 'custom'} value={period === 'custom' ? from : data?.filters.from ?? ''} onChange={(event) => { setFrom(event.target.value); setPage(1); setRefundPage(1) }} /></div>
      <div><Label htmlFor="report-to">To</Label><Input id="report-to" type="date" disabled={period !== 'custom'} min={from || undefined} value={period === 'custom' ? to : data?.filters.to ?? ''} onChange={(event) => { setTo(event.target.value); setPage(1); setRefundPage(1) }} /></div>
    </div>
    {error ? <Alert tone="warning">{error}</Alert> : null}
    {summary ? <div className="sales-report__summary">
      <article><span>Total Net Sales</span><strong>{formatPrice(summary.netEconomicSales)}</strong><small>{summary.transactions} recorded transaction{summary.transactions === 1 ? '' : 's'}</small></article>
      <article><span>Cash / Product Sale</span><strong>{formatPrice(summary.cashProductSales)}</strong><small>Before Refunds</small></article>
      <article><span>Customer Receivable</span><strong>{formatPrice(summary.customerReceivableSales)}</strong><small>Recorded Credit sales</small></article>
      <article><span>MISC</span><strong>{formatPrice(summary.miscSales)}</strong><small>Before Refunds</small></article>
      <article className="sales-report__adjustments">
        <h2>Sales Adjustments</h2>
        <div className="sales-report__adjustment-values">
          <div><strong>{formatPrice(summary.seniorDiscounts)}</strong><small>Senior Discounts</small></div>
          <div><strong>{formatPrice(summary.voidSales)}</strong><small>Void Sales</small></div>
          <div><strong>{formatPrice(summary.economicRefunds)}</strong><small>Refunds ({summary.refundCount})</small></div>
        </div>
        <dl className="sales-report__reconciliation">
          <div><dt>Sales Before Refunds</dt><dd>{formatPrice(summary.totalSales)}</dd></div>
          <div><dt>Less: Refunds</dt><dd>{formatPrice(summary.economicRefunds)}</dd></div>
          <div><dt>Total Net Sales</dt><dd><strong>{formatPrice(summary.netEconomicSales)}</strong></dd></div>
        </dl>
      </article>
    </div> : null}
    <section className={`sales-report__transactions${stationScoped ? ' sales-report__transactions--station-scoped' : ''}`}>
      <div className="sales-report__transactions-head"><h2>Sales Transactions</h2></div>
      {needsDates ? <p>Select From and To dates to run the report.</p> : loading || (!data && !error) ? <LoadingState label="Loading sales reportâ€¦" /> : null}
      {data ? <>
        <Table columns={columns} rows={data.orders.data} rowKey={(row) => String(row.id)} emptyMessage="No sales transactions found for the selected filters." />
        <Pagination currentPage={data.orders.meta.current_page} lastPage={data.orders.meta.last_page} label="Sales Report" onPageChange={setPage} pageSize={pageSize} onPageSizeChange={(size) => { setPageSize(size); setPage(1); setRefundPage(1) }} />
      </> : null}
    </section>
    {data ? <section className="sales-report__transactions sales-report__refunds">
      <div className="sales-report__transactions-head">
        <h2>Refund Transactions</h2>
        <p>Refunds recorded within the selected date range. Status is shown as of the end of that period.</p>
      </div>
      <Table columns={salesRefundColumns} rows={data.refunds.data} rowKey={(row) => String(row.id)} emptyMessage="No Refunds posted for the selected filters." />
      {data.summary.refundCount > 0 ? <dl className="sales-report__refund-total">
        <dt>Total Refunds</dt><dd>{formatPrice(data.summary.economicRefunds)}</dd>
      </dl> : null}
      <Pagination currentPage={data.refunds.meta.current_page} lastPage={data.refunds.meta.last_page} label="Refund Transactions" onPageChange={setRefundPage} />
    </section> : null}
    <Modal open={detail !== null || detailLoading} title="Order Details" size="large" onClose={() => { detailAbort.current?.abort(); setDetailLoading(false); setDetail(null) }}>{detailLoading ? <LoadingState label="Loading orderâ€¦" /> : detail ? <OrderDetailView order={detail} /> : null}</Modal>
  </section>
}
