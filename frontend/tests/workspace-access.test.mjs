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
      "export { canAccessWorkspaceRoute, getSidebarNavigation } from './lib/navigation'",
      "export { loadNotifications, markNotificationRead } from './services/notificationService'",
      "export { renderToStaticMarkup } from 'react-dom/server'",
      "export { apiRequest, downloadApiFile } from './services/apiClient'",
      "export { loadAuditLogs, exportAuditLogs } from './services/auditLogService'",
      "export { AuditLogDetailsDialog } from './features/auditLogs/AuditLogDetailsDialog'",
      "export { fetchCurrentUser, logout } from './services/authService'",
      "export { SidebarProfileMenu } from './components/layout/SidebarProfileMenu'",
      "export { createElement } from 'react'"
    ].join('\n'),
    resolveDir: fileURLToPath(new URL('../src', import.meta.url))
  },
  bundle: true,
  platform: 'node',
  packages: 'external',
  loader: { '.css': 'empty', '.ico': 'text', '.png': 'text', '.webp': 'text' },
  jsx: 'automatic',
  define: { 'import.meta.env.VITE_API_BASE_URL': '"http://pos.test"', 'import.meta.env.DEV': 'false' },
  write: false
}).outputFiles[0].text

function workspace(globals = {}) {
  const module = { exports: {} }
  runInNewContext(source, { module, exports: module.exports, require: createRequire(import.meta.url), ...globals })
  return module.exports
}

const access = {
  admin: ['/dashboard', '/orders', '/items', '/station-inventory', '/prices', '/productions', '/spoilages', '/credit-monitoring', '/or-transactions', '/misc-collections', '/sale-remittance', '/sales-report', '/daily-reading', '/cashier-report', '/stations', '/customer-management', '/employees', '/accounting-dashboard', '/transactions', '/audit-logs'],
  manager: ['/dashboard', '/orders', '/items', '/prices', '/productions', '/daily-reading', '/notifications', '/station-inventory', '/spoilages', '/credit-monitoring', '/or-transactions', '/misc-collections', '/sale-remittance', '/sales-report', '/cashier-report', '/customer-management', '/employees', '/audit-logs'],
  cashier: ['/cashier-home', '/orders', '/transactions'],
  accounting: ['/accounting-dashboard', '/credit-monitoring', '/or-transactions', '/misc-collections', '/sale-remittance', '/sales-report', '/daily-reading', '/cashier-report', '/customer-management'],
  production: ['/productions', '/items', '/notifications'],
  costing: ['/items', '/prices', '/productions', '/daily-reading', '/cashier-report', '/notifications']
}

test('all six role landings, direct routes, and sidebar destinations follow the workspace matrix', () => {
  const { appRoutes, homePathForRole, canAccessWorkspaceRoute, getSidebarNavigation } = workspace()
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
    const { standalone, groups } = getSidebarNavigation(role)
    assert.ok(standalone.every(({ path }) => ['/dashboard', '/accounting-dashboard', '/orders'].includes(path)))
    assert.equal(groups.some(({ key }) => key === 'system'), ['admin', 'manager'].includes(role))
    if (role === 'manager') {
      assert.deepEqual(Array.from(groups, (group) => [group.label, Array.from(group.items, (item) => item.label)]), [
        ['Operations', ['Product Management', 'Station Inventory', 'Price', 'Production', 'Spoilage']],
        ['Transactions', ['Credit Monitoring', 'O.R. Transactions', 'MISC Orders', 'Sale Remittance']],
        ['Reports', ['Sales', 'Reading', 'Cashier']],
        ['Management', ['Customer Management', 'User Management']],
        ['System', ['Logs']]
      ])
    }
    assert.ok(groups.every((group) => group.items.length > 0))
    const icons = [...standalone, ...groups, ...groups.flatMap((group) => group.items)].map(({ icon }) => icon)
    assert.equal(new Set(icons).size, icons.length, `${role} has distinct sidebar icons`)
    const sidebarPaths = Array.from([...standalone, ...groups.flatMap((group) => group.items)], ({ path }) => path)
    assert.equal(sidebarPaths.length, expectedSidebar.length)
    assert.deepEqual(new Set(sidebarPaths), new Set(expectedSidebar))
    assert.equal(canAccessWorkspaceRoute('/item-deliveries', role), false)
    assert.equal(canAccessWorkspaceRoute('/privilege-assignment', role), false)
    assert.equal(canAccessWorkspaceRoute('/monthly-end', role), false)
  }
})

