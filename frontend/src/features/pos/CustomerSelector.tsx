import { useEffect, useRef, useState } from 'react'
import { Alert } from '../../components/feedback/Alert'
import { LoadingState } from '../../components/feedback/LoadingState'
import { Modal } from '../../components/feedback/Modal'
import { Button } from '../../components/ui/Button'
import { Pagination } from '../../components/ui/Pagination'
import { SearchField } from '../../components/ui/SearchField'
import { getUserFacingApiMessage } from '../../services/apiClient'
import { loadPosCustomers } from '../../services/customerService'
import type { PosCustomer, CustomerList } from '../../types/customer'
import { usePosRows } from './usePosRows'
import './customer-selector.css'

const EMPTY: CustomerList<PosCustomer> = { customers: [], currentPage: 1, lastPage: 1, total: 0 }

export function CustomerSelector({ open, selected, onClose, onSelect }: { open: boolean; selected: PosCustomer | null; onClose: () => void; onSelect: (customer: PosCustomer | null) => void }) {
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [list, setList] = useState(EMPTY)
  const [choice, setChoice] = useState<PosCustomer | null>(null)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const searchRef = useRef<HTMLInputElement>(null)
  const [active, setActive] = useState<number>()
  const rows = usePosRows(loading || searchInput.trim() !== search ? [] : list.customers.map((customer) => customer.id), active, setActive, () => searchRef.current?.focus({ preventScroll: true }))

  useEffect(() => { if (!open) return; const timer = window.setTimeout(() => { setPage(1); setSearch(searchInput.trim()) }, 350); return () => window.clearTimeout(timer) }, [open, searchInput])
  useEffect(() => {
    if (!open) return
    const controller = new AbortController()
    setLoading(true); setError(null)
    void loadPosCustomers(search, page, 15, controller.signal).then(setList).catch((failure) => { if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure)) }).finally(() => { if (!controller.signal.aborted) setLoading(false) })
    return () => controller.abort()
  }, [open, search, page])
  useEffect(() => { if (open) { setChoice(selected); setActive(selected?.id) } }, [open, selected])

  return <Modal open={open} title="Select Customer" onClose={onClose} initialFocusRef={searchRef} actions={<Button disabled={!choice} onClick={() => onSelect(choice)}>Select</Button>}>
    <div className="pos-customer-selector" onKeyDown={(event) => {
      if (event.target === searchRef.current && event.key === 'ArrowDown' && !event.nativeEvent.isComposing && rows.active !== undefined) {
        event.preventDefault()
        rows.focusRow()
      }
    }}>
      <SearchField inputRef={searchRef} value={searchInput} onChange={setSearchInput} onClear={() => setSearchInput('')} placeholder="Search employee number, name, or address..." label="Search Customers" />
      {error ? <Alert tone="error">{error}</Alert> : null}
      {loading || searchInput.trim() !== search ? <LoadingState label="Loading Customers…" /> : <div ref={rows.rootRef} data-pos-scroll tabIndex={-1} className="pos-customer-selector__results" role="group" aria-label="Customers">{list.customers.length > 0 ? <div className="pos-customer-selector__header" aria-hidden="true"><span></span><span>Customer</span><span>Credit</span></div> : null}{list.customers.map((customer) => {
        const checked = choice?.id === customer.id
        const toggle = () => setChoice(checked ? null : customer)
        return <label key={customer.id} className="pos-customer-selector__row"><input type="checkbox" checked={checked} onChange={toggle} {...rows.rowProps(customer.id, toggle)} /><span className="pos-customer-selector__identity"><strong>{customer.name}</strong></span><span className="pos-customer-selector__credit"><span><small>Available</small><strong>₱{Number(customer.availableCredit).toFixed(2)}</strong></span><span><small>Credit limit</small><strong>₱{Number(customer.creditLimit).toFixed(2)}</strong></span></span></label>
      })}{list.customers.length === 0 ? <p>No active Customers found.</p> : null}</div>}
      <Pagination currentPage={list.currentPage} lastPage={list.lastPage} label="Customer" onPageChange={setPage} />
    </div>
  </Modal>
}
