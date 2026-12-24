import { Alert } from '../../components/feedback/Alert'
import { LoadingState } from '../../components/feedback/LoadingState'
import { Modal } from '../../components/feedback/Modal'
import { Button } from '../../components/ui/Button'
import { Table, type TableColumn } from '../../components/ui/Table'
import { TransactionMetadata } from '../../components/ui/TransactionMetadata'
import { formatManilaDateTime } from '../../lib/dateTime'
import { formatPrice } from '../../lib/posCalculations'
import type { AuditDetail, AuditField, AuditLog } from '../../services/auditLogService'

export const auditStationLabel = (row: AuditLog) => row.station ?? 'Global'

const showValue = (value: string | null, money: boolean) =>
  value === null ? '—' : money ? formatPrice(value) : value

function AuditLogFields({ title, fields }: { title: string; fields: AuditField[] }) {
  if (!fields.length) return null
  const hasPrevious = fields.some((field) => field.before !== null)
  const columns: TableColumn<AuditField>[] = [
    { key: 'field', header: 'Field', render: (field) => field.label },
    ...(hasPrevious ? [{ key: 'before', header: 'Previous Value', render: (field: AuditField) => showValue(field.before, field.money) }] : []),
    { key: 'after', header: hasPrevious ? 'Updated Value' : 'Recorded Value', render: (field) => showValue(field.after, field.money) }
  ]
  return <section className="audit-logs__detail-section">
    <h3>{title}</h3>
    <Table columns={columns} rows={fields} rowKey={(field) => field.label} />
  </section>
}

export function AuditLogDetailsDialog({ open, record, error, onClose }: {
  open: boolean
  record?: AuditDetail
  error?: string
  onClose: () => void
}) {
  return <Modal open={open} title="Audit Log Details" size="large" onClose={onClose}
    actions={<Button variant="outline" onClick={onClose}>Close</Button>}>
    {!record && !error && <LoadingState label="Loading details…" />}
    {error && <Alert tone="error">{error}</Alert>}
    {record && <div className="audit-logs__detail">
      <section className="audit-logs__detail-section">
        <h3>Overview</h3>
        <TransactionMetadata>
          <div><dt>Date &amp; Time</dt><dd>{formatManilaDateTime(record.dateTime)} (Manila)</dd></div>
          <div><dt>Station</dt><dd>{auditStationLabel(record)}</dd></div>
          {record.role && <div><dt>Role</dt><dd>{record.role}</dd></div>}
          {record.reference && <div><dt>Reference</dt><dd>{record.reference}</dd></div>}
          {!record.fields.length && !record.context.length && !record.items.length && record.summary !== '—' && (
            <div><dt>Result</dt><dd>{record.summary}</dd></div>
          )}
        </TransactionMetadata>
      </section>
      <AuditLogFields title="Recorded Values" fields={record.fields} />
      <AuditLogFields title="Recorded Context" fields={record.context} />
      {record.items.map((fields, index) => <AuditLogFields key={index} title={`Item ${index + 1}`} fields={fields} />)}
    </div>}
  </Modal>
}
