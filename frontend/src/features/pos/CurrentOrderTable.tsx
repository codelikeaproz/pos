import { Button } from '../../components/ui/Button'
import { Table, type TableColumn } from '../../components/ui/Table'
import { AppIcons, iconSize, iconStroke } from '../../lib/uiIcons'
import { formatPesoCents, formatPrice, formatPosQuantity, lineSubtotalCents } from '../../lib/posCalculations'
import type { CartItem } from '../../types/pos'
import { usePosRows } from './usePosRows'

export function CurrentOrderTable({ items, selected, onSelect, onEdit, onRemove, onEmpty }: { items: CartItem[]; selected: number | undefined; onSelect: (itemId: number) => void; onEdit: (item: CartItem) => void; onRemove: (itemId: number) => void; onEmpty: () => void }) {
  const rows = usePosRows(items.map((item) => item.itemId), selected, onSelect, onEmpty)
  const columns: TableColumn<CartItem>[] = [
    { key: 'item', header: 'Item', render: (item) => <span className="pos-table-item-name" title={item.name}>{item.name}</span> },
    { key: 'code', header: 'Item Code', render: (item) => item.itemCode },
    { key: 'quantity', header: 'Qty', render: (item) => `${formatPosQuantity(item.quantity)} ${item.unit}` },
    { key: 'price', header: 'Price', align: 'right', render: (item) => formatPrice(item.unitPrice) },
    { key: 'subtotal', header: 'Subtotal', align: 'right', render: (item) => formatPesoCents(lineSubtotalCents(item.unitPrice, item.quantity)) },
    { key: 'actions', header: 'Actions', align: 'right', render: (item) => <div className="pos-cart-actions"><Button tabIndex={-1} className="table-icon-action" variant="outline" aria-label={`Edit quantity for ${item.name}`} title={`Edit quantity for ${item.name}`} onClick={() => onEdit(item)} icon={<AppIcons.edit size={iconSize} strokeWidth={iconStroke} />} /><Button data-pos-remove tabIndex={-1} className="table-icon-action" variant="danger" aria-label={`Remove ${item.name} from order`} title={`Remove ${item.name} from order`} onKeyDown={(event) => { if (event.key === 'ArrowLeft' && !event.nativeEvent.isComposing) { event.preventDefault(); rows.focusRow(item.itemId) } }} onClick={() => onRemove(item.itemId)} icon={<AppIcons.delete size={iconSize} strokeWidth={iconStroke} />} /></div> }
  ]

  return <div ref={rows.rootRef}><Table columns={columns} rows={items} rowKey={(item) => String(item.itemId)} rowProps={(item) => ({
    ...rows.rowProps(item.itemId, () => onEdit(item), (event) => {
      if (event.key === 'ArrowRight') {
        event.preventDefault()
        event.currentTarget.querySelector<HTMLButtonElement>('[data-pos-remove]')?.focus()
      }
    }),
    'aria-keyshortcuts': 'Enter ArrowRight',
    'aria-description': 'Enter edits quantity. Right Arrow focuses Remove.',
  })} emptyMessage="No items in the current order." /></div>
}
