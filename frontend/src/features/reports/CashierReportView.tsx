import { useEffect, useState } from 'react'
import { Alert } from '../../components/feedback/Alert'
import { LoadingState } from '../../components/feedback/LoadingState'
import { Input } from '../../components/ui/Input'
import { Label } from '../../components/ui/Label'
import { Table, type TableColumn } from '../../components/ui/Table'
import { formatManilaDate } from '../../lib/dateTime'
import { formatPrice, formatQuantity } from '../../lib/posCalculations'
import { getUserFacingApiMessage } from '../../services/apiClient'
import { loadCashierReport, type CashierReportFilters } from '../../services/cashierReportService'
import type { CashierReportData, CashierReportItem, CashierReportPeriod } from '../../types/cashierReport'
import './cashier-report.css'

const EMPTY_FILTERS: CashierReportFilters = { period: 'today', from: '', to: '', stationId: '' }

const itemColumns: TableColumn<CashierReportItem>[] = [
  { key: 'code', header: 'Item Code', render: (row) => row.itemCode },
  { key: 'item', header: 'Item Name', render: (row) => row.itemName },
  { key: 'quantity', header: 'Qty with Unit', align: 'right', render: (row) => `${formatQuantity(row.quantity)} ${row.unit}` },
  { key: 'price', header: 'Price', align: 'right', render: (row) => formatPrice(row.unitPrice) },
  { key: 'amount', header: 'Amount', align: 'right', render: (row) => formatPrice(row.amount) },
]

export function CashierReportView({ fixedStationId }: { fixedStationId?: number }) {
  const [filters, setFilters] = useState<CashierReportFilters>(() => ({ ...EMPTY_FILTERS, stationId: fixedStationId ? String(fixedStationId) : '' }))
  const [data, setData] = useState<CashierReportData | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => { if (fixedStationId) setFilters((current) => ({ ...current, stationId: String(fixedStationId) })) }, [fixedStationId])
  useEffect(() => {
    if (filters.period === 'custom' && (!filters.from || !filters.to)) { setLoading(false); return }
    const controller = new AbortController(); setLoading(true); setError(null)
    void loadCashierReport(filters, controller.signal).then(setData).catch((failure) => { if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure)) }).finally(() => { if (!controller.signal.aborted) setLoading(false) })
    return () => controller.abort()
  }, [filters])

  const change = (next: Partial<CashierReportFilters>) => setFilters((current) => ({ ...current, ...next }))

  return <div className="cashier-report">
    <div className={`cashier-report__filters${fixedStationId ? ' cashier-report__filters--fixed-station' : ''}`}>
      <div><Label htmlFor="cashier-report-period">Period</Label><select id="cashier-report-period" className="ui-input" value={filters.period} onChange={(event) => change({ period: event.target.value as CashierReportPeriod })}><option value="today">Today</option><option value="yesterday">Yesterday</option><option value="this_week">This Week</option><option value="this_month">This Month</option><option value="custom">Custom Range</option></select></div>
      <div><Label htmlFor="cashier-report-from">From</Label><Input id="cashier-report-from" type="date" disabled={filters.period !== 'custom'} value={filters.period === 'custom' ? filters.from : data?.filters.from ?? ''} onChange={(event) => change({ from: event.target.value })} /></div>
      <div><Label htmlFor="cashier-report-to">To</Label><Input id="cashier-report-to" type="date" disabled={filters.period !== 'custom'} min={filters.from || undefined} value={filters.period === 'custom' ? filters.to : data?.filters.to ?? ''} onChange={(event) => change({ to: event.target.value })} /></div>
      {!fixedStationId ? <div><Label htmlFor="cashier-report-station" required>Station</Label><select id="cashier-report-station" className="ui-input" value={filters.stationId} onChange={(event) => change({ stationId: event.target.value })}><option value="">Select Station</option>{data?.stations.map((station) => <option key={station.id} value={station.id}>{station.name}</option>)}</select></div> : null}
    </div>
    {error ? <Alert tone="warning">{error}</Alert> : null}
    {loading ? <LoadingState label="Loading cashier report…" /> : !filters.stationId ? <p className="cashier-report__empty">Select a Station to view cashier activity.</p> : data ? <CashierTables data={data} /> : null}
  </div>
}

function CashierTables({ data }: { data: CashierReportData }) {
  if (data.cashiers.length === 0) return <p className="cashier-report__empty">No cashier activity found for this period.</p>

  return <article className="cashier-report__document">
    <header className="cashier-report__document-header">
      <p><span>Transaction Date Range</span><strong>{formatManilaDate(data.filters.from)} – {formatManilaDate(data.filters.to)}</strong></p>
      <h2>Central Mindanao University</h2>
    </header>
    {data.cashiers.map((report) => <section className="cashier-report__cashier" key={report.cashier.id}>
      <h3>{report.cashier.name}</h3>
      <Table columns={itemColumns} rows={report.items} rowKey={(row) => `${row.itemCode}-${row.itemName}-${row.unit}-${row.unitPrice}`} emptyMessage="No Product sales." />
      <div className="cashier-report__total"><strong>Total</strong><strong>{formatPrice(report.total)}</strong></div>
    </section>)}
  </article>
}
