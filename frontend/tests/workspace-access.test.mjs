import assert from 'node:assert/strict'
import { createRequire } from 'node:module'
import test from 'node:test'
import { fileURLToPath } from 'node:url'
import { runInNewContext } from 'node:vm'
import { buildSync } from 'esbuild'

const source = buildSync({
  stdin: {
    contents: [
      "export { appRoutes } from './routes'",
      "export { homePathForRole } from './types/auth'",
      "export { canAccessWorkspaceRoute, getNavGroupsForRole } from './lib/navigation'",
      "export { apiRequest, downloadApiFile } from './services/apiClient'",
      "export { logout } from './services/authService'"
    ].join('\n'),
    resolveDir: fileURLToPath(new URL('../src', import.meta.url))
  },
  bundle: true,
  platform: 'node',
  packages: 'external',
  loader: { '.css': 'empty', '.ico': 'text', '.png': 'text', '.webp': 'text' },
  jsx: 'automatic',
  define: { 'import.meta.env.VITE_API_BASE_URL': '"http://pos.test"' },
  write: false
}).outputFiles[0].text

function workspace(globals = {}) {
  const module = { exports: {} }
  runInNewContext(source, { module, exports: module.exports, require: createRequire(import.meta.url), ...globals })
  return module.exports
}

const access = {
  admin: ['/dashboard', '/orders', '/items', '/station-inventory', '/prices', '/productions', '/spoilages', '/credit-monitoring', '/or-transactions', '/misc-collections', '/sale-remittance', '/sales-report', '/daily-reading', '/cashier-report', '/stations', '/customer-management', '/employees', '/accounting-dashboard', '/transactions'],
  manager: ['/dashboard', '/orders', '/items', '/prices', '/productions', '/daily-reading', '/notifications', '/station-inventory', '/spoilages', '/credit-monitoring', '/or-transactions', '/misc-collections', '/sale-remittance', '/sales-report', '/cashier-report', '/customer-management', '/employees'],
  cashier: ['/cashier-home', '/orders', '/transactions'],
  accounting: ['/accounting-dashboard', '/credit-monitoring', '/or-transactions', '/misc-collections', '/sale-remittance', '/sales-report', '/cashier-report', '/customer-management'],
  production: ['/productions', '/items', '/notifications'],
  costing: ['/items', '/prices', '/productions', '/daily-reading', '/cashier-report', '/notifications']
}

test('all six role landings, direct routes, and sidebar destinations follow the workspace matrix', () => {
  const { appRoutes, homePathForRole, canAccessWorkspaceRoute, getNavGroupsForRole } = workspace()
  const routes = appRoutes.find((route) => route.path === '/').children[0].children
    .filter((route) => route.path && route.path !== '*')
  assert.deepEqual(new Set(Array.from(routes, (route) => `/${route.path}`)), new Set(Object.values(access).flat()))
  for (const [role, allowed] of Object.entries(access)) {
    assert.equal(homePathForRole(role), allowed[0])
    for (const route of routes) {
      const path = `/${route.path}`
      assert.equal(route.element.props.path, path)
      assert.equal(canAccessWorkspaceRoute(path, role), allowed.includes(path), `${role} ${path}`)
    }
    const hidden = ['/accounting-dashboard', '/notifications', '/cashier-home', '/transactions']
      .filter((path) => path !== '/accounting-dashboard' || role !== 'accounting')
    const expectedSidebar = role === 'cashier' ? ['/orders'] : allowed.filter((path) => !hidden.includes(path))
    const groups = getNavGroupsForRole(role)
    if (role === 'manager') {
      assert.deepEqual(Array.from(groups, (group) => [group.label, Array.from(group.items, (item) => item.label)]), [
        ['Main', ['Dashboard', 'POS']],
        ['Inventory & Operations', ['Product Management', 'Station Inventory', 'Price', 'Production', 'Spoilage']],
        ['Sales & Transactions', ['Credit Monitoring', 'O.R Transactions', 'MISC Orders', 'Sale Remittance']],
        ['Reports', ['Sales Report', 'Daily Reading', 'Cashier Report']],
        ['Customers', ['Customer Management']],
        ['Staff', ['User Management']]
      ])
    }
    assert.ok(groups.every((group) => group.items.length > 0))
    assert.deepEqual(new Set(Array.from(groups.flatMap((group) => group.items), ({ path }) => path)), new Set(expectedSidebar))
    assert.equal(canAccessWorkspaceRoute('/item-deliveries', role), false)
    assert.equal(canAccessWorkspaceRoute('/privilege-assignment', role), false)
    assert.equal(canAccessWorkspaceRoute('/monthly-end', role), false)
  }
})

test('late unauthorized API and export replies cannot invalidate a replacement session', async () => {
  let token = 'first-session'
  const events = []
  let finish
  const { apiRequest, downloadApiFile } = workspace({
    window: {
      setTimeout, clearTimeout,
      localStorage: { getItem: () => token, removeItem: () => { token = null } },
      dispatchEvent: (event) => events.push(event)
    },
    CustomEvent: class {},
    AbortController,
    fetch: () => new Promise((resolve) => { finish = resolve })
  })
  const staleRead = apiRequest('/api/current-user')
  token = 'second-session'
  finish({ ok: false, status: 401, text: async () => '{}' })
  await assert.rejects(staleRead, { status: 401 })
  const staleExport = downloadApiFile('/api/reports/sales/export')
  token = 'third-session'
  finish({ ok: false, status: 401 })
  await staleExport
  assert.equal(token, 'third-session')
  assert.equal(events.length, 0)

  const currentRead = apiRequest('/api/current-user')
  finish({ ok: false, status: 401, text: async () => '{}' })
  await assert.rejects(currentRead, { status: 401 })
  assert.equal(token, null)
  assert.equal(events.length, 1)
})

test('sign-out immediately clears the local session and cancels prints while revocation is pending', async () => {
  let token = 'first-session'
  let invalidations = 0
  let finish
  const { logout } = workspace({
    window: {
      setTimeout, clearTimeout,
      localStorage: { getItem: () => token, removeItem: () => { token = null } },
      electronAPI: { invalidatePendingPrints: () => { invalidations++ } }
    },
    AbortController,
    fetch: (_url, options) => {
      assert.equal(options.headers.Authorization, 'Bearer first-session')
      return new Promise((resolve) => { finish = resolve })
    }
  })

  const pending = logout()
  assert.equal(token, null)
  assert.equal(invalidations, 1)
  finish({ ok: true, status: 200, text: async () => '{}' })
  await pending
})
