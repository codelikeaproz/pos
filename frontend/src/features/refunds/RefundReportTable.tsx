import { formatManilaDateTime } from '../../lib/dateTime'
import { formatPrice } from '../../lib/posCalculations'
import { Badge } from '../../components/ui/Badge'
import type { TableColumn } from '../../components/ui/Table'
import type { RefundRecord } from '../../types/refund'
import { fundingLabel, payoutLabel } from './refundPresentation'

const salesStatus = {
  PAID_OUT: { label: 'Completed', tone: 'success' },
  PENDING_PAYOUT: { label: 'Pending', tone: 'warning' },
  NOT_REQUIRED: { label: 'No Cash Payout', tone: 'neutral' },
  UNRECORDED: { label: 'Needs Review', tone: 'warning' }
} as const

export const salesRefundColumns: TableColumn<RefundRecord>[] = [
  { key: 'refund', header: 'Refund No.', render: (row) => row.refund_number },
  { key: 'original', header: 'Original O.R.', render: (row) => row.or_number ?? '—' },
  { key: 'date', header: 'Date', render: (row) => formatManilaDateTime(row.refunded_at) },
  { key: 'station', header: 'Station', render: (row) => row.station_name },
  { key: 'cashier', header: 'Cashier', render: (row) => row.cashier_name ?? '—' },
  { key: 'processor', header: 'Processed By', render: (row) => row.processor_name },
  { key: 'refundAmount', header: 'Refund Amount', align: 'right', render: (row) => formatPrice(row.refund_amount) },
  { key: 'payout', header: 'Status', render: (row) => {
    const { label, tone } = salesStatus[row.payout.status]
    return <Badge tone={tone}>{label}</Badge>
  } }
]

export const refundColumns: TableColumn<RefundRecord>[] = [
  { key: 'refund', header: 'Refund', render: (row) => <strong>{row.refund_number}</strong> },
  { key: 'original', header: 'Original Transaction', render: (row) => <>{row.or_number ?? row.misc_reference_number ?? row.order_number}<br /><small>{row.transaction_type === 'MISC' ? 'MISC' : 'Product Sale'} · {row.payment_method === 'cash' ? 'Cash' : 'Credit'}</small></> },
  { key: 'date', header: 'Posted (Manila)', render: (row) => formatManilaDateTime(row.refunded_at) },
  { key: 'station', header: 'Station', render: (row) => row.station_name },
  { key: 'cashier', header: 'Original Cashier', render: (row) => row.cashier_name ?? '—' },
  { key: 'processor', header: 'Processed By', render: (row) => row.processor_name },
  { key: 'refundAmount', header: 'Refund', align: 'right', render: (row) => <>
    {formatPrice(row.refund_amount)}
    {row.payment_method === 'credit' && Number(row.receivable_adjustment_amount) > 0 ? <><br /><small>Historical debt reduction {formatPrice(row.receivable_adjustment_amount)}</small></> : null}
    {row.payment_method === 'credit' && Number(row.cash_refund_amount) > 0 ? <><br /><small>Historical cash payout {formatPrice(row.cash_refund_amount)}</small></> : null}
  </> },
  { key: 'payout', header: 'Payout Status', render: (row) => <>{payoutLabel[row.payout.status]}{row.payout.funding_source ? <><br /><small>{fundingLabel(row.payout.funding_source)}</small></> : null}{row.payout.paid_at ? <><br /><small>{row.payout.paid_by_name} · {formatManilaDateTime(row.payout.paid_at)}</small></> : null}</> }
]
