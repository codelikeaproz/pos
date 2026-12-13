import { Link } from 'react-router-dom'
import { Alert } from '../../components/feedback/Alert'
import { formatPesoCents, formatPrice, moneyToCents } from '../../lib/posCalculations'
import type { HeldCashRefundSummary } from '../../services/dashboardService'

type Props = {
  summary: HeldCashRefundSummary
  stationId?: string
  totalPendingCash?: string
  historicalCount?: number
}

export function PendingCashRefundNotice({ summary, stationId, totalPendingCash, historicalCount = 0 }: Props) {
  const { heldCashOrderCount, pendingHeldCashPayout, cashHeldForPayout } = summary
  const heldPayout = moneyToCents(pendingHeldCashPayout) ?? 0n
  const separateCash = (totalPendingCash ? moneyToCents(totalPendingCash) ?? 0n : heldPayout) - heldPayout

  if (!heldCashOrderCount && separateCash <= 0n && historicalCount <= 0) return null

  const params = new URLSearchParams({ pending_refunds: '1' })
  if (stationId) params.set('station_id', stationId)

  return <Alert tone="warning" title={heldCashOrderCount || separateCash > 0n ? 'Pending Cash Refund' : 'Pending Historical Refund'}>
    <div className="dashboard-page__refund-notice">
      {heldCashOrderCount > 0 && <>
        <p>{heldCashOrderCount} {heldCashOrderCount === 1 ? 'transaction is' : 'transactions are'} awaiting cash handover confirmation.</p>
        <dl>
          <div><dt>Amount to return to customer</dt><dd>{formatPrice(pendingHeldCashPayout)}</dd></div>
          <div><dt>Cash temporarily unavailable for remittance</dt><dd>{formatPrice(cashHeldForPayout)}</dd></div>
        </dl>
      </>}
      {separateCash > 0n && <dl>
        <div><dt>Cash payouts outside current remittance</dt><dd>{formatPesoCents(separateCash)}</dd></div>
      </dl>}
      {historicalCount > 0 && <p>{historicalCount} historical {historicalCount === 1 ? 'payout remains' : 'payouts remain'} open.</p>}
      <Link to={`/or-transactions?${params}`}>View Pending Refunds</Link>
    </div>
  </Alert>
}
