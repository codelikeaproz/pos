import { useEffect, useRef, useState } from 'react'
import { KpiCard, type Kpi } from '../components/ui/KpiCard'
import { Alert } from '../components/feedback/Alert'
import { LoadingState } from '../components/feedback/LoadingState'
import { Modal } from '../components/feedback/Modal'
import { OrderStatusBadge } from '../features/orders/OrderStatusBadge'
import { Badge } from '../components/ui/Badge'
import { Button } from '../components/ui/Button'
import { SearchField } from '../components/ui/SearchField'
import { Pagination, type AdminPageSize } from '../components/ui/Pagination'
import { Table, type TableColumn } from '../components/ui/Table'
import { OrderDetailView } from '../features/orders/OrderDetailView'
import { PendingCashRefundNotice } from '../features/refunds/PendingCashRefundNotice'
import { salesRefundColumns } from '../features/refunds/RefundReportTable'
import { useAuth } from '../features/auth/AuthContext'
import { AppIcons, iconStroke } from '../lib/uiIcons'
import { formatPrice as peso } from '../lib/posCalculations'
import { getUserFacingApiMessage } from '../services/apiClient'
import { loadDashboard, type DashboardData } from '../services/dashboardService'
import { loadOrTransactionDetail } from '../services/orderService'
import type { OrderDetail, OrderHistoryRow } from '../types/order'
import '../components/layout/page.css'
import './dashboard-page.css'


