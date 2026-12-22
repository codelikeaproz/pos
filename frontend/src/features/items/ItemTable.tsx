import { Button } from '../../components/ui/Button'
import { StatusSortHeader, type StatusSort } from '../../components/ui/StatusSortHeader'
import { Badge } from '../../components/ui/Badge'
import { Table, type TableColumn } from '../../components/ui/Table'
import { AppIcons, iconSize, iconStroke } from '../../lib/uiIcons'
import type { Item } from '../../types/item'

type Props = { items: Item[]; onEdit: (item: Item) => void; onDeactivate: (item: Item) => void; onActivate: (item: Item) => void; onApprove: (item: Item) => void; role: string; statusSort: StatusSort; onStatusSortChange: (value: StatusSort) => void }

export function ItemTable({ items, onEdit, onDeactivate, onActivate, onApprove, role, statusSort, onStatusSortChange }: Props) {
  const columns: TableColumn<Item>[] = [
    ...(role === 'costing' ? [{ key: 'shortcut', header: 'Shortcut Code', render: (item: Item) => item.pos_shortcut ?? '—' }] : []),
    { key: 'itemCode', header: 'Item Code', render: (item) => item.item_code },
    { key: 'name', header: 'Item Name', render: (item) => item.name },
    { key: 'unit', header: 'Unit', render: (item) => item.units_backup.toUpperCase() },
    ...(role === 'manager' ? [{ key: 'approval', header: 'Approval', render: (item: Item) => <Badge tone={item.approval_status === 'PENDING' ? 'warning' : 'success'}>{item.approval_status === 'PENDING' ? 'Pending Approval' : 'Approved'}</Badge> }] : []),
    { key: 'status', header: <StatusSortHeader value={statusSort} onChange={onStatusSortChange} ascendingLabel="Show Active first" descendingLabel="Show Inactive first" />, render: (item) => <Badge tone={item.is_active ? 'success' : 'error'}>{item.is_active ? 'Active' : 'Inactive'}</Badge> },
    {
      key: 'actions',
      header: 'Actions',
      align: 'right',
      render: (item) => {
        const statusLabel = `${item.is_active ? 'Deactivate' : 'Activate'} ${item.name}`
        const StatusIcon = item.is_active ? AppIcons.deactivate : AppIcons.activate
        return (
          <div className="item-table__actions">
            {item.can_edit && (
              <Button
                className="table-icon-action" variant="outline"
                aria-label={`Edit ${item.name}`} title={`Edit ${item.name}`}
                onClick={() => onEdit(item)}
                icon={<AppIcons.edit size={iconSize} strokeWidth={iconStroke} />}
              />
            )}
            {role !== 'production' && item.approval_status === 'PENDING' && (
              <Button
                className="table-icon-action" variant="outline"
                aria-label={`Approve ${item.name}`} title={`Approve ${item.name}`}
                onClick={() => onApprove(item)}
                icon={<AppIcons.success size={iconSize} strokeWidth={iconStroke} />}
              />
            )}
            {(role === 'admin' || role === 'manager') && (
              <Button
                className="table-icon-action" variant="outline"
                aria-label={statusLabel} title={statusLabel}
                onClick={() => (item.is_active ? onDeactivate(item) : onActivate(item))}
                icon={<StatusIcon size={iconSize} strokeWidth={iconStroke} />}
              />
            )}
          </div>
        )
      }
    }
  ]
  return <Table columns={columns} rows={items} rowKey={(item) => String(item.id)} emptyMessage="No items found." />
}
