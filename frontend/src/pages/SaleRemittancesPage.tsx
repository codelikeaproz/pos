import { ListPeriodSummary } from '../components/ui/ListPeriodSummary'
import { DatePeriodFilter, useDatePeriod } from '../components/ui/DatePeriodFilter'
import { Link } from 'react-router-dom'
import { useCallback,useEffect,useMemo,useState } from 'react'
import { Alert } from '../components/feedback/Alert'
import { LoadingState } from '../components/feedback/LoadingState'
import { Modal } from '../components/feedback/Modal'
import { useToast } from '../components/feedback/Toast'
import { Button } from '../components/ui/Button'
import { Badge } from '../components/ui/Badge'
import { Pagination, type AdminPageSize } from '../components/ui/Pagination'
import { SearchField } from '../components/ui/SearchField'
import { StatusSortHeader, type StatusSort } from '../components/ui/StatusSortHeader'
import { Table,type TableColumn } from '../components/ui/Table'
import { formatManilaDateTime } from '../lib/dateTime'
import { formatPesoCents, formatPrice, moneyToCents } from '../lib/posCalculations'
import { getUserFacingApiMessage } from '../services/apiClient'
import { loadSaleRemittances,remitSales } from '../services/saleRemittanceService'
import type { SaleRemittanceList,SaleRemittanceRow } from '../types/saleRemittance'
import './sale-remittances-page.css'

const EMPTY:SaleRemittanceList={orders:[],currentPage:1,lastPage:1,total:0}
const money=new Intl.NumberFormat('en-PH',{style:'currency',currency:'PHP'})
const cents = (amount: string) => moneyToCents(amount) ?? 0n