test('login and workspace routes share a branded fallback independent of the authenticated shell', () => {
  const { appRoutes, renderToStaticMarkup } = workspace()
  for (const route of appRoutes) {
    const html = renderToStaticMarkup(route.errorElement)
    assert.match(html, /Application Error/)
    assert.match(html, /Reload Page/)
    assert.doesNotMatch(html, /Unexpected Application Error|TypeError|stack trace/)
  }
})

test('sidebar preserves distinct animated icons and the Lucide fallbacks for System and Logs', () => {
  const { getSidebarNavigation, createElement, renderToStaticMarkup } = workspace()
  for (const role of Object.keys(access)) {
    const { standalone, groups } = getSidebarNavigation(role)
    const names = new Set()
    for (const { label, icon } of [...standalone, ...groups, ...groups.flatMap(({ items }) => items)]) {
      const html = renderToStaticMarkup(createElement(icon, { size: 16, 'aria-hidden': true }))
      const name = html.match(/data-jiggicon="([^"]+)"/)?.[1]
      if (label === 'System' || label === 'Logs') {
        assert.equal(name, undefined)
        assert.match(html, /aria-hidden="true"/)
        assert.match(html, label === 'System' ? /lucide-shield-check/ : /lucide-clipboard-list/)
        continue
      }
      assert.ok(name, `${role} / ${label} has a Jiggicon`)
      assert.ok(!names.has(name), `${role} / ${label} repeats ${name}`)
      assert.match(html, /aria-hidden="true"/)
      names.add(name)
    }
  }
})

test('session restoration and the profile trigger accept the current user contract without privileges', async () => {
  const user = {
    id: 7, name: 'Restored Manager', email: 'manager@example.test',
    role: 'manager', sex: 'female', station: { id: 2, name: 'Main Station' }
  }
  const { fetchCurrentUser, SidebarProfileMenu, createElement, renderToStaticMarkup } = workspace({
    window: { setTimeout, clearTimeout, localStorage: { getItem: () => 'restored-session' } },
    AbortController,
    fetch: async () => ({ ok: true, status: 200, text: async () => JSON.stringify({ user }) })
  })
  const restored = await fetchCurrentUser()
  assert.equal('privileges' in restored, false)
  const profile = renderToStaticMarkup(createElement(SidebarProfileMenu, {
    user: restored, logout: async () => {}, updateProfile: async () => {}
  }))
  assert.match(profile, /Restored Manager/)
  assert.doesNotMatch(profile, /Privileges/)
})

test('notification response validation distinguishes missing, invalid and empty lists', async () => {
  const meta = { current_page: 1, last_page: 1, total: 0 }
  let body = { meta, unread: 0 }
  let code = 200
  const { loadNotifications } = workspace({
    window: { setTimeout, clearTimeout, localStorage: { getItem: () => 'lab-session' } },
    AbortController,
    fetch: async () => ({ ok: code === 200, status: code, text: async () => JSON.stringify(body) })
  })

  await assert.rejects(loadNotifications(1), { kind: 'invalid' })
  body = { meta, unread: 0, data: {} }
  await assert.rejects(loadNotifications(1), { kind: 'invalid' })
  body = { meta, unread: 0, data: [null] }
  await assert.rejects(loadNotifications(1), { kind: 'invalid' })
  body = { meta, unread: 0, data: [] }
  assert.equal((await loadNotifications(1)).notifications.length, 0)
  body = { meta: { ...meta, total: 1 }, unread: 1, data: [{
    id: 1, type: 'production', title: 'Submitted', message: 'Batch is ready',
    created_at: '2026-12-15T08:00:00Z'
  }] }
  const populated = await loadNotifications(1)
  assert.equal(populated.unread, 1)
  assert.equal(populated.notifications[0].title, 'Submitted')
  assert.equal(populated.notifications[0].production_status, null)
  assert.equal(populated.notifications[0].read_at, null)
  code = 503
  await assert.rejects(loadNotifications(1), { status: 503 })
})

