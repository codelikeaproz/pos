import { ListPeriodSummary } from '../components/ui/ListPeriodSummary'
import { DatePeriodFilter, useDatePeriod } from '../components/ui/DatePeriodFilter'
import { useSearchParams } from 'react-router-dom'
import { useCallback, useEffect, useRef, useState } from 'react'
import { Alert } from '../components/feedback/Alert'
import { LoadingState } from '../components/feedback/LoadingState'
import { Modal } from '../components/feedback/Modal'
import { Label } from '../components/ui/Label'
import { Pagination, type AdminPageSize } from '../components/ui/Pagination'
import { SearchField } from '../components/ui/SearchField'
import type { CustomerSort } from '../components/ui/CustomerSortHeader'
import { PendingRefundPayouts } from '../features/refunds/PendingRefundPayouts'
import { OrderDetailView } from '../features/orders/OrderDetailView'
import { OrTransactionTable } from '../features/orders/OrTransactionTable'
import { useAuth } from '../features/auth/AuthContext'
import { getUserFacingApiMessage } from '../services/apiClient'
import { loadMiscOrderDetail, loadOrTransactionDetail, loadOrTransactions } from '../services/orderService'
import { loadStationItemOptions } from '../services/stationItemService'
import type { OrderDetail, OrderHistoryList, OrderHistoryRow } from '../types/order'
import type { InventoryOption } from '../types/stationItem'
import './transactions-page.css'

const EMPTY: OrderHistoryList = { orders: [], currentPage: 1, lastPage: 1, total: 0 }

export function OrTransactionsPage() {
  const { currentUser } = useAuth()
  const stationScoped = currentUser?.role !== 'admin'
  const [list, setList] = useState(EMPTY)
  const [params] = useSearchParams()
  const initialSearch = params.get('search') ?? ''
  const [searchInput, setSearchInput] = useState(initialSearch)
  const [search, setSearch] = useState(initialSearch)
  const datePeriod = useDatePeriod('this_month')
  const { fromDate, toDate } = datePeriod
  const [stationId, setStationId] = useState(() => stationScoped ? '' : params.get('station_id') ?? '')
  const [customerSort, setCustomerSort] = useState<CustomerSort>('')
  const [stations, setStations] = useState<InventoryOption[]>([])
  const [page, setPage] = useState(1)
  const [pageSize, setPageSize] = useState<AdminPageSize>(10)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [detail, setDetail] = useState<OrderDetail | null>(null)
  const [detailLoading, setDetailLoading] = useState(false)
  const [pendingRevision, setPendingRevision] = useState(0)
  const refreshPending = () => setPendingRevision((revision) => revision + 1)
  const detailAbort = useRef<AbortController | null>(null)

  useEffect(() => () => detailAbort.current?.abort(), [])

  useEffect(() => {
    const timeout = window.setTimeout(() => { setPage(1); setSearch(searchInput.trim()) }, 350)
    return () => window.clearTimeout(timeout)
  }, [searchInput])

  useEffect(() => {
    if (stationScoped) return
    const controller = new AbortController()
    void loadStationItemOptions('', controller.signal).then((options) => { if (!controller.signal.aborted) setStations(options.stations) }).catch(() => { if (!controller.signal.aborted) setStations([]) })
    return () => controller.abort()
  }, [stationScoped])

  const load = useCallback(async (signal?: AbortSignal) => {
    setLoading(true); setError(null)
    try {
      const next = await loadOrTransactions({ search, fromDate, toDate, stationId, customerSort, page, perPage: pageSize }, signal)
      if (!signal?.aborted) setList(next)
    }
    catch (failure) { if (!signal?.aborted) { setList(EMPTY); setError(getUserFacingApiMessage(failure)) } }
    finally { if (!signal?.aborted) setLoading(false) }
  }, [customerSort, fromDate, page, pageSize, search, stationId, toDate])

  useEffect(() => { const controller = new AbortController(); void load(controller.signal); return () => controller.abort() }, [load])

  async function view(orderId: number, isMisc = false): Promise<void> {
    detailAbort.current?.abort()
    const controller = new AbortController()
    detailAbort.current = controller
    setDetailLoading(true); setError(null)
    try { const value = await (isMisc ? loadMiscOrderDetail : loadOrTransactionDetail)(orderId, controller.signal); if (!controller.signal.aborted) setDetail(value) }
    catch (failure) { if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure)) }
    finally { if (!controller.signal.aborted) setDetailLoading(false) }
  }

  const filtered = Boolean(search || fromDate || toDate || stationId)

  return <section className="page transactions-page">
    <header className="page__header"><div><h1 className="page__title">O.R Transactions</h1><p className="page__description">Review completed POS Orders and their Refund history.</p></div><PendingRefundPayouts key={stationId} stationId={stationId} revision={pendingRevision} initiallyOpen={params.get('pending_refunds') === '1'} onView={(id, isMisc) => void view(id, isMisc)} /></header>
    <div className="transaction-filters page-filter-bar">
      <SearchField value={searchInput} onChange={setSearchInput} onClear={() => { setSearchInput(''); setSearch(''); setPage(1) }} placeholder="Search Order number, Customer, Station, or Cashier..." label="Search O.R transactions" className="transaction-search" />
      {!stationScoped ? <div><Label htmlFor="or-station">Station</Label><select id="or-station" className="ui-input" value={stationId} onChange={(event) => { setStationId(event.target.value); setPage(1) }}><option value="">All Stations</option>{stations.map((station) => <option key={station.id} value={station.id}>{station.name}</option>)}</select></div> : null}
      <DatePeriodFilter id="or-period" value={datePeriod.value} onChange={(value) => { datePeriod.setValue(value); setPage(1) }} />
    </div>
    {error ? <Alert tone="warning">{error}</Alert> : null}
    <ListPeriodSummary total={!loading && !error ? list.total : undefined} label="O.R transaction" from={fromDate} to={toDate} matchingRange={list.matchingRange} />
    {loading ? <LoadingState label="Loading O.R transactions…" /> : <OrTransactionTable orders={list.orders} emptyMessage={filtered ? 'No O.R transactions found.' : 'No completed transactions yet.'} customerSort={customerSort} onCustomerSort={(value) => { setCustomerSort(value); setPage(1) }} onView={(order) => void view(order.id)} />}
    {!loading ? <Pagination currentPage={list.currentPage} lastPage={list.lastPage} label="O.R Transaction" onPageChange={setPage} pageSize={pageSize} onPageSizeChange={(value) => { setPageSize(value); setPage(1) }} /> : null}
    <Modal open={detail !== null || detailLoading} title="O.R Transaction Details" size="large" onClose={() => { detailAbort.current?.abort(); setDetailLoading(false); setDetail(null); refreshPending() }}>{detailLoading ? <LoadingState label="Loading transaction details…" /> : detail ? <OrderDetailView order={detail} showOrNumber refunds onRefundActivity={refreshPending} /> : null}</Modal>
  </section>
}
