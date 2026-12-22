import assert from 'node:assert/strict'
import test from 'node:test'
import { fileURLToPath } from 'node:url'
import { buildSync } from 'esbuild'

const [{ text }] = buildSync({
  stdin: {
    contents: [
      "export * from './features/pos/posKeyboard'",
      "export { parsePosShortcutCommand } from './lib/posShortcut'"
    ].join('\n'),
    resolveDir: fileURLToPath(new URL('../src', import.meta.url))
  },
  bundle: true,
  format: 'esm',
  write: false
}).outputFiles
const { movePosSelection, blocksPosActivation, parsePosShortcutCommand } = await import(`data:text/javascript;base64,${Buffer.from(text).toString('base64')}`)

test('POS shortcut commands preserve nested text codes and parse quantities separately', () => {
  assert.deepEqual(parsePosShortcutCommand('1'), { valid: true, code: '1', quantity: '1' })
  assert.deepEqual(parsePosShortcutCommand('1.1'), { valid: true, code: '1.1', quantity: '1' })
  assert.deepEqual(parsePosShortcutCommand('1.1.2*2.25'), { valid: true, code: '1.1.2', quantity: '2.25' })
  for (const invalid of ['1..2', '1.01', '1.1*', '1.1*2.345', '1'.repeat(33)]) {
    assert.deepEqual(parsePosShortcutCommand(invalid), { valid: false })
  }
  assert.equal(parsePosShortcutCommand('RICE-1'), null)
})

test('row navigation keeps selection by ID and clamps at each end', () => {
  const ids = [41, 12, 98]
  assert.equal(movePosSelection(ids, 41, -1), 41)
  assert.equal(movePosSelection(ids, 12, -1), 41)
  assert.equal(movePosSelection(ids, 12, 1), 98)
  assert.equal(movePosSelection(ids, 98, 1), 98)
  assert.equal(movePosSelection([98, 41, 12], 41, 1), 12)
})

test('single, empty, and replaced result sets resolve safely', () => {
  assert.equal(movePosSelection([12], 12, -1), 12)
  assert.equal(movePosSelection([12], 12, 1), 12)
  assert.equal(movePosSelection([], 12, 1), undefined)
  assert.equal(movePosSelection([41, 98], 12, 1), 41)
  assert.equal(movePosSelection([41, 98], undefined, -1), 98)
})

test('key repeats and IME composition block POS activation', () => {
  assert.equal(blocksPosActivation({ repeat: true, isComposing: false }), true)
  assert.equal(blocksPosActivation({ repeat: false, isComposing: true }), true)
  assert.equal(blocksPosActivation({ repeat: false, isComposing: false }), false)
})
