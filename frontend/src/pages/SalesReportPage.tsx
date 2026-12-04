import { useEffect, useRef, useState } from 'react'
import { Alert } from '../components/feedback/Alert'
import { LoadingState } from '../components/feedback/LoadingState'
import { Modal } from '../components/feedback/Modal'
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
  const [page, setPage] = useState(1)
  const [pageSize, setPageSize] = useState<AdminPageSize>(10)
  const [data, setData] = useState<SalesReportData | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [detail, setDetail] = useState<OrderDetail | null>(null)
  const [detailLoading, setDetailLoading] = useState(false)
  const [exporting, setExporting] = useState(false)
  const detailAbort = useRef<AbortController | null>(null)

  useEffect(() => { const timeout = window.setTimeout(() => { setSearch(searchInput.trim()); setPage(1) }, 350); return () => window.clearTimeout(timeout) }, [searchInput])
  useEffect(() => {
    if (period === 'custom' && (!from || !to)) { setData(null); setLoading(false); return }
    const controller = new AbortController(); setLoading(true); setError(null)
    void loadSalesReport({ period, from, to, stationId, paymentMethod, search, page, perPage: pageSize }, controller.signal)
      .then(setData).catch((failure) => { if (!controller.signal.aborted) { setData(null); setError(getUserFacingApiMessage(failure)) } })
      .finally(() => { if (!controller.signal.aborted) setLoading(false) })
    return () => controller.abort()
  }, [from, page, pageSize, paymentMethod, period, search, stationId, to])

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
    { key: 'station', header: 'Station', render: (row) => row.station.name },
    { key: 'cashier', header: 'Cashier', render: (row) => row.cashier.name },
    { key: 'discount', header: 'Discount', align: 'right', render: (row) => formatPrice(row.discountAmount) },
    { key: 'status', header: 'Status', render: (row) => row.status.replaceAll('_', ' ') },
    { key: 'void', header: 'Void', align: 'right', render: (row) => formatPrice(row.voidAmount) },
    { key: 'total', header: 'Amount', align: 'right', render: (row) => formatPrice(row.netAmount) },
    { key: 'view', header: 'View', align: 'center', render: (row) => <Button variant="outline" className="table-icon-action" icon={<AppIcons.view size={18} strokeWidth={iconStroke} />} aria-label={`View ${row.orderNumber ?? row.orNumber}`} title={`View ${row.orderNumber ?? row.orNumber}`} onClick={() => void view(row)} /> }
  ]
  const summary = data?.summary

  return <section className="page sales-report-page">
    <header className="page__header"><div><h1 className="page__title">Sales Report</h1><p className="page__description">Review historical sales and transaction activity.</p></div>{currentUser?.role !== 'manager' ? <Button variant="outline" disabled={exporting || loading || (period === 'custom' && (!from || !to))} onClick={() => void exportExcel()} icon={<AppIcons.exportExcel size={18} />}>{exporting ? 'Exporting…' : 'Export Excel'}</Button> : null}</header>
    <div className="page-filter-bar">
      <SearchField value={searchInput} onChange={setSearchInput} onClear={() => { setSearchInput(''); setSearch(''); setPage(1) }} placeholder="Search Order, Customer, Cashier, or Station..." label="Search sales transactions" />
      <div><Label htmlFor="report-period">Period</Label><select id="report-period" className="ui-input" value={period} onChange={(event) => { setPeriod(event.target.value as SalesReportPeriod); setPage(1) }}><option value="today">Today</option><option value="yesterday">Yesterday</option><option value="this_week">This Week</option><option value="this_month">This Month</option><option value="custom">Custom Range</option></select></div>
      {!stationScoped ? <div><Label htmlFor="report-station">Station</Label><select id="report-station" className="ui-input" value={stationId} onChange={(event) => { setStationId(event.target.value); setPage(1) }}><option value="">All Stations</option>{data?.stations.map((station) => <option key={station.id} value={station.id}>{station.name}</option>)}</select></div> : null}
      <div><Label htmlFor="report-payment">Payment Method</Label><select id="report-payment" className="ui-input" value={paymentMethod} onChange={(event) => { setPaymentMethod(event.target.value); setPage(1) }}><option value="">All</option><option value="cash">Cash</option><option value="credit">Credit / Utang</option></select></div>
      <div><Label htmlFor="report-from">From</Label><Input id="report-from" type="date" disabled={period !== 'custom'} value={period === 'custom' ? from : data?.filters.from ?? ''} onChange={(event) => { setFrom(event.target.value); setPage(1) }} /></div>
      <div><Label htmlFor="report-to">To</Label><Input id="report-to" type="date" disabled={period !== 'custom'} min={from || undefined} value={period === 'custom' ? to : data?.filters.to ?? ''} onChange={(event) => { setTo(event.target.value); setPage(1) }} /></div>
    </div>
    {error ? <Alert tone="warning">{error}</Alert> : null}
    <div className="sales-report__summary" aria-busy={loading}>{[
      ['Product Sales', formatPrice(summary?.productSales ?? '0')], ['MISC', formatPrice(summary?.miscSales ?? '0')], ['Total Sales', formatPrice(summary?.totalSales ?? '0')], ['Void Sales', formatPrice(summary?.voidSales ?? '0')], ['Transactions', summary?.transactions ?? 0], ['Credit / Utang', formatPrice(summary?.creditSales ?? '0')], ['Senior Discounts', formatPrice(summary?.seniorDiscounts ?? '0')]
    ].map(([label, value]) => <article key={label}><span>{label}</span><strong>{value}</strong></article>)}</div>
    <section className="sales-report__transactions">
      <div className="sales-report__transactions-head"><div><h2>Sales Transactions</h2><p>{data?.orders.meta.total ?? 0} transaction{data?.orders.meta.total === 1 ? '' : 's'}</p></div></div>
      {loading ? <LoadingState label="Loading sales report…" /> : <Table columns={columns} rows={data?.orders.data ?? []} rowKey={(row) => String(row.id)} emptyMessage="No sales transactions found for the selected filters." />}
      {data && !loading ? <Pagination currentPage={data.orders.meta.current_page} lastPage={data.orders.meta.last_page} label="Sales Report" onPageChange={setPage} pageSize={pageSize} onPageSizeChange={(size) => { setPageSize(size); setPage(1) }} /> : null}
    </section>
    <Modal open={detail !== null || detailLoading} title="Order Details" size="large" onClose={() => { detailAbort.current?.abort(); setDetailLoading(false); setDetail(null) }}>{detailLoading ? <LoadingState label="Loading order…" /> : detail ? <OrderDetailView order={detail} /> : null}</Modal>
  </section>
}
