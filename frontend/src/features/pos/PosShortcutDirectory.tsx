import { useEffect, useRef, useState } from 'react'
import { Alert } from '../../components/feedback/Alert'
import { LoadingState } from '../../components/feedback/LoadingState'
import { Modal } from '../../components/feedback/Modal'
import { SearchField } from '../../components/ui/SearchField'
import { StockQuantity } from '../../components/ui/StockQuantity'
import { formatPrice, quantityToHundredths } from '../../lib/posCalculations'
import { getUserFacingApiMessage } from '../../services/apiClient'
import { loadPosShortcuts } from '../../services/posService'
import type { PosItem } from '../../types/pos'
import { blocksPosActivation } from './posKeyboard'
import { usePosRows } from './usePosRows'

export function PosShortcutDirectory({ open, onClose, onAdd }: { open: boolean; onClose: () => void; onAdd: (item: PosItem) => boolean }) {
  const [search, setSearch] = useState('')
  const [items, setItems] = useState<PosItem[]>([])
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [loadedSearch, setLoadedSearch] = useState<string | null>(null)
  const [selected, setSelected] = useState<number>()
  const inputRef = useRef<HTMLInputElement>(null)
  const results = !loading && !error && loadedSearch === search.trim() ? items : []
  const selectable = (item: PosItem) => (quantityToHundredths(item.available_quantity) ?? 0n) > 0n
  const rows = usePosRows(results.filter(selectable).map((item) => item.id), selected, setSelected, () => inputRef.current?.focus({ preventScroll: true }))

  useEffect(() => {
    if (!open) { setLoadedSearch(null); setSelected(undefined); return }
    const controller = new AbortController(); setLoading(true); setError(null)
    const timer = window.setTimeout(() => void loadPosShortcuts(search.trim(), controller.signal).then((matches) => {
      if (!controller.signal.aborted) { setItems(matches); setLoadedSearch(search.trim()) }
    }).catch((failure) => { if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure)) }).finally(() => { if (!controller.signal.aborted) setLoading(false) }), 200)
    return () => { window.clearTimeout(timer); controller.abort() }
  }, [open, search])

  function add(item: PosItem): void {
    if (onAdd(item)) onClose()
  }

  return <Modal open={open} title="Product Shortcut Directory" size="large" onClose={onClose} initialFocusRef={inputRef}>
    <div className="pos-shortcut-directory" onKeyDown={(event) => {
      if (event.target !== inputRef.current || event.nativeEvent.isComposing) return
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault()
        const last = results.filter(selectable).at(-1)
        rows.focusRow(event.key === 'ArrowUp' && selected === undefined ? last?.id : rows.active)
      } else if (event.key === 'Enter') {
        event.preventDefault()
        const item = results.find((candidate) => candidate.id === rows.active)
        if (item && !blocksPosActivation(event.nativeEvent)) add(item)
      }
    }}>
      <SearchField inputRef={inputRef} value={search} onChange={setSearch} onClear={() => setSearch('')} placeholder="Search shortcut, item name, or item code…" label="Search product shortcuts" />
      {error ? <Alert tone="warning">{error}</Alert> : null}
      {loading ? <LoadingState label="Loading product shortcuts…" /> : <div ref={rows.rootRef} data-pos-scroll className="pos-shortcut-directory__table" tabIndex={-1}>
        <div className="pos-shortcut-directory__row pos-shortcut-directory__header"><span>Shortcut</span><span>Item Name</span><span>Item Code</span><span>Unit</span><span>Price</span><span>Available</span></div>
        {results.map((item) => <button key={item.id} type="button" className="pos-shortcut-directory__row" disabled={!selectable(item)} {...(selectable(item) ? rows.rowProps(item.id, () => add(item)) : {})} onClick={() => add(item)}><span>{item.pos_shortcut}</span><span>{item.name}</span><span>{item.item_code}</span><span>{item.unit}</span><span>{formatPrice(item.price)}</span><StockQuantity quantity={item.available_quantity} unit={item.unit} isLowStock={item.is_low_stock} /></button>)}
        {results.length === 0 ? <p>No assigned product shortcuts found.</p> : null}
      </div>}
    </div>
  </Modal>
}
