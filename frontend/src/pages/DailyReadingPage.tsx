import { useEffect, useRef, useState } from 'react'
import { Alert } from '../components/feedback/Alert'
import { LoadingState } from '../components/feedback/LoadingState'
import { Button } from '../components/ui/Button'
import { Input } from '../components/ui/Input'
import { Label } from '../components/ui/Label'
import { Table, type TableColumn } from '../components/ui/Table'
import { useAuth } from '../features/auth/AuthContext'
import { currentManilaDateTimeLocal } from '../lib/dateTime'
import { ListPeriodSummary } from '../components/ui/ListPeriodSummary'
import { AppIcons, iconSize } from '../lib/uiIcons'
import { canAccessWorkspaceRoute } from '../lib/navigation'
import { apiRequest, getUserFacingApiMessage } from '../services/apiClient'
import { dailyReadingRows, type DailyReading, type ReadingRow, type ReadingStation } from '../types/dailyReading'
import type { ElectronAPI } from '../types/electron-api'

const pesos = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' })
type Period = 'today' | 'week' | 'month' | 'custom'

function mondayOf(date: string): string {
  const day = new Date(`${date}T00:00:00Z`)
  day.setUTCDate(day.getUTCDate() - (day.getUTCDay() + 6) % 7)
  return day.toISOString().slice(0, 10)
}
const columns: TableColumn<ReadingRow>[] = [
  { key: 'label', header: 'Particulars', render: (row) => row.key === 'TOTAL' ? <strong>{row.label}</strong> : row.label },
  { key: 'count', header: 'Count', align: 'right', render: (row) => row.key === 'TOTAL' ? <strong>{row.transaction_count}</strong> : row.transaction_count },
  { key: 'amount', header: 'Amount', align: 'right', render: (row) => row.key === 'TOTAL' ? <strong>{pesos.format(Number(row.amount))}</strong> : pesos.format(Number(row.amount)) }
]

