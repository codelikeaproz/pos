import { ListPeriodSummary } from '../components/ui/ListPeriodSummary'
import { DatePeriodFilter, useDatePeriod } from '../components/ui/DatePeriodFilter'
import { useCallback, useEffect, useState } from 'react'
import { Alert } from '../components/feedback/Alert'
import { LoadingState } from '../components/feedback/LoadingState'
import { Modal } from '../components/feedback/Modal'
import { Label } from '../components/ui/Label'
import { SearchField } from '../components/ui/SearchField'
import { Pagination, type AdminPageSize } from '../components/ui/Pagination'
import { useAuth } from '../features/auth/AuthContext'
import { OrderDetailView } from '../features/orders/OrderDetailView'
import { TransactionTable } from '../features/orders/TransactionTable'
import { getUserFacingApiMessage } from '../services/apiClient'
import { loadOrderDetail, loadOrderHistory } from '../services/orderService'
import { loadStationItemOptions } from '../services/stationItemService'
import type { OrderDetail, OrderHistoryList, OrderHistoryRow } from '../types/order'
import type { InventoryOption } from '../types/stationItem'
import './transactions-page.css'

const EMPTY: OrderHistoryList = { orders: [], currentPage: 1, lastPage: 1, total: 0 }

export function TransactionsPage() {
  const { currentUser } = useAuth()
  const [list, setList] = useState(EMPTY)
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const datePeriod = useDatePeriod()
  const { fromDate, toDate } = datePeriod
  const [stationId, setStationId] = useState('')
  const [stations, setStations] = useState<InventoryOption[]>([])
  const [page, setPage] = useState(1)
  const [pageSize, setPageSize] = useState<AdminPageSize>(10)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [detail, setDetail] = useState<OrderDetail | null>(null)
  const [detailLoading, setDetailLoading] = useState(false)

  useEffect(() => {
    const timeout = window.setTimeout(() => { setPage(1); setSearch(searchInput.trim()) }, 350)
    return () => window.clearTimeout(timeout)
  }, [searchInput])

  useEffect(() => {
    if (currentUser?.role !== 'admin') return
    const controller = new AbortController()
    void loadStationItemOptions('', controller.signal).then((options) => setStations(options.stations)).catch(() => setStations([]))
    return () => controller.abort()
  }, [currentUser?.role])

  const load = useCallback(async (signal?: AbortSignal) => {
    setLoading(true); setError(null)
    try { const result = await loadOrderHistory({ search, fromDate, toDate, stationId, page, perPage: pageSize }, signal); if (!signal?.aborted) setList(result) }
    catch (loadError) { if (!signal?.aborted) { setList(EMPTY); setError(getUserFacingApiMessage(loadError)) } }
    finally { if (!signal?.aborted) setLoading(false) }
  }, [fromDate, page, pageSize, search, stationId, toDate])

  useEffect(() => { const controller = new AbortController(); void load(controller.signal); return () => controller.abort() }, [load])

  async function view(order: OrderHistoryRow): Promise<void> {
    setDetailLoading(true); setError(null)
    try { setDetail(await loadOrderDetail(order.id)) }
    catch (loadError) { setError(getUserFacingApiMessage(loadError)) }
    finally { setDetailLoading(false) }
  }

  const filtered = Boolean(search || fromDate || toDate || stationId)

  return <section className="page transactions-page">
    <header className="page__header"><div><h1 className="page__title">Transaction History</h1><p className="page__description">Review completed sales and record full or partial Voids.</p></div></header>
    <div className="transaction-filters page-filter-bar">
      <SearchField value={searchInput} onChange={setSearchInput} onClear={() => { setSearchInput(''); setSearch(''); setPage(1) }} placeholder="Search order number, cashier, or Station..." label="Search transactions" className="transaction-search" />
      {currentUser?.role === 'admin' ? <div><Label htmlFor="history-station">Station</Label><select id="history-station" className="ui-input" value={stationId} onChange={(event) => { setStationId(event.target.value); setPage(1) }}><option value="">All Stations</option>{stations.map((station) => <option key={station.id} value={station.id}>{station.name}</option>)}</select></div> : null}
      <DatePeriodFilter id="history-period" value={datePeriod.value} onChange={(value) => { datePeriod.setValue(value); setPage(1) }} />
    </div>
    {error ? <Alert tone="warning">{error}</Alert> : null}
    <ListPeriodSummary total={!loading && !error ? list.total : undefined} label="transaction" from={fromDate} to={toDate} matchingRange={list.matchingRange} />
    {loading ? <LoadingState label="Loading transactions…" /> : <TransactionTable orders={list.orders} emptyMessage={filtered ? 'No transactions found.' : 'No transactions yet.'} onView={(order) => void view(order)} />}
    {!loading && <Pagination currentPage={list.currentPage} lastPage={list.lastPage} label="Transaction" onPageChange={setPage} pageSize={pageSize} onPageSizeChange={(value) => { setPageSize(value); setPage(1) }} />}
    <Modal open={detail !== null || detailLoading} title="Order Details" size="large" onClose={() => { if (!detailLoading) setDetail(null) }}>{detailLoading ? <LoadingState label="Loading order details…" /> : detail ? <OrderDetailView order={detail} /> : null}</Modal>
  </section>
}
