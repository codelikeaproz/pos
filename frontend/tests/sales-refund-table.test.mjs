import assert from 'node:assert/strict'
import { createRequire } from 'node:module'
import test from 'node:test'
import { fileURLToPath } from 'node:url'
import { buildSync } from 'esbuild'

const [{ text }] = buildSync({
  stdin: {
    contents: `
      import { renderToStaticMarkup } from 'react-dom/server'
      import { SalesReportKpis } from './src/features/reports/SalesReportKpis'
      import { PendingRefundButton } from './src/features/refunds/PendingRefundPayouts'
      export const renderKpis = (summary) => renderToStaticMarkup(<SalesReportKpis summary={summary} />)
      export const renderPending = (count) => renderToStaticMarkup(<PendingRefundButton count={count} onClick={() => {}} />)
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
const { headers, render, renderKpis, renderPending } = module.exports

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
  assert.match(screen, /ui-badge--success">COMPLETE<\/span>/)
  assert.doesNotMatch(screen, /Handover Operator|Unremitted Cash|Product Sale|December 14/)
  assert.match(render(refund, true), /Unremitted Cash[\s\S]*Handover Operator/)
})

test('Refund status uses the report snapshot and preserves historical debt and review outcomes', () => {
  const pending = { ...refund, payout: { ...refund.payout, status: 'PENDING_PAYOUT', paid_at: null, paid_by_name: null } }
  assert.match(render(pending), /ui-badge--warning">PENDING<\/span>/)
  for (const [status, label] of [['NOT_REQUIRED', 'NO CASH PAYOUT'], ['UNRECORDED', 'NEEDS REVIEW']]) {
    const historical = { ...refund, or_number: null, payment_method: 'credit', payout: { status } }
    assert.match(render(historical), new RegExp('>' + label + '</span>'))
    assert.doesNotMatch(render(historical), /ORDER-1|>COMPLETE<\//)
  }
})

const summary = {
  netEconomicSales: '5200.00', cashProductSales: '3000.00', customerReceivableSales: '1500.00',
  miscSales: '1000.00', totalSales: '5500.00', seniorDiscounts: '100.00', voidSales: '0.00',
  economicRefunds: '300.00', refundCount: 2, transactions: 11
}

test('primary Sales Report summary renders eight ordered cards using server totals', () => {
  const html = renderKpis(summary)
  const cards = [...html.matchAll(/<article[^>]*><span[^>]*>(.*?)<\/span><strong>(.*?)<\/strong>/g)]
    .map(([, label, amount]) => [label, amount])
  assert.deepEqual(cards, [
    ['Total Net Sales', '₱5,200.00'], ['Cash / Product Sale', '₱3,000.00'],
    ['Customer Receivable', '₱1,500.00'], ['MISC', '₱1,000.00'],
    ['Sales Before Refunds', '₱5,500.00'], ['Senior Discounts', '₱100.00'],
    ['Void Sales', '₱0.00'], ['Refunds', '₱300.00']
  ])
  assert.doesNotMatch(html, /Sales Adjustments|Less: Refunds/)
  assert.match(html, /11 recorded transactions/)
  assert.match(html, /2 Refunds/)
})

test('empty and refund-only periods use authoritative zero and negative amounts', () => {
  const empty = Object.fromEntries(Object.entries(summary).map(([key, value]) => [key, typeof value === 'number' ? 0 : '0.00']))
  const zeros = renderKpis(empty)
  assert.equal((zeros.match(/<strong>₱0\.00<\/strong>/g) ?? []).length, 8)
  assert.match(zeros, /0 Refunds/)
  const refundOnly = renderKpis({ ...empty, netEconomicSales: '-50.00', economicRefunds: '50.00', refundCount: 1 })
  assert.match(refundOnly, /<strong>-₱50\.00<\/strong>/)
  assert.match(refundOnly, /<small>1 Refund<\/small>/)
})

test('Pending Refunds is a text-only primary action with a positive-count indicator', () => {
  for (const count of [undefined, 0, 1, 15]) {
    const html = renderPending(count)
    assert.match(html, /ui-btn--primary/)
    assert.match(html, />Pending Refunds/)
    assert.doesNotMatch(html, /<svg|ui-btn__icon/)
    if (count > 0) assert.match(html, new RegExp('pending-refunds-button__count">' + count + '</span>'))
    else assert.doesNotMatch(html, /pending-refunds-button__count/)
  }
})
