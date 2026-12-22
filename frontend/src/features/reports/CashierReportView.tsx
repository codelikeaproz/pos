import { useEffect, useRef, useState } from 'react'
import { Alert } from '../../components/feedback/Alert'
import { LoadingState } from '../../components/feedback/LoadingState'
import { Button } from '../../components/ui/Button'
import { resolveDatePeriod } from '../../components/ui/DatePeriodFilter'
import { ListPeriodSummary } from '../../components/ui/ListPeriodSummary'
import { Input } from '../../components/ui/Input'
import { Label } from '../../components/ui/Label'
import { Table, type TableColumn } from '../../components/ui/Table'
import { formatManilaDateRange } from '../../lib/dateTime'
import { AppIcons, iconSize } from '../../lib/uiIcons'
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

export function CashierReportView({ fixedStationId, stationScoped = Boolean(fixedStationId), cashierSelection = false, pageDescription, showPrintAction = true }: { fixedStationId?: number; stationScoped?: boolean; cashierSelection?: boolean; pageDescription?: string; showPrintAction?: boolean }) {
  const [filters, setFilters] = useState<CashierReportFilters>(() => ({ ...EMPTY_FILTERS, stationId: fixedStationId ? String(fixedStationId) : '' }))
  const [data, setData] = useState<CashierReportData | null>(null)
  const [loadedFilters, setLoadedFilters] = useState<CashierReportFilters | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const printInFlight = useRef(false)
  const [printing, setPrinting] = useState(false)
  const [printFeedback, setPrintFeedback] = useState<{ filters: CashierReportFilters; tone: 'success' | 'error' | 'info'; message: string } | null>(null)

  useEffect(() => { if (fixedStationId) setFilters((current) => ({ ...current, stationId: String(fixedStationId) })) }, [fixedStationId])
  useEffect(() => {
    if (filters.period === 'custom' && (!filters.from || !filters.to)) { setLoading(false); return }
    const controller = new AbortController(); setLoading(true); setError(null)
    void loadCashierReport(filters, controller.signal).then((result) => {
      if (controller.signal.aborted) return
      setData(result)
      setLoadedFilters(filters)
    }).catch((failure) => { if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure)) }).finally(() => { if (!controller.signal.aborted) setLoading(false) })
    return () => controller.abort()
  }, [filters])

  const change = (next: Partial<CashierReportFilters>) => setFilters((current) => ({ ...current, cashierId: '', ...next }))
  const printable = showPrintAction && !loading && !error && loadedFilters === filters && data?.filters.stationId != null
    && (fixedStationId == null || data.filters.stationId === fixedStationId)
  const selectedRange = resolveDatePeriod(filters)
  const reportData = !loading && (stationScoped || filters.stationId) && loadedFilters === filters ? data : null
  const showReportDate = Boolean(reportData?.cashiers.length)

  async function printReport() {
    if (!printable || !data || printInFlight.current) return
    printInFlight.current = true
    setPrinting(true)
    setPrintFeedback(null)
    try {
      if (!window.electronAPI?.printCashierReport) {
        setPrintFeedback({ filters, tone: 'error', message: 'Cashier Report printing is unavailable in this window. Fully restart the desktop app and try again.' })
        return
      }
      const result = await window.electronAPI.printCashierReport(data)
      setPrintFeedback({ filters, tone: result.status === 'cancelled' ? 'info' : result.status, message: result.message })
    } catch {
      setPrintFeedback({ filters, tone: 'error', message: 'Unable to open the print dialog. Restart the desktop app and try again.' })
    } finally {
      printInFlight.current = false
      setPrinting(false)
    }
  }

  const printAction = showPrintAction ? (
    <div className="page__actions">
      <Button disabled={!printable || printing} icon={<AppIcons.print size={iconSize} />} onClick={() => void printReport()}>
        {printing ? 'Printing…' : 'Print Cashier Report'}
      </Button>
    </div>
  ) : null
  return <>
    {pageDescription ? (
      <header className="page__header">
        <div>
          <h1 className="page__title">Cashier Report</h1>
          <p className="page__description">{pageDescription}</p>
        </div>
        {printAction}
      </header>
    ) : null}
    <div className="cashier-report">
    {!pageDescription ? printAction : null}
    {printFeedback?.filters === filters ? <Alert tone={printFeedback.tone}>{printFeedback.message}</Alert> : null}
    <div className={`cashier-report__filters${fixedStationId ? ' cashier-report__filters--fixed-station' : ''}`}>
      <div><Label htmlFor="cashier-report-period">Period</Label><select id="cashier-report-period" className="ui-input" value={filters.period} onChange={(event) => change({ period: event.target.value as CashierReportPeriod })}><option value="today">Today</option><option value="yesterday">Yesterday</option><option value="this_week">This Week</option><option value="this_month">This Month</option><option value="custom">Custom Range</option></select></div>
      {filters.period === 'custom' ? <>
        <div><Label htmlFor="cashier-report-from">From</Label><Input id="cashier-report-from" type="date" max={filters.to || undefined} value={filters.from} onChange={(event) => change({ from: event.target.value })} /></div>
        <div><Label htmlFor="cashier-report-to">To</Label><Input id="cashier-report-to" type="date" min={filters.from || undefined} value={filters.to} onChange={(event) => change({ to: event.target.value })} /></div>
      </> : null}
      {!stationScoped ? <div><Label htmlFor="cashier-report-station" required>Station</Label><select id="cashier-report-station" className="ui-input" value={filters.stationId} onChange={(event) => change({ stationId: event.target.value })}><option value="">Select Station</option>{data?.stations.map((station) => <option key={station.id} value={station.id}>{station.name}</option>)}</select></div> : null}
      {cashierSelection ? <div>
        <Label htmlFor="cashier-report-cashier">Cashier</Label>
        <select id="cashier-report-cashier" className="ui-input" value={filters.cashierId ?? ''} disabled={(!stationScoped && !filters.stationId) || loading || loadedFilters !== filters} onChange={(event) => change({ cashierId: event.target.value })}>
          <option value="">All Cashiers</option>
          {data?.cashierOptions?.map((cashier) => <option key={cashier.id} value={cashier.id}>{cashier.name}</option>)}
        </select>
      </div> : null}
    </div>
    {!showReportDate && selectedRange.fromDate && selectedRange.toDate ? <ListPeriodSummary from={reportData?.filters.from ?? selectedRange.fromDate} to={reportData?.filters.to ?? selectedRange.toDate} /> : null}
    {error ? <Alert tone="warning">{error}</Alert> : null}
    {loading ? <LoadingState label="Loading cashier report…" /> : !stationScoped && !filters.stationId ? <p className="cashier-report__empty">Select a Station to view cashier activity.</p> : reportData ? <CashierTables data={reportData} /> : null}
    </div>
  </>
}

