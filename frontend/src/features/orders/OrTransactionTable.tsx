import { OrderStatusBadge } from './OrderStatusBadge'
import { Button } from '../../components/ui/Button'
import { CustomerSortHeader, type CustomerSort } from '../../components/ui/CustomerSortHeader'
import { Table, type TableColumn } from '../../components/ui/Table'
import { AppIcons, iconSize, iconStroke } from '../../lib/uiIcons'
import { formatManilaDateTime } from '../../lib/dateTime'
import { formatPrice } from '../../lib/posCalculations'
import type { OrderHistoryRow } from '../../types/order'

export function OrTransactionTable({ orders, emptyMessage, customerSort, onCustomerSort, onView, showType = true }: { orders: OrderHistoryRow[]; emptyMessage: string; customerSort: CustomerSort; onCustomerSort: (value: CustomerSort) => void; onView: (order: OrderHistoryRow) => void; showType?: boolean }) {
  const columns: TableColumn<OrderHistoryRow>[] = [
    { key: 'or-number', header: 'O.R Number', render: (order) => order.orNumber ?? '—' },
    { key: 'order-number', header: 'Order Number', render: (order) => order.orderNumber ?? '—' },
    { key: 'date', header: 'Date / Time', render: (order) => <time dateTime={order.orderedAt}>{formatManilaDateTime(order.orderedAt)}</time> },
    { key: 'customer', header: <CustomerSortHeader value={customerSort} onChange={onCustomerSort} />, render: (order) => order.customer?.name ?? 'Walk-in' },
    { key: 'station', header: 'Station', render: (order) => order.station.name },
    { key: 'cashier', header: 'Cashier', render: (order) => order.cashier.name },
    { key: 'status', header: 'Status', render: (order) => <OrderStatusBadge status={order.status} /> },
    { key: 'total', header: 'Amount', align: 'right', render: (order) => formatPrice(order.netAmount) },
    { key: 'actions', header: 'Action', align: 'center', render: (order) => <Button className="table-icon-action" variant="outline" aria-label="View transaction details" title="View transaction details" onClick={() => onView(order)} icon={<AppIcons.view size={iconSize} strokeWidth={iconStroke} />} /> }
  ]

  if (showType) columns.splice(1, 0, { key: 'type', header: 'Type', render: (order) => order.transactionType })

  return <Table columns={columns} rows={orders} rowKey={(order) => String(order.id)} emptyMessage={emptyMessage} />
}
