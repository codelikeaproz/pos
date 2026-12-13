import assert from 'node:assert/strict'
import { fileURLToPath } from 'node:url'
import test from 'node:test'
import { buildSync } from 'esbuild'

function load(module) {
  const [{ text }] = buildSync({
    entryPoints: [fileURLToPath(new URL(module, import.meta.url))],
    bundle: true, format: 'esm', write: false
  }).outputFiles
  return import(`data:text/javascript;base64,${Buffer.from(text).toString('base64')}`)
}

const { buildSelection, quantityError } = await load('../src/features/refunds/refundSelection.ts')
const { refundStatusTone, refundStatusLabel, refundDocumentLabel } = await load('../src/features/refunds/refundPresentation.ts')
const eligible = { can_post: true, restock_testing_enabled: true, lines: [
  { order_item_id: 1, remaining_quantity: 375, restock_block: null },
  { order_item_id: 2, remaining_quantity: 0, restock_block: null },
  { order_item_id: 3, remaining_quantity: 100, restock_block: 'Product is inactive' }
] }

test('full refund uses only server-eligible remaining lines and defaults restock to zero', () => {
  assert.deepEqual(buildSelection(eligible, 'FULL', {}, {}), { scope: 'FULL', items: [] })
  assert.deepEqual(buildSelection(eligible, 'FULL', {}, { 1: '2.5', 2: '1', 3: '1' }),
    { scope: 'FULL', items: [{ order_item_id: 1, restock_quantity: '2.5' }] })
  assert.equal(buildSelection({ ...eligible, lines: [] }, 'FULL', {}, {}), null)
})

test('partial refund accepts fractions, ignores zero and respects the remaining quantity', () => {
  assert.deepEqual(buildSelection(eligible, 'PARTIAL', { 1: '1.25', 3: '0' }, { 1: '0.5' }),
    { scope: 'PARTIAL', items: [{ order_item_id: 1, quantity: '1.25', restock_quantity: '0.5' }] })
  for (const quantity of ['0', '-0.1', '1.001', '3.76', 'apple']) {
    assert.equal(buildSelection(eligible, 'PARTIAL', { 1: quantity }, {}), null)
  }
  assert.equal(buildSelection(eligible, 'PARTIAL', { 1: '1.25' }, { 1: '1.26' }), null)
  assert.deepEqual(buildSelection({ ...eligible, restock_testing_enabled: false }, 'PARTIAL', { 1: '1.25' }, { 1: '1' })?.items,
    [{ order_item_id: 1, quantity: '1.25', restock_quantity: '0' }])
})

test('server-denied orders cannot build a new selection regardless of remaining stock', () => {
  assert.equal(buildSelection({ ...eligible, can_post: false }, 'FULL', {}, {}), null)
  assert.equal(buildSelection({ ...eligible, can_post: false }, 'PARTIAL', { 1: '2' }, {}), null)
})

test('quantity errors identify the applicable limit and clear at the exact limit', () => {
  assert.equal(quantityError(376n, 375n, 'refund'), 'Maximum refundable quantity is 3.75.')
  assert.equal(quantityError(501n, 500n, 'restock'), 'Restock cannot exceed Refund Qty (5).')
  assert.equal(quantityError(375n, 375n, 'refund'), undefined)
  assert.equal(quantityError(500n, 500n, 'restock'), undefined)
  assert.equal(quantityError(null, 500n, 'restock'), 'Enter a quantity with up to two decimal places.')
  assert.equal(buildSelection(eligible, 'PARTIAL', { 1: '0', 3: '1' }, { 1: '0.25' }), null)
})

test('only recorded Refund statuses have badges and payout independently determines the print action', () => {
  assert.equal(refundStatusLabel.NOT_REFUNDED, undefined)
  assert.deepEqual(refundStatusTone, { PARTIALLY_REFUNDED: 'warning', FULLY_REFUNDED: 'success' })
  for (const status of ['PENDING_PAYOUT', 'UNRECORDED']) {
    assert.equal(refundDocumentLabel({ payout: { status } }), 'Print Refund Record')
  }
  for (const status of ['PAID_OUT', 'NOT_REQUIRED']) {
    assert.equal(refundDocumentLabel({ payout: { status } }), 'Print Refund Receipt')
  }
})
