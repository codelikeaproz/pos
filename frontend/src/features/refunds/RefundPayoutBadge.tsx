import { Badge } from '../../components/ui/Badge'
import type { RefundRecord } from '../../types/refund'
import { payoutStatus } from './refundPresentation'

export function RefundPayoutBadge({ status }: { status: RefundRecord['payout']['status'] }) {
  const { label, tone } = payoutStatus[status]
  return <Badge tone={tone}>{label}</Badge>
}
