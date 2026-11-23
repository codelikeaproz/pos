import { useEffect, useRef, useState } from 'react'
import { Alert } from '../../components/feedback/Alert'
import { LoadingState } from '../../components/feedback/LoadingState'
import { Modal } from '../../components/feedback/Modal'
import { SearchField } from '../../components/ui/SearchField'
import { StockQuantity } from '../../components/ui/StockQuantity'
import { formatPrice } from '../../lib/posCalculations'
import { getUserFacingApiMessage } from '../../services/apiClient'
import { loadPosShortcuts } from '../../services/posService'
import type { PosItem } from '../../types/pos'

export function PosShortcutDirectory({ open, onClose, onAdd }: { open: boolean; onClose: () => void; onAdd: (item: PosItem) => boolean }) {
  const [search, setSearch] = useState('')
  const [items, setItems] = useState<PosItem[]>([])
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const inputRef = useRef<HTMLInputElement>(null)

  useEffect(() => {
    if (!open) return
    const controller = new AbortController(); setLoading(true); setError(null)
    const timer = window.setTimeout(() => void loadPosShortcuts(search.trim(), controller.signal).then(setItems).catch((failure) => { if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure)) }).finally(() => { if (!controller.signal.aborted) setLoading(false) }), 200)
    return () => { window.clearTimeout(timer); controller.abort() }
  }, [open, search])

  return <Modal open={open} title="Product Shortcut Directory" size="large" onClose={onClose} initialFocusRef={inputRef}>
    <div className="pos-shortcut-directory">
      <SearchField inputRef={inputRef} value={search} onChange={setSearch} onClear={() => setSearch('')} placeholder="Search shortcut, item name, or item code…" label="Search product shortcuts" />
      {error ? <Alert tone="warning">{error}</Alert> : null}
      {loading ? <LoadingState label="Loading product shortcuts…" /> : <div className="pos-shortcut-directory__table">
        <div className="pos-shortcut-directory__row pos-shortcut-directory__header"><span>Shortcut</span><span>Item Name</span><span>Item Code</span><span>Unit</span><span>Price</span><span>Available</span></div>
        {items.map((item) => <button key={item.id} type="button" className="pos-shortcut-directory__row" disabled={Number(item.available_quantity) <= 0} onClick={() => { if (onAdd(item)) onClose() }}><span>{item.pos_shortcut}</span><span>{item.name}</span><span>{item.item_code}</span><span>{item.unit}</span><span>{formatPrice(item.price)}</span><StockQuantity quantity={item.available_quantity} unit={item.unit} isLowStock={item.is_low_stock} /></button>)}
        {items.length === 0 ? <p>No assigned product shortcuts found.</p> : null}
      </div>}
    </div>
  </Modal>
}