export function DailyReadingPage() {
  const { currentUser } = useAuth()
  const admin = currentUser?.role === 'admin'
  const today = currentManilaDateTimeLocal().slice(0, 10)
  const [period, setPeriod] = useState<Period>('today')
  const [customFrom, setCustomFrom] = useState(today)
  const [customTo, setCustomTo] = useState(today)
  const [stationId, setStationId] = useState('')
  const [stations, setStations] = useState<ReadingStation[]>([])
  const [stationError, setStationError] = useState<string | null>(null)
  const [stationRetry, setStationRetry] = useState(0)
  const [refresh, setRefresh] = useState(0)
  const [result, setResult] = useState<{ key: string; report?: DailyReading; error?: string } | null>(null)
  const printBusy = useRef(false)
  const [printing, setPrinting] = useState(false)
  const [printFeedback, setPrintFeedback] = useState<{ key: string; result: Awaited<ReturnType<ElectronAPI['printDailyReading']>> } | null>(null)
  const from = period === 'custom' ? customFrom : period === 'week' ? mondayOf(today) : period === 'month' ? `${today.slice(0, 7)}-01` : today
  const to = period === 'custom' ? customTo : today
  const validRange = Boolean(from && to && from <= to && to <= today)
  const query = new URLSearchParams({ from, to })
  if (admin) query.set('station_id', stationId)
  const url = `/api/daily-reading?${query}`
  const requestKey = `${currentUser?.id}:${currentUser?.station?.id}:${period}:${url}:${refresh}`
  const canLoad = Boolean(validRange && (admin ? stationId : currentUser?.station))

  useEffect(() => {
    if (!admin) return
    const controller = new AbortController()
    setStationError(null)
    void apiRequest<{ stations: ReadingStation[] }>('/api/daily-reading/stations', { signal: controller.signal })
      .then(({ stations }) => { if (!controller.signal.aborted) setStations(stations) })
      .catch((error) => { if (!controller.signal.aborted) setStationError(getUserFacingApiMessage(error)) })
    return () => controller.abort()
  }, [admin, stationRetry])

  useEffect(() => {
    if (!canLoad) return
    const controller = new AbortController()
    void apiRequest<DailyReading>(url, { signal: controller.signal })
      .then((report) => { if (!controller.signal.aborted) setResult({ key: requestKey, report }) })
      .catch((error) => { if (!controller.signal.aborted) setResult({ key: requestKey, error: getUserFacingApiMessage(error) }) })
    return () => controller.abort()
  }, [canLoad, requestKey, url])

  const current = canLoad && result?.key === requestKey ? result : null
  const report = current?.report
  const effectiveStationId = admin ? Number(stationId) : currentUser?.station?.id
  const canPrint = currentUser && canAccessWorkspaceRoute('/daily-reading', currentUser.role) && report?.from === from && report?.to === to
    && report?.station.id === effectiveStationId
  const feedback = printFeedback?.key === requestKey ? printFeedback.result : null

  async function printDailyReading() {
    if (!canPrint || !report || !currentUser || printBusy.current) return
    printBusy.current = true
    setPrinting(true)
    setPrintFeedback(null)
    try {
      const print = window.electronAPI?.printDailyReading
      if (!print) throw new Error('Printing is available in the desktop app.')
      const outcome = await print({ report })
      setPrintFeedback({ key: requestKey, result: outcome })
    } catch {
      setPrintFeedback({
        key: requestKey,
        result: { status: 'error', message: 'Unable to open printing. Use the desktop app and try again.' }
      })
    } finally {
      printBusy.current = false
      setPrinting(false)
    }
  }

  return (
    <section className="page">
      <header className="page__header">
        <div>
          <h1 className="page__title">Daily Reading</h1>
          <p className="page__description">View transaction totals for one Station and Manila reporting period.</p>
        </div>
        <div className="page__actions" style={{ display: 'flex', flexWrap: 'wrap', gap: 'var(--space-3)' }}>
          <Button variant="outline" disabled={!canLoad || !current} icon={<AppIcons.refresh size={iconSize} />} onClick={() => setRefresh((value) => value + 1)}>Refresh</Button>
          <Button disabled={!canPrint || printing} icon={<AppIcons.print size={iconSize} />} onClick={() => void printDailyReading()}>
            {printing ? 'Printing…' : 'Print Daily Reading'}
          </Button>
        </div>
      </header>
      <div style={{ display: 'flex', flexWrap: 'wrap', gap: 'var(--space-4)' }}>
        <div>
          <Label htmlFor="reading-period">Period</Label>
          <select id="reading-period" className="ui-input" value={period} onChange={(event) => { setPeriod(event.target.value as Period); setResult(null) }}>
            <option value="today">Today</option>
            <option value="week">This Week</option>
            <option value="month">This Month</option>
            <option value="custom">Custom</option>
          </select>
        </div>
        {period === 'custom' ? <>
          <div><Label htmlFor="reading-from">From</Label><Input id="reading-from" type="date" max={customTo || today} value={customFrom} onChange={(event) => { setCustomFrom(event.target.value); setResult(null) }} /></div>
          <div><Label htmlFor="reading-to">To</Label><Input id="reading-to" type="date" min={customFrom || undefined} max={today} value={customTo} onChange={(event) => { setCustomTo(event.target.value); setResult(null) }} /></div>
        </> : null}
        <div style={{ marginInlineStart: 'auto' }}>
          <Label htmlFor="reading-station">Station</Label>
          {admin ? (
            <select id="reading-station" className="ui-input" value={stationId} onChange={(event) => { setStationId(event.target.value); setResult(null) }}>
              <option value="">Select Station</option>
              {stations.map((station) => <option key={station.id} value={station.id}>{station.name}</option>)}
            </select>
          ) : <Input id="reading-station" disabled value={currentUser?.station?.name ?? 'Not assigned'} />}
        </div>
      </div>
      {validRange ? <ListPeriodSummary from={report?.from ?? from} to={report?.to ?? to} /> : null}
      {stationError ? <Alert tone="error">{stationError} <Button variant="outline" onClick={() => setStationRetry((value) => value + 1)}>Retry Stations</Button></Alert> : null}
      {!admin && !currentUser?.station ? <Alert tone="error">This account is not assigned to a Station.</Alert> : null}
      {!validRange ? <Alert tone="error">Choose a valid date range ending today or earlier.</Alert> : null}
      {admin && !stationId && !stationError ? <p>Select a Station to view its Daily Reading.</p> : null}
      {canLoad && !current ? <LoadingState label="Loading Daily Reading…" /> : null}
      {current?.error ? <Alert tone="error">{current.error}</Alert> : null}
      {feedback ? <Alert tone={feedback.status === 'cancelled' ? 'info' : feedback.status}>{feedback.message}</Alert> : null}
      {report ? <Table columns={columns} rows={dailyReadingRows(report)} rowKey={(row) => row.key} /> : null}
    </section>
  )
}