test('a late notification read from the previous session does not refresh a new account', async () => {
  let token = 'previous-session'
  const events = []
  let finish
  const { markNotificationRead } = workspace({
    window: { setTimeout, clearTimeout, localStorage: { getItem: () => token }, dispatchEvent: (event) => events.push(event.type) },
    AbortController, Event,
    fetch: () => new Promise((resolve) => { finish = resolve })
  })
  const stale = markNotificationRead(1)
  token = 'new-session'
  finish({ ok: true, status: 200, text: async () => '{}' })
  await stale
  assert.equal(events.length, 0)
  const current = markNotificationRead(2)
  finish({ ok: true, status: 200, text: async () => '{}' })
  await current
  assert.deepEqual(events, ['notifications-read'])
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

test('Audit Logs list and Excel use identical filters but only the list sends pagination', async () => {
  const calls = []
  const { loadAuditLogs, exportAuditLogs } = workspace({
    window: { setTimeout, clearTimeout, localStorage: { getItem: () => 'audit-session' } },
    URLSearchParams,
    AbortController,
    fetch: async (url, options) => {
      calls.push([new URL(url), options])
      return url.includes('/export')
        ? { ok: false, status: 422, json: async () => ({ errors: { from: ['Narrow the filters.'] } }) }
        : { ok: true, status: 200, text: async () => '{"data":[]}' }
    }
  })
  const filters = { from: '2026-12-24', to: '2026-12-24', search: 'OR#123', category: 'Transactions',
    activity: 'POS:COMPLETED:CASH', user_id: '12', station_id: '' }
  const signal = new AbortController().signal
  await loadAuditLogs(filters, 2, 20, signal)
  await assert.rejects(exportAuditLogs(filters, signal), { status: 422, message: 'Narrow the filters.' })
  const [[list, listOptions], [excel, excelOptions]] = calls
  assert.equal(list.pathname, '/api/audit-logs')
  assert.equal(excel.pathname, '/api/audit-logs/export')
  assert.equal(list.searchParams.get('page'), '2')
  assert.equal(list.searchParams.get('per_page'), '20')
  list.searchParams.delete('page')
  list.searchParams.delete('per_page')
  assert.equal(list.search, excel.search)
  assert.equal(excel.searchParams.has('station_id'), false)
  assert.equal(listOptions.headers.Authorization, 'Bearer audit-session')
  assert.equal(excelOptions.headers.Authorization, 'Bearer audit-session')
  assert.equal(excelOptions.signal, signal)
})

test('Audit Logs detail uses historical Manila time and allowlisted before and after values', () => {
  const { AuditLogDetailsDialog, createElement, renderToStaticMarkup } = workspace()
  const record = {
    id: 1, dateTime: '2026-12-23T16:15:00Z', employee: 'Historical Costing', role: 'Costing',
    station: 'Historical Station', category: 'Operations', activity: 'Price Updated',
    reference: 'LAB-RICE', summary: '₱50.00 → ₱60.00', metadata: { password: 'never-render' },
    fields: [{ label: 'Selling Price', before: '50.00', after: '60.00', money: true }], context: [], items: []
  }
  const html = renderToStaticMarkup(createElement(AuditLogDetailsDialog, { open: true, record, onClose: () => {} }))
  assert.match(html, /role="dialog"/)
  assert.match(html, /Dec 24, 2026/)
  assert.match(html, /Previous Value/)
  assert.match(html, /₱50\.00/)
  assert.match(html, /₱60\.00/)
  assert.doesNotMatch(html, /never-render|<dt>(Employee|Category|Activity)<\/dt>|Historical Costing|Price Updated/)
  assert.match(renderToStaticMarkup(createElement(AuditLogDetailsDialog, { open: true, onClose: () => {} })), /Loading details/)
  assert.match(renderToStaticMarkup(createElement(AuditLogDetailsDialog, { open: true, error: 'Unable to connect', onClose: () => {} })), /Unable to connect/)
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
