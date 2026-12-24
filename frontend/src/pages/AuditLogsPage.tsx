import { useEffect, useMemo, useState } from 'react'
import { Alert } from '../components/feedback/Alert'
import { LoadingState } from '../components/feedback/LoadingState'
import { Button } from '../components/ui/Button'
import { DatePeriodFilter, useDatePeriod } from '../components/ui/DatePeriodFilter'
import { Label } from '../components/ui/Label'
import { ListPeriodSummary } from '../components/ui/ListPeriodSummary'
import { Pagination, type AdminPageSize } from '../components/ui/Pagination'
import { SearchField } from '../components/ui/SearchField'
import { Table, type TableColumn } from '../components/ui/Table'
import { useAuth } from '../features/auth/AuthContext'
import { AuditLogDetailsDialog, auditStationLabel } from '../features/auditLogs/AuditLogDetailsDialog'
import { formatManilaDateTime } from '../lib/dateTime'
import { AppIcons, iconStroke } from '../lib/uiIcons'
import { ApiError, getUserFacingApiMessage } from '../services/apiClient'
import { getAuthToken } from '../services/authToken'
import { exportAuditLogs, loadAuditDetail, loadAuditLogs, type AuditDetail, type AuditFilters, type AuditList, type AuditLog } from '../services/auditLogService'
import './audit-logs-page.css'

const auditPeriods = ['today', 'this_week', 'this_month', 'custom'] as const
const dateLabel = (row: AuditLog) => formatManilaDateTime(row.dateTime)
const auditError = (failure: unknown, fallback: string) =>
  failure instanceof ApiError && (failure.status ?? 0) >= 500 ? fallback : getUserFacingApiMessage(failure)

export function AuditLogsPage() {
  const { currentUser } = useAuth()
  return <AuditLogSession key={getAuthToken()} isAdmin={currentUser?.role === 'admin'} assignedStation={currentUser?.station?.name} />
}

