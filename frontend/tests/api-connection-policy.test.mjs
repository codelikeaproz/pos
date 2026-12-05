import assert from 'node:assert/strict'
import test from 'node:test'
import { readFile } from 'node:fs/promises'
import { fileURLToPath } from 'node:url'
import { loadConfigFromFile } from 'vite'

test('the renderer allows the configured API origin and rejects unsafe API schemes', async () => {
  const configPath = fileURLToPath(new URL('../electron.vite.config.ts', import.meta.url))
  const { config } = await loadConfigFromFile({ command: 'build', mode: 'production' }, configPath)
  const policy = config.renderer.plugins.find((plugin) => plugin?.name === 'pos-api-connection-policy')
  const html = await readFile(new URL('../index.html', import.meta.url), 'utf8')

  policy.configResolved({ env: { VITE_API_BASE_URL: 'https://pos.example.test:8443/service/' } })
  const rendered = policy.transformIndexHtml(html)
  assert.match(rendered, /connect-src 'self' https:\/\/pos\.example\.test:8443"/)
  assert.doesNotMatch(rendered, /127\.0\.0\.1:8000|:8443\/service/)
  assert.throws(() => policy.configResolved({ env: { VITE_API_BASE_URL: 'file:///private' } }), /HTTP\(S\)/)
  assert.throws(() => policy.configResolved({ env: { VITE_API_BASE_URL: 'https://user:secret@example.test' } }), /without credentials/)
})
