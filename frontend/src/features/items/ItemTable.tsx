import { Button } from '../../components/ui/Button'
import { StatusSortHeader, type StatusSort } from '../../components/ui/StatusSortHeader'
import { Badge } from '../../components/ui/Badge'
import { Table, type TableColumn } from '../../components/ui/Table'
import { AppIcons, iconSize, iconStroke } from '../../lib/icons'
import type { Item } from '../../types/item'

type Props = { items: Item[]; onEdit: (item: Item) => void; onDeactivate: (item: Item) => void; onActivate: (item: Item) => void; onApprove: (item: Item) => void; role: string; statusSort: StatusSort; onStatusSortChange: (value: StatusSort) => void }

export function ItemTable({ items, onEdit, onDeactivate, onActivate, onApprove, role, statusSort, onStatusSortChange }: Props) {
  const columns: TableColumn<Item>[] = [
    { key: 'itemCode', header: 'Item Code', render: (item) => item.item_code },
    { key: 'name', header: 'Item Name', render: (item) => item.name },
    { key: 'unit', header: 'Unit', render: (item) => item.units_backup },
    ...(role === 'production' ? [] : [{
      key: 'approval',
      header: 'Approval',
      render: (item: Item) => <Badge tone={item.approval_status === 'APPROVED' ? 'success' : 'warning'}>{item.approval_status === 'APPROVED' ? 'Approved' : 'Pending Approval'}</Badge>
    }]),
    { key: 'status', header: <StatusSortHeader value={statusSort} onChange={onStatusSortChange} ascendingLabel="Show Active first" descendingLabel="Show Inactive first" />, render: (item) => <Badge tone={item.is_active ? 'success' : 'error'}>{item.is_active ? 'Active' : 'Inactive'}</Badge> },
    { key: 'actions', header: 'Actions', align: 'right', render: (item) => <div className="item-table__actions">{role !== 'production' || item.approval_status === 'PENDING' ? <Button className="table-icon-action" variant="outline" aria-label={`Edit ${item.name}`} title={`Edit ${item.name}`} onClick={() => onEdit(item)} icon={<AppIcons.edit size={iconSize} strokeWidth={iconStroke} />} /> : null}{role !== 'production' && item.approval_status === 'PENDING' ? <Button className="table-icon-action" variant="outline" aria-label={`Approve ${item.name}`} title={`Approve ${item.name}`} onClick={() => onApprove(item)} icon={<AppIcons.success size={iconSize} strokeWidth={iconStroke} />} /> : null}{role === 'admin' ? item.is_active ? <Button className="table-icon-action" variant="outline" aria-label={`Deactivate ${item.name}`} title={`Deactivate ${item.name}`} onClick={() => onDeactivate(item)} icon={<AppIcons.deactivate size={iconSize} strokeWidth={iconStroke} />} /> : <Button className="table-icon-action" variant="outline" aria-label={`Activate ${item.name}`} title={`Activate ${item.name}`} onClick={() => onActivate(item)} icon={<AppIcons.activate size={iconSize} strokeWidth={iconStroke} />} /> : null}</div> }
  ]
  return <Table columns={columns} rows={items} rowKey={(item) => String(item.id)} emptyMessage="No items found." />
}
