
import assert from 'node:assert/strict'
import { createRequire } from 'node:module'
import test from 'node:test'
import { fileURLToPath } from 'node:url'
import { buildSync } from 'esbuild'

const { text } = buildSync({
  stdin: {
    contents: [
      "import { renderToStaticMarkup } from 'react-dom/server'",
      "import { DatePeriodFilter, resolveDatePeriod } from './src/components/ui/DatePeriodFilter'",
      "import { ListPeriodSummary } from './src/components/ui/ListPeriodSummary'",
      'export { resolveDatePeriod }',
      "export { formatManilaDateRange } from './src/lib/dateTime'",
      'export const render = (value, allowedPeriods) => renderToStaticMarkup(<DatePeriodFilter id="history-period" value={value} allowedPeriods={allowedPeriods} onChange={() => {}} />)',
      'export const renderSummary = (props) => renderToStaticMarkup(<ListPeriodSummary label="transaction" from="" to="" {...props} />)'
    ].join('\n'),
    loader: 'tsx',
    resolveDir: fileURLToPath(new URL('..', import.meta.url))
  },
  bundle: true,
  write: false,
  platform: 'node',
  packages: 'external',
  jsx: 'automatic',
  loader: { '.css': 'empty' }
}).outputFiles[0]

const module = { exports: {} }
new Function('module', 'exports', 'require', text)(module, module.exports, createRequire(import.meta.url))
const { render, renderSummary, resolveDatePeriod, formatManilaDateRange } = module.exports

test('date presets use the Manila day and Monday-start weeks across month and year boundaries', () => {
  const now = new Date('2025-12-31T16:00:00Z')
  const range = (period) => resolveDatePeriod({ period, from: '', to: '' }, now)
  assert.deepEqual(range('today'), { fromDate: '2026-01-01', toDate: '2026-01-01' })
  assert.deepEqual(range('yesterday'), { fromDate: '2025-12-31', toDate: '2025-12-31' })
  assert.deepEqual(range('this_week'), { fromDate: '2025-12-29', toDate: '2026-01-01' })
  assert.deepEqual(range('this_month'), { fromDate: '2026-01-01', toDate: '2026-01-01' })
  const sunday = new Date('2026-01-04T15:59:59Z')
  assert.deepEqual(resolveDatePeriod({ period: 'this_week', from: '', to: '' }, sunday), {
    fromDate: '2025-12-29', toDate: '2026-01-04'
  })
})

test('All Dates ignores saved custom bounds and only Custom renders the date inputs', () => {
  const value = { period: 'all', from: '2026-01-01', to: '2026-01-10' }
  assert.deepEqual(resolveDatePeriod(value), { fromDate: '', toDate: '' })
  for (const period of ['all', 'today', 'yesterday', 'this_week', 'this_month']) {
    assert.doesNotMatch(render({ ...value, period }), /type="date"/)
  }
  const custom = { ...value, period: 'custom' }
  assert.deepEqual(resolveDatePeriod(custom), { fromDate: value.from, toDate: value.to })
  assert.deepEqual(resolveDatePeriod({ ...custom, to: '' }), { fromDate: value.from, toDate: '' })
  assert.equal((render(custom).match(/type="date"/g) ?? []).length, 2)
})


test('Audit Logs can show only its four period presets using the shared control', () => {
  const allowedPeriods = ['today', 'this_week', 'this_month', 'custom']
  const value = { period: 'today', from: '', to: '' }
  const today = render(value, allowedPeriods)
  assert.deepEqual(Array.from(today.matchAll(/<option value="([^"]+)"/g), (match) => match[1]), allowedPeriods)
  assert.doesNotMatch(today, /type="date"/)
  assert.equal((render({ ...value, period: 'custom' }, allowedPeriods).match(/type="date"/g) ?? []).length, 2)
})

test('O.R. date summaries show the selected range and handle single-day and open ranges', () => {
  assert.equal(formatManilaDateRange('2026-12-01', '2026-12-08'), 'DEC 1, 2026 to DEC 8, 2026')
  assert.equal(formatManilaDateRange('2026-12-08', '2026-12-08'), 'DEC 8, 2026')
  assert.equal(formatManilaDateRange('2026-12-01', ''), 'From DEC 1, 2026')
  assert.equal(formatManilaDateRange('', '2026-12-08'), 'Through DEC 8, 2026')
  assert.equal(formatManilaDateRange('', ''), 'All Dates')
})

test('list summaries show the full matching range or the selected filter bounds', () => {
  const matchingRange = { from: '2026-12-01', to: '2026-12-08' }
  assert.match(renderSummary({ total: 11, matchingRange }), /11 transactions.*DEC 1, 2026 to DEC 8, 2026 · All Dates/)
  assert.match(renderSummary({ total: 0 }), /0 transactions.*All Dates/)
  assert.match(renderSummary({ total: 0, from: '2026-12-09', to: '2026-12-10' }), /0 transactions.*DEC 9, 2026 to DEC 10, 2026/)
  assert.match(renderSummary({ from: '2026-12-01', to: '2026-12-08' }), /DEC 1, 2026 to DEC 8, 2026/)
  assert.doesNotMatch(renderSummary({ matchingRange }), /DEC 1, 2026/)
})

test('Audit Logs summaries show the record count and selected Manila dates in title case', () => {
  const summary = (total, from, to) => renderSummary({ label: 'record', total, from, to, uppercase: false })
  assert.match(summary(1, '2026-12-24', '2026-12-24'), /1 record<.*Dec 24, 2026</)
  assert.match(summary(2, '2026-12-01', '2026-12-24'), /2 records<.*Dec 1, 2026 to Dec 24, 2026</)
})
