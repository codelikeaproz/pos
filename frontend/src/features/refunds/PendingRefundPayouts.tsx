import { useEffect, useState } from 'react'
import { Alert } from '../../components/feedback/Alert'
import { LoadingState } from '../../components/feedback/LoadingState'
import { Modal } from '../../components/feedback/Modal'
import { Button } from '../../components/ui/Button'
import { Pagination } from '../../components/ui/Pagination'
import { SearchField } from '../../components/ui/SearchField'
import { Table } from '../../components/ui/Table'
import { getAuthToken } from '../../services/authToken'
import { getUserFacingApiMessage } from '../../services/apiClient'
import { loadPendingRefundPayouts } from '../../services/refundService'
import { refundColumns } from './RefundReportTable'
import './refund.css'

export function PendingRefundPayouts({ stationId = '', initiallyOpen = false, revision, onView }: { stationId?: string; initiallyOpen?: boolean; revision: number; onView: (orderId: number, isMisc: boolean) => void }) {
  const [open, setOpen] = useState(initiallyOpen)
  const [input, setInput] = useState('')
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [result, setResult] = useState<Awaited<ReturnType<typeof loadPendingRefundPayouts>> | null>(null)
  const [error, setError] = useState('')
  const [total, setTotal] = useState<{ stationId: string; revision: number; count: number } | null>(null)
  const count = total?.stationId === stationId && total.revision === revision ? total.count : undefined

  useEffect(() => {
    const controller = new AbortController()
    const token = getAuthToken()
    void loadPendingRefundPayouts(1, '', stationId, controller.signal)
      .then(({ meta }) => {
        if (!controller.signal.aborted && getAuthToken() === token) setTotal({ stationId, revision, count: meta.total })
      })
      .catch(() => { if (!controller.signal.aborted && getAuthToken() === token) setTotal(null) })
    return () => controller.abort()
  }, [stationId, revision])
  useEffect(() => {
    const timer = window.setTimeout(() => { setSearch(input.trim()); setPage(1) }, 350)
    return () => window.clearTimeout(timer)
  }, [input])
  useEffect(() => {
    if (!open) return
    const controller = new AbortController()
    const token = getAuthToken()
    setResult(null); setError('')
    void loadPendingRefundPayouts(page, search, stationId, controller.signal)
      .then((data) => { if (!controller.signal.aborted && getAuthToken() === token) setResult(data) })
      .catch((failure) => { if (!controller.signal.aborted && getAuthToken() === token) setError(getUserFacingApiMessage(failure)) })
    return () => controller.abort()
  }, [open, search, stationId, page, revision])

  return <>
    <PendingRefundButton count={count} onClick={() => { setPage(1); setOpen(true) }} />
    <Modal open={open} title="Pending Refunds" size="wide" onClose={() => setOpen(false)}>
      <SearchField value={input} onChange={setInput} onClear={() => { setInput(''); setSearch(''); setPage(1) }}
        label="Search payout obligations" placeholder="Search Refund, Order, O.R., or MISC reference" />
      {error ? <Alert tone="error">{error}</Alert> : result ? <>
        <Table columns={[...refundColumns, { key: 'view', header: 'Transaction', render: (row) =>
          <Button variant="outline" onClick={() => { setOpen(false); onView(row.order_id, row.transaction_type === 'MISC') }}>View</Button> }]}
          rows={result.data} rowKey={(row) => String(row.id)} emptyMessage="No pending Refund payouts found." />
        <Pagination currentPage={result.meta.current_page} lastPage={result.meta.last_page} label="Pending Refunds" onPageChange={setPage} />
      </> : <LoadingState label="Loading pending Refund payouts…" />}
    </Modal>
  </>
}

export function PendingRefundButton({ count, onClick }: { count?: number; onClick: () => void }) {
  return <Button onClick={onClick}>
    <span className="pending-refunds-button">Pending Refunds
      {count !== undefined && count > 0 ? <span className="pending-refunds-button__count">{count}</span> : null}
    </span>
  </Button>
}
