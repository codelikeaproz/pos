import { useCallback, useEffect, useState } from 'react'
import { Alert } from '../components/feedback/Alert'
import { LoadingState } from '../components/feedback/LoadingState'
import { Modal } from '../components/feedback/Modal'
import { Button } from '../components/ui/Button'
import { Pagination, type AdminPageSize } from '../components/ui/Pagination'
import { SearchField } from '../components/ui/SearchField'
import { Table, type TableColumn } from '../components/ui/Table'
import { OrderDetailView } from '../features/orders/OrderDetailView'
import { formatManilaDateTime } from '../lib/dateTime'
import { AppIcons, iconStroke } from '../lib/icons'
import { formatPrice } from '../lib/posCalculations'
import { getUserFacingApiMessage } from '../services/apiClient'
import { loadMiscOrder, loadMiscOrders } from '../services/miscCollectionService'
import type { OrderDetail, OrderHistoryRow } from '../types/order'

export function MiscCollectionsPage() {
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [pageSize, setPageSize] = useState<AdminPageSize>(10)
  const [rows, setRows] = useState<OrderHistoryRow[]>([])
  const [lastPage, setLastPage] = useState(1)
  const [total, setTotal] = useState(0)
  const [loading, setLoading] = useState(true)
  const [detail, setDetail] = useState<OrderDetail | null>(null)
  const [detailLoading, setDetailLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => { const timer = window.setTimeout(() => { setSearch(searchInput.trim()); setPage(1) }, 300); return () => window.clearTimeout(timer) }, [searchInput])
  const load = useCallback(async (signal?: AbortSignal) => {
    setLoading(true); setError(null)
    try { const result = await loadMiscOrders(search, page, pageSize, signal); setRows(result.orders); setLastPage(result.lastPage); setTotal(result.total) }
    catch (failure) { if (!signal?.aborted) setError(getUserFacingApiMessage(failure)) }
    finally { if (!signal?.aborted) setLoading(false) }
  }, [page, pageSize, search])
  useEffect(() => { const controller = new AbortController(); void load(controller.signal); return () => controller.abort() }, [load])

  async function view(row: OrderHistoryRow): Promise<void> {
    setDetailLoading(true); setError(null)
    try { setDetail(await loadMiscOrder(row.id)) }
    catch (failure) { setError(getUserFacingApiMessage(failure)) }
    finally { setDetailLoading(false) }
  }

  const columns: TableColumn<OrderHistoryRow>[] = [
    { key: 'or', header: 'O.R Number', render: (row) => row.orNumber },
    { key: 'reference', header: 'Reference Number', render: (row) => row.miscReferenceNumber },
    { key: 'date', header: 'Date', render: (row) => formatManilaDateTime(row.orderedAt) },
    { key: 'station', header: 'Station', render: (row) => row.station.name },
    { key: 'payer', header: 'Organization / Payer', render: (row) => row.miscPayerName },
    { key: 'mop', header: 'MOP', render: (row) => row.paymentMethod === 'credit' ? 'Credit / Utang' : 'Cash' },
    { key: 'cashier', header: 'Cashier', render: (row) => row.cashier.name },
    { key: 'discount', header: 'Discount', align: 'right', render: (row) => formatPrice(row.discountAmount) },
    { key: 'total', header: 'Amount', align: 'right', render: (row) => formatPrice(row.netAmount) },
    { key: 'view', header: 'View', align: 'center', render: (row) => <Button variant="outline" className="table-icon-action" icon={<AppIcons.view size={18} strokeWidth={iconStroke} />} aria-label={`View ${row.orNumber ?? row.orderNumber}`} title={`View ${row.orNumber ?? row.orderNumber}`} onClick={() => void view(row)} /> },
  ]

  return <section className="page"><header className="page__header"><div><h1 className="page__title">MISC Orders</h1><p className="page__description">Review item-based MISC Orders separately from regular Product Sales.</p></div></header>
    <SearchField value={searchInput} onChange={setSearchInput} onClear={() => setSearchInput('')} placeholder="Search O.R, Order, reference, payer, or description…" label="Search MISC Orders" />
    {error ? <Alert tone="warning">{error}</Alert> : null}<p className="transaction-summary">{total} MISC Order{total === 1 ? '' : 's'}</p>
    {loading ? <LoadingState label="Loading MISC Orders…" /> : <Table columns={columns} rows={rows} rowKey={(row) => String(row.id)} emptyMessage="No MISC Orders found." />}
    {!loading ? <Pagination currentPage={page} lastPage={lastPage} label="MISC Order" onPageChange={setPage} pageSize={pageSize} onPageSizeChange={(value) => { setPageSize(value); setPage(1) }} /> : null}
    <Modal open={detail !== null || detailLoading} title="MISC Order Details" size="large" onClose={() => setDetail(null)}>{detailLoading ? <LoadingState label="Loading MISC Order…" /> : detail ? <OrderDetailView order={detail} showOrNumber refunds /> : null}</Modal>
  </section>
}
