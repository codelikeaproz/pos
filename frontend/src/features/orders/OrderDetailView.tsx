import { TransactionMetadata } from '../../components/ui/TransactionMetadata'
import { OrderStatusBadge } from './OrderStatusBadge'
import { Table, type TableColumn } from '../../components/ui/Table'
import { formatManilaLongDateTime } from '../../lib/dateTime'
import { formatPrice, formatQuantity } from '../../lib/posCalculations'
import type { OrderDetail } from '../../types/order'
import { RefundWorkspace } from '../refunds/RefundWorkspace'
import { OrderVoidActions } from './OrderVoidActions'

export function OrderDetailView({ order, showOrNumber = false, refunds = false, onOrderUpdated, onRefundPosted, onRefundActivity }: { order: OrderDetail; showOrNumber?: boolean; refunds?: boolean; onOrderUpdated?: (order: OrderDetail) => void; onRefundPosted?: () => void; onRefundActivity?: () => void }) {
  const columns: TableColumn<OrderDetail['items'][number]>[] = [
    { key: 'item', header: 'Item', render: (item) => item.itemName },
    { key: 'code', header: 'Item Code', render: (item) => item.itemCode },
    { key: 'price', header: 'Unit Price', align: 'right', render: (item) => formatPrice(item.unitPrice) },
    { key: 'quantity', header: 'Original Qty', align: 'right', render: (item) => formatQuantity(item.quantity) },
    { key: 'voided', header: 'Voided', align: 'right', render: (item) => formatQuantity(item.voidedQuantity) },
    { key: 'remaining', header: 'Remaining', align: 'right', render: (item) => formatQuantity(item.remainingQuantity) },
    { key: 'subtotal', header: 'Subtotal', align: 'right', render: (item) => formatPrice(item.subtotal) }
  ]
  return <div className="transaction-detail">
    <TransactionMetadata>{showOrNumber ? <div><dt>O.R Number</dt><dd>{order.orNumber ?? '—'}</dd></div> : null}<div><dt>Type</dt><dd>{order.transactionType === 'MISC' ? 'MISC' : 'Sale'}</dd></div><div><dt>Order Number</dt><dd>{order.orderNumber}</dd></div><div><dt>Status</dt><dd><OrderStatusBadge status={order.status} /></dd></div><div><dt>Date / Time</dt><dd>{formatManilaLongDateTime(order.orderedAt)}</dd></div><div><dt>Customer</dt><dd>{order.customer?.name ?? 'Walk-in'}</dd></div><div><dt>Station</dt><dd>{order.station.name}</dd></div><div><dt>Cashier</dt><dd>{order.cashier.name}</dd></div><div><dt>Mode of Payment</dt><dd>{order.paymentMethod === 'credit' ? 'Credit / Utang' : 'Cash'}</dd></div>{order.transactionType === 'MISC' ? <><div><dt>Reference Number</dt><dd>{order.miscReferenceNumber}</dd></div><div><dt>Organization / Payer</dt><dd>{order.miscPayerName}</dd></div><div><dt>Description</dt><dd>{order.miscDescription}</dd></div></> : null}<div><dt>Tax Status</dt><dd>NON-VAT</dd></div>{order.voidedAt ? <><div><dt>Voided By</dt><dd>{order.voidedBy?.name ?? '—'}</dd></div><div><dt>Void Reason</dt><dd>{order.voidReason ?? '—'}</dd></div></> : null}</TransactionMetadata>
    <h3>Items</h3><Table columns={columns} rows={order.items} rowKey={(item) => `${item.itemId}-${item.itemCode}`} />
    <dl className="transaction-detail__totals"><div><dt>Subtotal</dt><dd>{formatPrice(order.subtotalAmount)}</dd></div>{Number(order.discountAmount) > 0 ? <><div><dt>Senior</dt><dd>{order.seniorName}</dd></div><div><dt>Senior ID</dt><dd>{order.seniorIdNumber}</dd></div><div><dt>Senior Discount</dt><dd>-{formatPrice(order.discountAmount)}</dd></div><div><dt>Customers</dt><dd>{order.customerCount}</dd></div></> : null}{Number(order.voidAmount) > 0 ? <><div><dt>Original Total</dt><dd>{formatPrice(order.totalAmount)}</dd></div><div><dt>Voided</dt><dd>-{formatPrice(order.voidAmount)}</dd></div><div><dt>Final Total</dt><dd>{formatPrice(order.netAmount)}</dd></div></> : <div><dt>{order.transactionType === 'MISC' ? 'Miscellaneous' : 'Total'}</dt><dd>{formatPrice(order.netAmount)}</dd></div>}{order.hasRefunds ? <><div><dt>Refunds</dt><dd>{formatPrice('-' + order.refundAmount)}</dd></div><div><dt>Remaining Economic Value</dt><dd>{formatPrice(order.remainingEconomicAmount)}</dd></div></> : null}<div><dt>NON-VAT Sales</dt><dd>{formatPrice(order.vatExemptSales ?? order.netAmount)}</dd></div>{order.paymentMethod === 'cash' ? <><div><dt>Cash</dt><dd>{order.cashReceived ? formatPrice(order.cashReceived) : '—'}</dd></div><div><dt>Change</dt><dd>{order.changeAmount ? formatPrice(order.changeAmount) : '—'}</dd></div></> : null}</dl>
    {refunds ? <RefundWorkspace key={order.id} order={order} onPosted={onRefundPosted} onActivity={onRefundActivity} /> : null}
    {onOrderUpdated && order.transactionType === 'SALE' ? (order.hasRefunds
      ? <p className="page__field-help">This Order has a recorded Refund and cannot be voided.</p>
      : <OrderVoidActions order={order} onUpdated={onOrderUpdated} />) : null}
  </div>
}
