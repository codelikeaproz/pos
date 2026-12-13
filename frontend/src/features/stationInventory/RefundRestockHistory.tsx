import { useEffect, useState } from 'react'
import { Alert } from '../../components/feedback/Alert'
import { LoadingState } from '../../components/feedback/LoadingState'
import { Modal } from '../../components/feedback/Modal'
import { Button } from '../../components/ui/Button'
import { Pagination } from '../../components/ui/Pagination'
import { Table, type TableColumn } from '../../components/ui/Table'
import { formatManilaDateTime } from '../../lib/dateTime'
import { formatQuantity } from '../../lib/posCalculations'
import { apiRequest, getUserFacingApiMessage } from '../../services/apiClient'
import type { StationItem } from '../../types/stationItem'

type Restock = { id: number; station: string; product: string; quantity: string; actor: string | null; createdAt: string; refundNumber: string }
type RestockPage = { data: Restock[]; current_page: number; last_page: number }
const columns: TableColumn<Restock>[] = [
  { key: 'refund', header: 'Refund', render: (row) => row.refundNumber },
  { key: 'product', header: 'Product', render: (row) => row.product },
  { key: 'station', header: 'Station', render: (row) => row.station },
  { key: 'qty', header: 'Restored Qty', align: 'right', render: (row) => formatQuantity(row.quantity) },
  { key: 'actor', header: 'Recorded By', render: (row) => row.actor ?? '—' },
  { key: 'time', header: 'Recorded (Manila)', render: (row) => formatManilaDateTime(row.createdAt) }
]

export function RefundRestockHistory({ item }: { item: StationItem }) {
  const [open, setOpen] = useState(false)
  const [page, setPage] = useState(1)
  const [result, setResult] = useState<RestockPage | null>(null)
  const [error, setError] = useState('')
  useEffect(() => {
    if (!open) return
    const controller = new AbortController()
    setResult(null); setError('')
    void apiRequest<RestockPage>('/api/station-items/' + item.id + '/refund-restocks?page=' + page, { signal: controller.signal })
      .then((data) => { if (!controller.signal.aborted) setResult(data) })
      .catch((failure) => { if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure)) })
    return () => controller.abort()
  }, [item.id, open, page])

  return <>
    <Button variant="outline" onClick={() => { setPage(1); setOpen(true) }} aria-label={'View Refund restocks for ' + item.item.name}>
      {formatQuantity(item.recorded_refund_restock_quantity)}
    </Button>
    <Modal open={open} title="Refund Restock History" size="large" onClose={() => setOpen(false)}>
      {error ? <Alert tone="error">{error}</Alert> : result ? <>
        <Table columns={columns} rows={result.data} rowKey={(row) => String(row.id)} emptyMessage="No Refund restocks found." />
        <Pagination currentPage={result.current_page} lastPage={result.last_page} label="Refund Restocks" onPageChange={setPage} />
      </> : <LoadingState label="Loading Refund restocks…" />}
    </Modal>
  </>
}
