import { RefundRestockHistory } from './RefundRestockHistory'
import { Table, type TableColumn } from '../../components/ui/Table'
import { StockQuantity } from '../../components/ui/StockQuantity'
import { formatQuantity, quantityToHundredths } from '../../lib/posCalculations'
import type { StationItem } from '../../types/stationItem'

export function StationInventoryTable({ rows, emptyMessage }: { rows: StationItem[]; emptyMessage: string }) {
  const columns: TableColumn<StationItem>[] = [
    { key: 'item', header: 'Description', render: (row) => row.item.name },
    { key: 'code', header: 'Item Code', render: (row) => row.item.item_code },
    { key: 'quantity', header: 'Qty', align: 'right', render: (row) => formatQuantity(row.reconciled_quantity) },
    { key: 'sold', header: 'Sold', align: 'right', render: (row) => formatQuantity(row.recorded_sold_quantity) },
    { key: 'spoilage', header: 'Spoilage', align: 'right', render: (row) => formatQuantity(row.recorded_spoilage_quantity) },
    { key: 'restock', header: 'Refund Restock', align: 'right', render: (row) => Number(row.recorded_refund_restock_quantity) > 0 ? <RefundRestockHistory item={row} /> : '—' },
    { key: 'remaining', header: 'Remaining Qty', align: 'right', render: (row) => <StockQuantity quantity={row.current_quantity} isLowStock={row.is_low_stock} /> }
  ]
  return <Table columns={columns} rows={rows} rowKey={(row) => String(row.id)} rowClassName={(row) => (quantityToHundredths(row.current_quantity) ?? 0n) <= 0n ? 'ui-table__row--danger' : row.is_low_stock ? 'ui-table__row--warning' : undefined} emptyMessage={emptyMessage} />
}
