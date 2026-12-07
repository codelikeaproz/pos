import { useEffect, useLayoutEffect, useRef, useState, type KeyboardEvent, type RefObject } from 'react'
import { Alert } from '../../components/feedback/Alert'
import { LoadingState } from '../../components/feedback/LoadingState'
import { Pagination } from '../../components/ui/Pagination'
import { SearchField } from '../../components/ui/SearchField'
import { Table, type TableColumn } from '../../components/ui/Table'
import { StockQuantity } from '../../components/ui/StockQuantity'
import { formatPrice, quantityToHundredths } from '../../lib/posCalculations'
import { getUserFacingApiMessage } from '../../services/apiClient'
import { loadPosItems } from '../../services/posService'
import type { PosItem, PosItemList } from '../../types/pos'
import { blocksPosActivation } from './posKeyboard'
import { usePosRows } from './usePosRows'
import './pos-item-search.css'

type Props = {
  value: string
  search: string
  list: PosItemList
  loading: boolean
  error: string | null
  suspended: boolean
  inline?: boolean
  onChange: (value: string) => void
  onClear: () => void
  onPageChange: (page: number) => void
  onAdd: (item: PosItem) => boolean
  inputRef: RefObject<HTMLInputElement | null>
  refreshRef: RefObject<HTMLButtonElement | null>
  onCommand?: (value: string, signal: AbortSignal) => Promise<boolean>
}

export function PosItemSearch({ value, search, list, loading, error, suspended, inline = false, inputRef, refreshRef, onChange, onClear, onPageChange, onAdd, onCommand }: Props) {
  const rootRef = useRef<HTMLDivElement>(null)
  const latestOnAdd = useRef(onAdd)
  const pendingSearch = useRef<AbortController | null>(null)
  const [open, setOpen] = useState(false)
  const [checkingCode, setCheckingCode] = useState(false)
  const [notice, setNotice] = useState<string | null>(null)
  const [selected, setSelected] = useState<number>()
  const resultsReady = search === value.trim() && !loading
  const selectable = (item: PosItem) => (quantityToHundredths(item.available_quantity) ?? 0n) > 0n
  const rows = usePosRows(resultsReady && !checkingCode ? list.items.filter(selectable).map((item) => item.id) : [], selected, setSelected, () => {
    if (!suspended) inputRef.current?.focus({ preventScroll: true })
  })
  latestOnAdd.current = onAdd

  useEffect(() => {
    function onPointerDown(event: PointerEvent): void {
      if (!rootRef.current?.contains(event.target as Node)) setOpen(false)
    }
    document.addEventListener('pointerdown', onPointerDown)
    return () => document.removeEventListener('pointerdown', onPointerDown)
  }, [])

  useEffect(() => { if (suspended) setOpen(false) }, [suspended])
  useLayoutEffect(() => () => pendingSearch.current?.abort(), [value, suspended])

  function add(item: PosItem): void {
    if (!latestOnAdd.current(item)) return
    setNotice(null)
    inputRef.current?.focus({ preventScroll: true })
    setOpen(false)
  }

  async function addFromSearch(): Promise<void> {
    const code = value.trim()
    if (!code || pendingSearch.current || suspended) return
    const controller = new AbortController()
    pendingSearch.current = controller
    setCheckingCode(true)
    setNotice(null)
    try {
      if (onCommand && await onCommand(code, controller.signal)) return
      if (controller.signal.aborted) return
      const matches = await loadPosItems(code, 1, controller.signal)
      if (controller.signal.aborted) return
      const exact = matches.items.find((item) => item.item_code.toLocaleLowerCase() === code.toLocaleLowerCase())
      if (exact) add(exact)
      else if (matches.total === 1 && matches.items[0]) add(matches.items[0])
      else { setNotice('Refine the search to one Item or enter its exact Item Code.'); setOpen(true) }
    } catch (failure) {
      if (!controller.signal.aborted) { setNotice(getUserFacingApiMessage(failure)); setOpen(true) }
    } finally {
      pendingSearch.current = null
      setCheckingCode(false)
    }
  }

  function onSearchKeyDown(event: KeyboardEvent<HTMLDivElement>): void {
    if (event.nativeEvent.isComposing || suspended) return
    if (event.key === 'Escape' && open && !inline) { event.preventDefault(); event.stopPropagation(); setOpen(false); return }
    if (event.target !== inputRef.current) return
    if (event.key === 'Enter') {
      event.preventDefault()
      if (!blocksPosActivation(event.nativeEvent)) void addFromSearch()
    } else if (event.key === 'ArrowDown' && rows.active !== undefined) {
      event.preventDefault()
      rows.focusRow()
    } else if (event.key === 'ArrowUp' && refreshRef.current && !refreshRef.current.disabled) {
      event.preventDefault()
      refreshRef.current.focus()
    } else changeResultPage(event)
  }

  const columns: TableColumn<PosItem>[] = [
    { key: 'name', header: 'Name', render: (item) => item.name },
    { key: 'code', header: 'Item Code', render: (item) => item.item_code },
    { key: 'available', header: 'Available', render: (item) => <StockQuantity quantity={item.available_quantity} unit={item.unit} isLowStock={item.is_low_stock} /> },
    { key: 'price', header: 'Unit Price', align: 'right', render: (item) => formatPrice(item.price) },
  ]

  return <div ref={rootRef} className={`pos-item-search${inline ? ' pos-item-search--inline' : ''}`} onFocusCapture={() => { if (!suspended) setOpen(true) }} onBlurCapture={(event) => { if (event.target === inputRef.current) pendingSearch.current?.abort() }} onKeyDown={onSearchKeyDown}>
    <SearchField inputRef={inputRef} clearTabIndex={-1} value={value} onChange={(next) => { setNotice(null); onChange(next); setOpen(true) }} onClear={() => { setNotice(null); onClear(); setOpen(true); inputRef.current?.focus() }} placeholder="Search name/code or enter shortcut*quantity, then press Enter" label="Search available items" />
    {error ? <Alert tone="warning">{error}</Alert> : null}
    {(open || inline) ? <div ref={rows.rootRef} data-pos-scroll className="pos-item-search__results" role="region" aria-label="Available item results" tabIndex={-1}>
      {checkingCode || !resultsReady ? <LoadingState label="Searching items…" /> : <>
        <Table columns={columns} rows={list.items} rowKey={(item) => String(item.id)} rowClassName={(item) => !selectable(item) ? 'ui-table__row--danger' : item.is_low_stock ? 'ui-table__row--warning' : undefined} onRowClick={add} rowClickable={selectable} rowAriaLabel={(item) => `Add one ${item.unit} of ${item.name} to the order`} rowProps={(item) => selectable(item) ? rows.rowProps(item.id, () => add(item), changeResultPage) : { tabIndex: undefined }} emptyMessage="No sellable items found for this Station." />
        <Pagination currentPage={list.currentPage} lastPage={list.lastPage} label="Available Item" buttonTabIndex={-1} onPageChange={onPageChange} />
      </>}
      {notice ? <p className="pos-item-search__notice" role="status">{notice}</p> : null}
    </div> : null}
  </div>

  function changeResultPage(event: KeyboardEvent<HTMLElement>): void {
    if (event.key !== 'PageUp' && event.key !== 'PageDown') return
    event.preventDefault()
    const next = list.currentPage + (event.key === 'PageUp' ? -1 : 1)
    if (!event.repeat && next >= 1 && next <= list.lastPage) onPageChange(next)
  }
}
