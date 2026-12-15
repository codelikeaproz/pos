import { Badge } from '../../components/ui/Badge'
import type { OrderStatus } from '../../types/order'

export function OrderStatusBadge({ status }: { status: OrderStatus }) {
  const tone = status === 'VOIDED' ? 'error' : status === 'PARTIALLY_VOIDED' ? 'warning' : 'success'
  return <Badge tone={tone}>{status.replaceAll('_', ' ')}</Badge>
}