export function DashboardPage() {
  const { currentUser } = useAuth()
  const stationScoped = currentUser?.role === 'manager'
  const [stationId, setStationId] = useState('')
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [paymentMethod, setPaymentMethod] = useState('')
  const [page, setPage] = useState(1)
  const [pageSize, setPageSize] = useState<AdminPageSize>(10)
  const [refundPage, setRefundPage] = useState(1)
  const [refundPageSize, setRefundPageSize] = useState<AdminPageSize>(10)
  const [data, setData] = useState<DashboardData | null>(null)
  const [stations, setStations] = useState<DashboardData['stations']>([])
  const [salesLoading, setSalesLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [detail, setDetail] = useState<OrderDetail | null>(null)
  const [detailLoading, setDetailLoading] = useState(false)
  const detailAbort = useRef<AbortController | null>(null)

  useEffect(() => {
    const term = searchInput.trim()
    if (term === search) return
    const timer = window.setTimeout(() => { setSearch(term); setPage(1) }, 350)
    return () => window.clearTimeout(timer)
  }, [searchInput, search])

  useEffect(() => {
    const controller = new AbortController()
    setSalesLoading(true)
    setError(null)

    void loadDashboard({ stationId, search, paymentMethod, page, perPage: pageSize, refundPage, refundPerPage: refundPageSize }, controller.signal)
      .then((result) => {
        if (!controller.signal.aborted) { setStations(result.stations); setData(result) }
      })
      .catch((failure) => { if (!controller.signal.aborted) { setData(null); setError(getUserFacingApiMessage(failure)) } })
      .finally(() => {
        if (!controller.signal.aborted) setSalesLoading(false)
      })
    return () => controller.abort()
  }, [stationId, search, paymentMethod, page, pageSize, refundPage, refundPageSize])

  useEffect(() => () => detailAbort.current?.abort(), [])

  async function view(order: OrderHistoryRow): Promise<void> {
    detailAbort.current?.abort()
    const controller = new AbortController()
    detailAbort.current = controller
    setDetailLoading(true); setError(null)
    try {
      const result = await loadOrTransactionDetail(order.id, controller.signal)
      if (!controller.signal.aborted) setDetail(result)
    } catch (failure) {
      if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure))
    } finally {
      if (!controller.signal.aborted) setDetailLoading(false)
    }
  }

  const summary = data?.summary
  const selectedStation = stationScoped ? currentUser?.station?.name ?? 'Not assigned' : stations.find((station) => String(station.id) === stationId)?.name ?? 'All Stations'
  const date = data?.date ? new Intl.DateTimeFormat('en-PH', { timeZone: 'Asia/Manila', year: 'numeric', month: 'long', day: 'numeric' }).format(new Date(`${data.date}T12:00:00+08:00`)) : 'Today'
  const primaryKpis: Kpi[] = summary ? [
    { label: 'Today’s Net Sales', value: peso(summary.sales), context: `${summary.transactions} transaction${summary.transactions === 1 ? '' : 's'} today` },
    { label: 'Cash / Product Sale', value: peso(summary.cash), context: 'Regular Cash sales today' },
    { label: 'Customer Receivable', value: peso(summary.credit), context: 'Regular Credit sales today' },
    { label: 'MISC', value: peso(summary.misc), context: 'Miscellaneous sales before Refunds' },
    { label: 'Refunds Today', value: peso(summary.economicRefunds), context: `${summary.refundCount} Refund${summary.refundCount === 1 ? '' : 's'} today` },
    { label: 'Sales Before Refunds', value: peso(summary.salesBeforeRefunds), context: 'After Discounts and Voids' },
    { label: 'Senior Discounts', value: peso(summary.seniorDiscounts), context: 'Total discounts today' },
    { label: 'Void Sales', value: peso(summary.voidSales), context: 'Voided amount for today’s sales' }
  ] : []
  const columns: TableColumn<OrderHistoryRow>[] = [
    { key: 'number', header: 'Order Number', render: (row) => <div className="dashboard-sales-table__order">{row.orderNumber}{row.status !== 'COMPLETED' ? <OrderStatusBadge status={row.status} /> : null}</div> },
    { key: 'time', header: 'Time', render: (row) => new Intl.DateTimeFormat('en-PH', { timeZone: 'Asia/Manila', hour: 'numeric', minute: '2-digit' }).format(new Date(row.orderedAt)) },
    { key: 'customer', header: 'Customer', render: (row) => row.customer?.name ?? 'Walk-in' },
    { key: 'method', header: 'Payment Method', render: (row) => <Badge tone={row.paymentMethod === 'cash' ? 'success' : 'info'}>{row.paymentMethod === 'cash' ? 'Cash' : 'Credit / Utang'}</Badge> },
    ...(!stationScoped ? [{ key: 'station', header: 'Station', render: (row: OrderHistoryRow) => row.station.name }] : []),
    { key: 'cashier', header: 'Cashier', render: (row) => row.cashier.name },
    { key: 'total', header: 'Total', align: 'right', render: (row) => peso(row.totalAmount) },
    { key: 'remittance', header: 'Remittance Status', render: (row) => row.paymentMethod === 'credit' || row.status === 'VOIDED' ? 'Not applicable' : <Badge tone={row.remittedAt ? 'success' : 'warning'}>{row.remittedAt ? 'REMITTED' : 'UNREMITTED'}</Badge> },
    { key: 'view', header: 'View', align: 'right', render: (row) => <Button variant="outline" className="table-icon-action" icon={<AppIcons.view size={18} strokeWidth={iconStroke} />} aria-label={`View ${row.orderNumber}`} title={`View ${row.orderNumber}`} onClick={() => void view(row)} /> }
  ]

  return (
    <section className="page dashboard-page">
      <header className="page__header dashboard-page__header">
        <div><h1 className="page__title">Dashboard</h1><p className="page__description">{date} • {selectedStation}</p></div>
        {!stationScoped ? <label className="dashboard-page__station"><span>Station</span><select className="ui-input" value={stationId} onChange={(event) => {
          setData(null)
          setSalesLoading(true)
          setStationId(event.target.value)
          setPage(1)
          setRefundPage(1)
        }}><option value="">All Stations</option>{stations.map((station) => <option key={station.id} value={station.id}>{station.name}</option>)}</select></label> : null}
      </header>

      {error ? <Alert tone="warning">{error}</Alert> : null}

      {!summary && salesLoading ? <LoadingState label="Loading dashboard…" /> : null}
      {summary ? <>
        <section className="dashboard-page__operations" aria-labelledby="sales-overview-title">
          <h2 id="sales-overview-title">Sales Overview</h2>
          <div className="dashboard-page__kpis">{primaryKpis.map((kpi) => <KpiCard key={kpi.label} kpi={kpi} />)}</div>
        </section>
        <section className="dashboard-page__operations" aria-labelledby="operational-attention-title">
          <h2 id="operational-attention-title">Operational Attention</h2>
          <div className={stationScoped ? 'dashboard-page__secondary dashboard-page__secondary--manager' : 'dashboard-page__secondary'}>
            <KpiCard kpi={{ label: 'Cash Ready for Remittance', value: peso(summary.unremittedCash), context: 'Awaiting turnover to Accounting', tone: summary.unremittedCash !== '0.00' ? 'warning' : undefined }} />
            <article className={`kpi-card${summary.lowStock || summary.outOfStock ? ' kpi-card--warning' : ''}`}>
              <span className="kpi-card__label">Stock Alerts</span>
              <div className="dashboard-page__stock-counts">
                <div><strong>{summary.lowStock}</strong><small>Low Stock</small></div>
                <div><strong>{summary.outOfStock}</strong><small>Out of Stock</small></div>
              </div>
            </article>
            {stationScoped ? <KpiCard kpi={{ label: 'Active Cashiers', value: summary.activeCashiers ?? 0, context: 'Active Cashier accounts at this Station' }} /> : null}
            <KpiCard kpi={{ label: 'Pending Production', value: summary.pendingProduction, context: 'Awaiting confirmation', tone: summary.pendingProduction ? 'warning' : undefined }} />
          </div>
          <PendingCashRefundNotice summary={summary} stationId={stationId} />
        </section>
      </> : null}

      <section className="dashboard-page__sales">
        <div className="dashboard-page__sales-head">
          <div><div className="dashboard-page__sales-title"><h2>Today’s Sales</h2>{salesLoading && data ? <span className="dashboard-page__refreshing" role="status">Refreshing…</span> : null}</div>{data ? <p>{data.orders.meta.total} regular sale record{data.orders.meta.total === 1 ? '' : 's'}, including voids</p> : null}</div>
          <div className="dashboard-page__filters">
            {stationScoped ? <SearchField value={searchInput} onChange={setSearchInput} onClear={() => { setSearchInput(''); setSearch(''); setPage(1) }} label="Search today’s sales" placeholder="Search Order, O.R, Customer, or Cashier..." /> : null}
            <label><span>Payment Method</span><select className="ui-input" value={paymentMethod} onChange={(event) => { setPaymentMethod(event.target.value); setPage(1) }}><option value="">All</option><option value="cash">Cash</option><option value="credit">Credit / Utang</option></select></label>
          </div>
        </div>

        {data ? <div className={`dashboard-sales-table${stationScoped ? ' dashboard-sales-table--station-scoped' : ''}${salesLoading ? ' is-refreshing' : ''}${data.orders.data.length === 0 ? ' is-empty' : ''}`} aria-busy={salesLoading}><Table columns={columns} rows={data.orders.data} rowKey={(row) => String(row.id)} emptyMessage="No regular sales match this view." /></div> : null}
        {data ? <Pagination currentPage={data.orders.meta.current_page} lastPage={data.orders.meta.last_page} label="Today's Sales" onPageChange={setPage} pageSize={pageSize} onPageSizeChange={(size) => { setPageSize(size); setPage(1) }} /> : null}
      </section>

      {data ? <section className="dashboard-page__sales" aria-labelledby="dashboard-refunds-title" aria-busy={salesLoading}>
        <div className="dashboard-page__sales-head">
          <div>
            <h2 id="dashboard-refunds-title">Today’s Refunds</h2>
            <p>{data.refunds.meta.total} Refund{data.refunds.meta.total === 1 ? '' : 's'} posted today</p>
          </div>
        </div>
        <Table columns={salesRefundColumns} rows={data.refunds.data} rowKey={(row) => String(row.id)} emptyMessage="No Refunds were posted today." />
        <Pagination currentPage={data.refunds.meta.current_page} lastPage={data.refunds.meta.last_page} label="Today's Refunds" onPageChange={setRefundPage} pageSize={refundPageSize} onPageSizeChange={(size) => { setRefundPageSize(size); setRefundPage(1) }} />
      </section> : null}

      <Modal open={detail !== null || detailLoading} title="Order Details" size="large" onClose={() => { detailAbort.current?.abort(); setDetailLoading(false); setDetail(null) }}>
        {detailLoading ? <LoadingState label="Loading order…" /> : detail ? <OrderDetailView order={detail} showOrNumber /> : null}
      </Modal>
    </section>
  )
}