const statusLabels: Record<SaleRemittanceRow['status'], string> = {
  remitted: 'Remitted',
  not_remitted: 'Not Remitted',
  payout_pending: 'Pending Refund',
  nothing_to_remit: 'Nothing to Remit'
}
export function SaleRemittancesPage(){
 const datePeriod = useDatePeriod('this_month')
 const { fromDate, toDate } = datePeriod
 const {showToast}=useToast(); const [list,setList]=useState(EMPTY); const [searchInput,setSearchInput]=useState(''); const [search,setSearch]=useState(''); const [statusSort,setStatusSort]=useState<StatusSort>(''); const [page,setPage]=useState(1); const [pageSize,setPageSize]=useState<AdminPageSize>(10); const [selected,setSelected]=useState<number[]>([]); const [loading,setLoading]=useState(true); const [submitting,setSubmitting]=useState(false); const [confirm,setConfirm]=useState(false); const [error,setError]=useState<string|null>(null)
 useEffect(()=>{const timer=window.setTimeout(()=>{setPage(1);setSearch(searchInput.trim())},350);return()=>window.clearTimeout(timer)},[searchInput])
 const refresh=useCallback(async(signal?:AbortSignal)=>{setLoading(true);setError(null);try{const result=await loadSaleRemittances(search,fromDate,toDate,statusSort,page,pageSize,signal);if(signal?.aborted)return;setList(result);setSelected(current=>current.filter(id=>result.orders.some(row=>row.id===id&&row.status==='not_remitted')))}catch(reason){if(!signal?.aborted)setError(getUserFacingApiMessage(reason))}finally{if(!signal?.aborted)setLoading(false)}},[search,fromDate,toDate,statusSort,page,pageSize])
 useEffect(()=>{const controller=new AbortController();void refresh(controller.signal);return()=>controller.abort()},[refresh])
 const eligible = list.orders.filter((row) => row.status === 'not_remitted')
 const allSelected = eligible.length > 0 && eligible.every((row) => selected.includes(row.id))
 const selectedOrders = useMemo(() => list.orders.filter((row) => selected.includes(row.id)), [list.orders, selected])
 const selectedTotals = useMemo(() => selectedOrders.reduce((totals, row) => ({
   afterVoids: totals.afterVoids + cents(row.originalEligibleCash),
   cashRefunds: totals.cashRefunds + cents(row.confirmedCashPayout),
   remittable: totals.remittable + cents(row.eligibleToRemit)
 }), { afterVoids: 0n, cashRefunds: 0n, remittable: 0n }), [selectedOrders])
 const total = selectedTotals.remittable
 const breakdown = <dl className="sale-remittance__totals">
   <div><dt>Cash Sales After Voids</dt><dd>{formatPesoCents(selectedTotals.afterVoids)}</dd></div>
   {selectedTotals.cashRefunds > 0n ? <div><dt>Less: Confirmed Cash Refunds</dt><dd>{formatPesoCents(selectedTotals.cashRefunds)}</dd></div> : null}
   <div><dt>Total Remittable Amount</dt><dd><strong>{formatPesoCents(total)}</strong></dd></div>
 </dl>
 function toggle(id:number,checked:boolean){setSelected(current=>checked?[...current,id]:current.filter(value=>value!==id))}
 async function submit(){setSubmitting(true);setError(null);try{const result=await remitSales(selected,(total / 100n).toString() + '.' + (total % 100n).toString().padStart(2, '0'));showToast(`${result.remittedCount} sale${result.remittedCount===1?'':'s'} remitted — ${money.format(Number(result.remitTotal))}`);setConfirm(false);setSelected([]);await refresh()}catch(reason){setError(getUserFacingApiMessage(reason));setConfirm(false);await refresh()}finally{setSubmitting(false)}}
 const columns: TableColumn<SaleRemittanceRow>[] = [
   { key: 'order', header: 'Order No.', render: (row) => row.orderNumber },
   { key: 'type', header: 'Type', render: (row) => row.transactionType === 'MISC' ? 'MISC' : 'Sale' },
   { key: 'date', header: 'Date', render: (row) => formatManilaDateTime(row.orderedAt) },
   { key: 'customer', header: 'Customer', render: (row) => row.customer?.name ?? 'Walk-in' },
   { key: 'mop', header: 'MOP', render: () => 'Cash' },
   { key: 'station', header: 'Station', render: (row) => row.station.name },
   { key: 'cashier', header: 'Cashier', render: (row) => row.cashier.name },
   { key: 'refund', header: 'Refund', align: 'right', render: (row) =>
     cents(row.confirmedCashPayout) > 0n
       ? <span className="sale-remittance__refund-amount">{formatPrice(row.confirmedCashPayout)}</span>
       : '—' },
   { key: 'total', header: 'Cash Amount', align: 'right', render: (row) =>
     formatPrice(row.status === 'payout_pending' ? row.heldCash : row.totalAmount) },
   { key: 'status', header: <StatusSortHeader value={statusSort} onChange={(value) => { setStatusSort(value); setPage(1); setSelected([]) }} />, render: (row) => {
     const badge = <Badge tone={row.status === 'remitted' ? 'success' : 'warning'}>{statusLabels[row.status].toUpperCase()}</Badge>
     return row.status === 'payout_pending'
       ? <Link className="sale-remittance__pending-link" to={'/or-transactions?search=' + encodeURIComponent(row.orderNumber)}
           title="Open transaction to review cash handover">{badge}</Link>
       : badge
   } },
   { key: 'dateRemitted', header: 'Date Remitted', render: (row) => row.remittedAt ? formatManilaDateTime(row.remittedAt) : '—' },
   { key: 'by', header: 'Remitted By', render: (row) => row.remittedBy?.name ?? '—' },
   { key: 'select', header: <input type="checkbox" checked={allSelected} disabled={eligible.length === 0}
       onChange={(event) => setSelected(event.target.checked ? eligible.map((row) => row.id) : [])}
       aria-label="Select all eligible Orders on this page" title="Select all eligible Orders on this page" />,
     render: (row) => row.status === 'not_remitted'
       ? <input type="checkbox" checked={selected.includes(row.id)} onChange={(event) => toggle(row.id, event.target.checked)}
           aria-label={`Select ${row.orderNumber}`} />
       : '—' }
 ]
 return <section className="page sale-remittance-page"><header className="page__header"><div><h1 className="page__title">Sale Remittance</h1><p className="page__description">Record completed Cash sales remitted by the cashier.</p></div></header><div className="sale-remittance__filters page-filter-bar"><SearchField value={searchInput} onChange={setSearchInput} onClear={()=>{setSearchInput('');setSearch('');setPage(1)}} placeholder="Search Order, Customer, Station, or Cashier..." label="Search Sale Remittance"/><DatePeriodFilter id="remit-period" value={datePeriod.value} onChange={(value) => { datePeriod.setValue(value); setPage(1); setSelected([]) }} /></div>{error?<Alert tone="error">{error}</Alert>:null}<ListPeriodSummary total={!loading && !error ? list.total : undefined} label="Cash sale" from={fromDate} to={toDate} matchingRange={list.matchingRange} />{loading?<LoadingState label="Loading Cash sales…"/>:<><Table columns={columns} rows={list.orders} rowKey={r=>String(r.id)} rowClassName={r=>r.status==='remitted'?'ui-table__row--success':undefined} emptyMessage="No Cash sales found."/><Pagination currentPage={list.currentPage} lastPage={list.lastPage} label="Cash sale" onPageChange={next=>{setPage(next);setSelected([])}} pageSize={pageSize} onPageSizeChange={value=>{setPageSize(value);setPage(1);setSelected([])}}/><p className="sale-remittance__selection-note">Select All applies only to eligible Orders on this page.</p><div className="sale-remittance__summary">{breakdown}<Button variant="danger" disabled={selected.length===0} onClick={()=>setConfirm(true)}>Remit</Button></div></>}
 <Modal open={confirm} title="Remit Sales" onClose={()=>!submitting&&setConfirm(false)} actions={<Button disabled={submitting} onClick={()=>void submit()}>{submitting?'Remitting…':'Confirm Remittance'}</Button>}><div className="modal-summary"><div className="modal-summary__grid"><div className="modal-summary__field"><span>Selected Orders</span><strong>{selectedOrders.length}</strong></div></div>{breakdown}<div className="sale-remittance-review__orders"><div className="sale-remittance-review__header"><span>Order Number</span><span>Total</span></div>{selectedOrders.map(order=><div key={order.id} className="sale-remittance-review__order"><strong>{order.orderNumber}</strong><strong>{formatPrice(order.eligibleToRemit)}</strong></div>)}</div></div></Modal></section>
}