function AuditLogSession({ isAdmin, assignedStation }: { isAdmin: boolean; assignedStation?: string }) {
  const datePeriod = useDatePeriod('today')
  const { fromDate, toDate } = datePeriod
  const [search, setSearch] = useState('')
  const [stationId, setStationId] = useState('')
  const [searchInput, setSearchInput] = useState('')
  const [page, setPage] = useState(1)
  const [size, setSize] = useState<AdminPageSize>(10)
  const [result, setResult] = useState<{ key: string; data?: AuditList; error?: string }>()
  const [stations, setStations] = useState<AuditList['stations']>([])
  const [selected, setSelected] = useState<number>()
  const [detail, setDetail] = useState<{ id: number; data?: AuditDetail; error?: string }>()
  const [exportController, setExportController] = useState<AbortController>()
  const [exportError, setExportError] = useState<string>()
  const [revision, setRevision] = useState(0)
  const filters = useMemo<AuditFilters>(() => ({ from: fromDate, to: toDate, search, station_id: stationId }),
    [fromDate, toDate, search, stationId])
  const validDates = Boolean(filters.from && filters.to && filters.from <= filters.to)
  const requestKey = JSON.stringify([filters, page, size, revision])
  const currentResult = validDates && result?.key === requestKey ? result : undefined

  function resetPage() {
    setPage(1)
    setSelected(undefined)
    setExportError(undefined)
  }

  useEffect(() => {
    const term = searchInput.trim()
    if (term === search) return
    const timer = window.setTimeout(() => {
      setSearch(term)
      resetPage()
    }, 350)
    return () => window.clearTimeout(timer)
  }, [searchInput, search])

  useEffect(() => {
    if (!validDates) return
    const controller = new AbortController()
    void loadAuditLogs(filters, page, size, controller.signal).then((data) => {
      if (controller.signal.aborted) return
      setResult({ key: requestKey, data })
      setStations(data.stations)
    }).catch((failure) => {
      if (controller.signal.aborted) return
      setResult({ key: requestKey, error: auditError(failure, 'Unable to load Audit Logs. Try again.') })
      setStations([])
    })
    return () => controller.abort()
  }, [filters, page, requestKey, size, validDates])

  useEffect(() => {
    if (selected === undefined) return
    const controller = new AbortController()
    void loadAuditDetail(selected, controller.signal).then((data) => {
      if (!controller.signal.aborted) setDetail({ id: selected, data })
    }).catch((failure) => {
      if (!controller.signal.aborted) setDetail({ id: selected, error: auditError(failure, 'Unable to load this Audit Log.') })
    })
    return () => controller.abort()
  }, [selected])

  useEffect(() => () => exportController?.abort(), [exportController])

  async function exportExcel() {
    const controller = new AbortController()
    setExportController(controller)
    setExportError(undefined)
    try {
      await exportAuditLogs(filters, controller.signal)
      if (!controller.signal.aborted) setRevision((value) => value + 1)
    } catch (failure) {
      if (!controller.signal.aborted) setExportError(auditError(failure, 'Unable to generate the Audit Logs workbook.'))
    } finally {
      if (!controller.signal.aborted) setExportController(undefined)
    }
  }

  const columns: TableColumn<AuditLog>[] = [
    { key: 'date', header: 'Date & Time', render: dateLabel },
    { key: 'employee', header: 'Employee', render: (row) => row.employee },
    { key: 'station', header: 'Station', render: auditStationLabel },
    { key: 'activity', header: 'Activity', render: (row) => row.activity },
    { key: 'details', header: 'Details', render: (row) => row.summary },
    { key: 'action', header: 'Action', align: 'center', render: (row) =>
      <Button variant="outline" className="table-icon-action" aria-label={`View details for ${row.activity}, ${row.employee}, ${dateLabel(row)}`} title="View Details"
        icon={<AppIcons.view size={18} strokeWidth={iconStroke} aria-hidden="true" />}
        onClick={() => { setDetail(undefined); setSelected(row.id) }} /> }
  ]

  const activeDetail = selected !== undefined && detail?.id === selected ? detail : undefined
  const data = currentResult?.data
  return <section className="page audit-logs">
    <header className="page__header">
      <div><h1 className="page__title">Logs</h1><p className="page__description">
        {isAdmin ? 'Review recorded system activity.' : `Recorded activity for ${assignedStation ?? 'your assigned Station'}.`}
      </p></div>
      <Button disabled={!data || Boolean(exportController) || searchInput.trim() !== search} onClick={() => void exportExcel()}
        icon={<AppIcons.exportExcel size={18} strokeWidth={iconStroke} aria-hidden="true" />}>
        {exportController ? 'Exporting…' : 'Export Excel'}
      </Button>
    </header>
    <div className="page-filter-bar">
      <SearchField value={searchInput} onChange={(value) => setSearchInput(value.slice(0, 100))}
        onClear={() => { setSearchInput(''); setSearch(''); resetPage() }}
        placeholder="Search employee, Station, activity, or reference…" label="Search Audit Logs" />
      <DatePeriodFilter id="audit-period" value={datePeriod.value} allowedPeriods={auditPeriods}
        onChange={(value) => { datePeriod.setValue(value); resetPage() }} />
      {isAdmin && <div><Label htmlFor="audit-station">Station</Label><select id="audit-station" className="ui-input" value={stationId} onChange={(event) => { setStationId(event.target.value); resetPage() }}>
        <option value="">All Stations</option>{stations.map(({ id, name }) => <option key={id} value={id}>{name}</option>)}
      </select></div>}
    </div>
    {!validDates && <p className="page__field-help">Choose From and To dates to view Audit Logs.</p>}
    {currentResult?.error && <Alert tone="error">{currentResult.error} <Button variant="outline" onClick={() => setRevision((value) => value + 1)}>Retry</Button></Alert>}
    {exportError && <Alert tone="error">{exportError}</Alert>}
    {validDates && !currentResult && <LoadingState label="Loading Audit Logs…" />}
    {data && <>
      <ListPeriodSummary total={data.meta.total} label="record" from={fromDate} to={toDate} uppercase={false} />
      <Table columns={columns} rows={data.data} rowKey={(row) => String(row.id)} emptyMessage="No Audit Logs match the selected filters." />
      <Pagination label="Audit Logs" currentPage={data.meta.current_page} lastPage={data.meta.last_page}
        onPageChange={setPage} pageSize={size} onPageSizeChange={(next) => { setSize(next); setPage(1) }} />
    </>}
    <AuditLogDetailsDialog open={selected !== undefined} record={activeDetail?.data}
      error={activeDetail?.error} onClose={() => setSelected(undefined)} />
  </section>
}