function CashierTables({ data }: { data: CashierReportData }) {
  if (data.cashiers.length === 0) return <p className="cashier-report__empty">No cashier activity found for this period.</p>

  return <article className="cashier-report__document">
    <header className="cashier-report__document-header">
      <p><span>Transaction Date Range</span><strong>{formatManilaDateRange(data.filters.from, data.filters.to)}</strong></p>
      <h2>Central Mindanao University</h2>
    </header>
    {data.cashiers.map((report) => <section className="cashier-report__cashier" key={report.cashier.id}>
      <h3>{report.cashier.name}</h3>
      <Table columns={itemColumns} rows={report.items} rowKey={(row) => `${row.itemCode}-${row.itemName}-${row.unit}-${row.unitPrice}`} emptyMessage="No Product sales." />
      <dl className="cashier-report__summary">
        <div><dt>Subtotal</dt><dd>{formatPrice(report.subtotal)}</dd></div>
        <div><dt>Senior Discounts</dt><dd>{report.seniorDiscountTotal === '0.00' ? '' : '−'}{formatPrice(report.seniorDiscountTotal)}</dd></div>
        <div><dt>Sales Before Refunds</dt><dd>{formatPrice(report.salesBeforeRefunds)}</dd></div>
        <div><dt>Refunds ({report.refundCount})</dt><dd>{formatPrice(report.refundTotal === '0.00' ? '0.00' : '-' + report.refundTotal)}</dd></div>
        <div className="cashier-report__total"><dt>Total</dt><dd>{formatPrice(report.total)}</dd></div>
      </dl>
    </section>)}
  </article>
}
