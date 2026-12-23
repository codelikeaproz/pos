const { spawnSync } = require('node:child_process')
const { existsSync } = require('node:fs')
const { dirname, join, resolve } = require('node:path')
const iconNames = require('../src/lib/sidebarIconNames.json')

const frontend = resolve(__dirname, '..')
const output = 'src/components/jiggicons/local'
const names = [...new Set(Object.values(iconNames))]
const cli = join(dirname(require.resolve('jiggicons/package.json')), 'bin', 'jiggicons.js')

const result = spawnSync(process.execPath, [cli, 'add', ...names, '--dir', output, '--variants', 'outline'], {
  cwd: frontend,
  stdio: 'inherit'
})
if (result.error) throw result.error
if (result.status !== 0) process.exit(result.status ?? 1)

const missing = names.filter((name) => !existsSync(join(frontend, output, name + '.ts')))
if (missing.length) {
  console.error('Missing sidebar icons: ' + missing.join(', ') + '. Run npx jiggicons login on this machine, then retry.')
  process.exit(1)
}

console.log('All ' + names.length + ' licensed sidebar icons are available locally.')
