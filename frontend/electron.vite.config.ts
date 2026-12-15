import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { defineConfig, externalizeDepsPlugin } from 'electron-vite'
import react from '@vitejs/plugin-react'
import { loadEnv, type Plugin } from 'vite'

function apiConnectionPolicy(): Plugin {
  let apiOrigin = ''

  return {
    name: 'pos-api-connection-policy',
    configResolved(config) {
      const baseUrl = config.env.VITE_API_BASE_URL?.trim()
      if (!baseUrl) return

      const url = new URL(baseUrl)
      if (!['http:', 'https:'].includes(url.protocol) || !/^[a-z0-9.:[\]-]+$/i.test(url.hostname) || url.username || url.password) {
        throw new Error('VITE_API_BASE_URL must be an HTTP(S) URL without credentials.')
      }
      apiOrigin = url.origin
    },
    transformIndexHtml(html) {
      return apiOrigin ? html.replace("connect-src 'self'", `connect-src 'self' ${apiOrigin}`) : html
    }
  }
}

export default defineConfig(({ mode }) => ({
  main: {
    define: {
      CREDIT_REPORT_API_BASE: JSON.stringify(loadEnv(mode, process.cwd()).VITE_API_BASE_URL ?? ''),
      CMU_REPORT_LOGO: JSON.stringify(`data:image/png;base64,${readFileSync(resolve(__dirname, 'public/cmulogo.png')).toString('base64')}`)
    },
    plugins: [externalizeDepsPlugin()],
    build: {
      rollupOptions: {
        input: {
          index: resolve(__dirname, 'electron/main.ts')
        }
      }
    }
  },
  preload: {
    plugins: [externalizeDepsPlugin()],
    build: {
      rollupOptions: {
        input: {
          index: resolve(__dirname, 'electron/preload.ts')
        }
      }
    }
  },
  renderer: {
    root: '.',
    build: {
      rollupOptions: {
        input: {
          index: resolve(__dirname, 'index.html')
        }
      }
    },
    resolve: {
      alias: {
        '@renderer': resolve('src')
      }
    },
    plugins: [react(), apiConnectionPolicy()]
  }
}))
