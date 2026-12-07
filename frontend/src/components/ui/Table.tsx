import { ReactNode, type HTMLAttributes } from 'react'
import './table.css'

export type TableColumn<T> = {
  key: string
  header: ReactNode
  render: (row: T) => ReactNode
  align?: 'left' | 'right' | 'center'
}

export type TableProps<T> = {
  columns: TableColumn<T>[]
  rows: T[]
  rowKey: (row: T) => string
  rowClassName?: (row: T) => string | undefined
  onRowClick?: (row: T) => void
  rowClickable?: (row: T) => boolean
  rowAriaLabel?: (row: T) => string
  rowProps?: (row: T) => HTMLAttributes<HTMLTableRowElement>
  emptyMessage?: string
}

export function Table<T>({
  columns,
  rows,
  rowKey,
  rowClassName,
  onRowClick,
  rowClickable,
  rowAriaLabel,
  rowProps,
  emptyMessage = 'No records'
}: TableProps<T>) {
  return (
    <div className="ui-table-wrap">
      <table className="ui-table">
        <thead>
          <tr>
            {columns.map((column) => (
              <th
                key={column.key}
                className={column.align ? `ui-table__cell--${column.align}` : undefined}
              >
                {column.header}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.length === 0 ? (
            <tr>
              <td colSpan={columns.length} className="ui-table__empty">
                {emptyMessage}
              </td>
            </tr>
          ) : (
            rows.map((row) => {
              const clickable = Boolean(onRowClick && (rowClickable?.(row) ?? true))
              const classes = [rowClassName?.(row), clickable ? 'ui-table__row--clickable' : ''].filter(Boolean).join(' ')
              return <tr key={rowKey(row)} className={classes || undefined} tabIndex={clickable ? 0 : undefined} role={clickable ? 'button' : undefined} aria-label={clickable ? rowAriaLabel?.(row) : undefined} onClick={clickable ? () => onRowClick?.(row) : undefined} onKeyDown={clickable ? (event) => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); onRowClick?.(row) } } : undefined} {...rowProps?.(row)}>
                {columns.map((column) => (
                  <td
                    key={column.key}
                    className={
                      column.align ? `ui-table__cell--${column.align}` : undefined
                    }
                  >
                    {column.render(row)}
                  </td>
                ))}
              </tr>
            })
          )}
        </tbody>
      </table>
    </div>
  )
}
