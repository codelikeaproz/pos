import { AppIcons } from '../../lib/uiIcons'

export type StatusSort = '' | 'asc' | 'desc'

export function StatusSortHeader({ value, onChange, ascendingLabel = 'Show Not Remitted first', descendingLabel = 'Show Remitted first' }: { value: StatusSort; onChange: (value: StatusSort) => void; ascendingLabel?: string; descendingLabel?: string }) {
  return <span className="ui-table-sort">
    <span>Status</span>
    <button type="button" className={value === 'asc' ? 'is-active' : ''} aria-label={ascendingLabel} title={ascendingLabel} aria-pressed={value === 'asc'} onClick={() => onChange(value === 'asc' ? '' : 'asc')}><AppIcons.sortAscending size={14} /></button>
    <button type="button" className={value === 'desc' ? 'is-active' : ''} aria-label={descendingLabel} title={descendingLabel} aria-pressed={value === 'desc'} onClick={() => onChange(value === 'desc' ? '' : 'desc')}><AppIcons.sortDescending size={14} /></button>
  </span>
}
