import assert from 'node:assert/strict'
import { createRequire } from 'node:module'
import test from 'node:test'
import { fileURLToPath } from 'node:url'
import { buildSync } from 'esbuild'

const [{ text }] = buildSync({
  stdin: {
    contents: `
      import { renderToStaticMarkup } from 'react-dom/server'
      import { Table } from './src/components/ui/Table'
      import { salesRefundColumns, refundColumns } from './src/features/refunds/RefundReportTable'
      export const headers = salesRefundColumns.map(({ header }) => header)
      export function render(row, detailed = false) {
        return renderToStaticMarkup(<Table rows={[row]} rowKey={(value) => value.refund_number}
          columns={detailed ? refundColumns : salesRefundColumns} />)
      }
    `,
    resolveDir: fileURLToPath(new URL('..', import.meta.url)),
    loader: 'tsx'
  },
  platform: 'node',
  format: 'cjs',
  jsx: 'automatic',
  bundle: true,
  write: false,
  loader: { '.css': 'empty' },
  define: { 'process.env.NODE_ENV': '"production"', 'import.meta.env': '{}' }
}).outputFiles
const module = { exports: {} }
new Function('module', 'exports', 'require', text)(module, module.exports, createRequire(import.meta.url))
const { headers, render } = module.exports

const refund = {
  refund_number: 'REF-1', or_number: 'OR-1', order_number: 'ORDER-1', transaction_type: 'SALE',
  refunded_at: '2026-12-13T10:00:00Z', station_name: 'Main Gate', cashier_name: 'Original Cashier',
  processor_name: 'Refund Manager', refund_amount: '100.00', payment_method: 'cash',
  payout: {
    status: 'PAID_OUT', funding_source: 'UNREMITTED_CASH',
    paid_by_name: 'Handover Operator', paid_at: '2026-12-14T10:00:00Z'
  }
}

test('Sales Report has eight unique Refund columns and leaves payout evidence in the detailed view', () => {
  assert.deepEqual(headers, ['Refund No.', 'Original O.R.', 'Date', 'Station', 'Cashier', 'Processed By', 'Refund Amount', 'Status'])
  assert.equal(new Set(headers).size, headers.length)
  const screen = render(refund)
  assert.match(screen, /OR-1<\/td>/)
  assert.match(screen, /ui-table__cell--right">₱100\.00<\/td>/)
  assert.match(screen, /ui-badge--success">Completed<\/span>/)
  assert.doesNotMatch(screen, /Handover Operator|Unremitted Cash|Product Sale|December 14/)
  assert.match(render(refund, true), /Unremitted Cash[\s\S]*Handover Operator/)
})

test('Refund status uses the report snapshot and preserves historical debt and review outcomes', () => {
  const pending = { ...refund, payout: { ...refund.payout, status: 'PENDING_PAYOUT', paid_at: null, paid_by_name: null } }
  assert.match(render(pending), /ui-badge--warning">Pending<\/span>/)
  for (const [status, label] of [['NOT_REQUIRED', 'No Cash Payout'], ['UNRECORDED', 'Needs Review']]) {
    const historical = { ...refund, or_number: null, payment_method: 'credit', payout: { status } }
    assert.match(render(historical), new RegExp('>' + label + '</span>'))
    assert.doesNotMatch(render(historical), /ORDER-1|>Completed<\//)
  }
})
