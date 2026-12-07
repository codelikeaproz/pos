import { useLayoutEffect, useRef, type FocusEvent, type KeyboardEvent } from 'react'
import { blocksPosActivation, movePosSelection } from './posKeyboard'

export function usePosRows(ids: readonly number[], selected: number | undefined, onSelect: (id: number) => void, fallback?: () => void) {
  const rootRef = useRef<HTMLDivElement>(null)
  const focusedRow = useRef<HTMLElement>(null)
  const active = selected !== undefined && ids.includes(selected) ? selected : ids[0]

  function focusRow(id = active): void {
    if (id === undefined) return
    rootRef.current?.querySelector<HTMLElement>(`[data-pos-row="${id}"]`)?.focus({ preventScroll: true })
  }

  useLayoutEffect(() => {
    if (focusedRow.current && !focusedRow.current.isConnected) {
      focusedRow.current = null
      if (document.activeElement === document.body && !rootRef.current?.closest('[inert]')) {
        if (active === undefined) fallback?.()
        else focusRow()
      }
    }
  })

  function rowProps(id: number, activate: () => void, onKey?: (event: KeyboardEvent<HTMLElement>) => void) {
    return {
      'data-pos-row': id,
      tabIndex: id === active ? 0 : -1,
      onFocus: (event: FocusEvent<HTMLElement>) => {
        focusedRow.current = event.target
        onSelect(id)
        const row = event.currentTarget
        const list = row.closest<HTMLElement>('[data-pos-scroll]')
        if (!list) return
        const bounds = row.getBoundingClientRect()
        const viewport = list.getBoundingClientRect()
        const visibleTop = viewport.top + list.clientTop
        const visibleBottom = visibleTop + list.clientHeight
        if (bounds.top < visibleTop) list.scrollTop += bounds.top - visibleTop
        else if (bounds.bottom > visibleBottom) list.scrollTop += bounds.bottom - visibleBottom
      },
      onKeyDown: (event: KeyboardEvent<HTMLElement>) => {
        if (event.target !== event.currentTarget || event.nativeEvent.isComposing) return
        if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
          event.preventDefault()
          focusRow(movePosSelection(ids, id, event.key === 'ArrowDown' ? 1 : -1))
        } else if (event.key === 'Enter' || event.key === ' ') {
          event.preventDefault()
          if (!blocksPosActivation(event.nativeEvent)) activate()
        } else onKey?.(event)
      },
    }
  }

  return { rootRef, active, focusRow, rowProps }
}
