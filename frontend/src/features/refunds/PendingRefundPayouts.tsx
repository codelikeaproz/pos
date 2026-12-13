import { useEffect, useState } from 'react'
import { Alert } from '../../components/feedback/Alert'
import { LoadingState } from '../../components/feedback/LoadingState'
import { Modal } from '../../components/feedback/Modal'
import { Button } from '../../components/ui/Button'
import { Pagination } from '../../components/ui/Pagination'
import { SearchField } from '../../components/ui/SearchField'
import { Table } from '../../components/ui/Table'
import { getUserFacingApiMessage } from '../../services/apiClient'
import { loadPendingRefundPayouts } from '../../services/refundService'
import { refundColumns } from './RefundReportTable'

export function PendingRefundPayouts({ stationId = '', initiallyOpen = false, onView }: { stationId?: string; initiallyOpen?: boolean; onView: (orderId: number, isMisc: boolean) => void }) {
  const [open, setOpen] = useState(initiallyOpen)
  const [input, setInput] = useState('')
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [result, setResult] = useState<Awaited<ReturnType<typeof loadPendingRefundPayouts>> | null>(null)
  const [error, setError] = useState('')
  useEffect(() => {
    const timer = window.setTimeout(() => { setSearch(input.trim()); setPage(1) }, 350)
    return () => window.clearTimeout(timer)
  }, [input])
  useEffect(() => {
    if (!open) return
    const controller = new AbortController()
    setResult(null); setError('')
    void loadPendingRefundPayouts(page, search, stationId, controller.signal)
      .then((data) => { if (!controller.signal.aborted) setResult(data) })
      .catch((failure) => { if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure)) })
    return () => controller.abort()
  }, [open, search, stationId, page])

  return <>
    <Button variant="outline" onClick={() => { setPage(1); setOpen(true) }}>Pending Refund Payouts</Button>
    <Modal open={open} title="Pending Refund Payouts" size="wide" onClose={() => setOpen(false)}>
      <SearchField value={input} onChange={setInput} onClear={() => { setInput(''); setSearch(''); setPage(1) }}
        label="Search payout obligations" placeholder="Search Refund, Order, O.R., or MISC reference" />
      {error ? <Alert tone="error">{error}</Alert> : result ? <>
        <Table columns={[...refundColumns, { key: 'view', header: 'Transaction', render: (row) =>
          <Button variant="outline" onClick={() => { setOpen(false); onView(row.order_id, row.transaction_type === 'MISC') }}>View</Button> }]}
          rows={result.data} rowKey={(row) => String(row.id)} emptyMessage="No pending Refund payouts found." />
        <Pagination currentPage={result.meta.current_page} lastPage={result.meta.last_page} label="Pending Refund Payouts" onPageChange={setPage} />
      </> : <LoadingState label="Loading pending Refund payouts…" />}
    </Modal>
  </>
}
