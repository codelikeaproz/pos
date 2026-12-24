import { getAuthToken, invalidateAuthSession } from './authToken'

export type ApiErrorKind = 'network' | 'http' | 'invalid' | 'timeout'

export class ApiError extends Error {
  readonly kind: ApiErrorKind
  readonly status: number | null
  readonly errors: Record<string, string[]>
  readonly currentPrices: Array<{ itemId: number; price: string }>
  readonly currentStock: Array<{ itemId: number; available: string }>

  constructor(
    kind: ApiErrorKind,
    message: string,
    status: number | null = null,
    errors: Record<string, string[]> = {},
    currentPrices: Array<{ itemId: number; price: string }> = [],
    currentStock: Array<{ itemId: number; available: string }> = []
  ) {
    super(message)
    this.name = 'ApiError'
    this.kind = kind
    this.status = status
    this.errors = errors
    this.currentPrices = currentPrices
    this.currentStock = currentStock
  }
}

const DEFAULT_TIMEOUT_MS = 10_000

function getApiBaseUrl(): string {
  const baseUrl = import.meta.env.VITE_API_BASE_URL?.trim()

  if (!baseUrl) {
    throw new ApiError(
      'invalid',
      'API base URL is not configured. Set VITE_API_BASE_URL.'
    )
  }

  return baseUrl.replace(/\/+$/, '')
}

function messageForHttpStatus(status: number, data: unknown): string {
  if (status === 422) {
    if (data && typeof data === 'object' && 'errors' in data) {
      const errors = (data as { errors?: Record<string, unknown> }).errors

      if (errors) {
        for (const fieldErrors of Object.values(errors)) {
          if (Array.isArray(fieldErrors)) {
            const firstMessage = fieldErrors.find(
              (message): message is string => typeof message === 'string'
            )

            if (firstMessage) {
              return firstMessage
            }
          }

          if (typeof fieldErrors === 'string') {
            return fieldErrors
          }
        }
      }
    }

    return 'The submitted information is invalid.'
  }

  if (status === 401) {
    return 'Unauthenticated.'
  }

  if (status === 403) {
    return 'You do not have permission to perform this action.'
  }

  if (status === 404) {
    return 'Requested API endpoint was not found.'
  }

  if (status === 429) {
    return 'Too many attempts. Please wait and try again.'
  }

  if (
    data &&
    typeof data === 'object' &&
    'message' in data &&
    typeof data.message === 'string'
  ) {
    return data.message
  }

  if (status >= 500) {
    return 'The backend encountered an unexpected error.'
  }

  return 'Unable to complete the request.'
}

function validationErrorsFrom(data: unknown): Record<string, string[]> {
  if (!data || typeof data !== 'object' || !('errors' in data)) {
    return {}
  }

  const errors = data.errors
  if (!errors || typeof errors !== 'object' || Array.isArray(errors)) {
    return {}
  }

  return Object.fromEntries(
    Object.entries(errors).flatMap(([field, messages]) => {
      if (!Array.isArray(messages)) {
        return []
      }

      const strings = messages.filter(
        (message): message is string => typeof message === 'string'
      )

      return strings.length > 0 ? [[field, strings]] : []
    })
  )
}

function currentPricesFrom(data: unknown): Array<{ itemId: number; price: string }> {
  if (!data || typeof data !== 'object' || !('currentPrices' in data) || !Array.isArray(data.currentPrices)) return []
  return data.currentPrices.filter((entry): entry is { itemId: number; price: string } =>
    entry !== null && typeof entry === 'object' &&
    'itemId' in entry && typeof entry.itemId === 'number' &&
    'price' in entry && typeof entry.price === 'string'
  )
}

function currentStockFrom(data: unknown): Array<{ itemId: number; available: string }> {
  if (!data || typeof data !== 'object' || !('currentStock' in data) || !Array.isArray(data.currentStock)) return []
  return data.currentStock.filter((entry): entry is { itemId: number; available: string } =>
    entry !== null && typeof entry === 'object' &&
    'itemId' in entry && typeof entry.itemId === 'number' &&
    'available' in entry && typeof entry.available === 'string'
  )
}

export type ApiRequestOptions = {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
  body?: unknown
  signal?: AbortSignal
  timeoutMs?: number
  /** When false, do not send Authorization (e.g. login). Default true. */
  auth?: boolean
  /** When false, a 401 does not broadcast session invalidation. Default true. */
  invalidateSessionOnUnauthorized?: boolean
}

export async function apiRequest<T>(
  path: string,
  options: ApiRequestOptions = {}
): Promise<T> {
  const {
    method = 'GET',
    body,
    signal,
    timeoutMs = DEFAULT_TIMEOUT_MS,
    auth = true,
    invalidateSessionOnUnauthorized = true
  } = options
  const url = `${getApiBaseUrl()}${path.startsWith('/') ? path : `/${path}`}`

  const headers: Record<string, string> = {
    Accept: 'application/json'
  }

  if (body !== undefined) {
    headers['Content-Type'] = 'application/json'
  }

  const token = auth ? getAuthToken() : null
  if (token) {
    headers.Authorization = `Bearer ${token}`
  }

  const controller = new AbortController()
  const timeoutId = window.setTimeout(() => controller.abort(), timeoutMs)

  const onAbort = (): void => {
    controller.abort()
  }

  if (signal) {
    if (signal.aborted) {
      controller.abort()
    } else {
      signal.addEventListener('abort', onAbort, { once: true })
    }
  }

  try {
    const response = await fetch(url, {
      method,
      headers,
      body: body === undefined ? undefined : JSON.stringify(body),
      signal: controller.signal
    })

    let data: unknown = null
    const text = await response.text()

    if (text) {
      try {
        data = JSON.parse(text) as unknown
      } catch {
        throw new ApiError(
          'invalid',
          'Unexpected response from the backend.',
          response.status
        )
      }
    }

    if (!response.ok) {
      if (
        response.status === 401 &&
        token &&
        invalidateSessionOnUnauthorized &&
        getAuthToken() === token
      ) {
        invalidateAuthSession()
      }

      throw new ApiError(
        'http',
        messageForHttpStatus(response.status, data),
        response.status,
        validationErrorsFrom(data),
        currentPricesFrom(data),
        currentStockFrom(data)
      )
    }

    return data as T
  } catch (error) {
    if (error instanceof ApiError) {
      throw error
    }

    if (error instanceof DOMException && error.name === 'AbortError') {
      if (signal?.aborted) {
        throw new ApiError('network', 'Unable to reach Laravel backend.')
      }

      throw new ApiError('timeout', 'Unable to reach Laravel backend.')
    }

    throw new ApiError('network', 'Unable to reach Laravel backend.')
  } finally {
    window.clearTimeout(timeoutId)
    signal?.removeEventListener('abort', onAbort)
  }
}

export async function downloadApiFile(path: string, signal?: AbortSignal): Promise<void> {
  const headers: Record<string, string> = { Accept: 'application/json, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }
  const token = getAuthToken()
  if (token) headers.Authorization = `Bearer ${token}`
  const response = await fetch(`${getApiBaseUrl()}${path.startsWith('/') ? path : `/${path}`}`, { headers, signal })
  if (signal?.aborted || getAuthToken() !== token) return
  if (!response.ok) {
    let data: unknown = null
    try { data = await response.json() } catch { /* Laravel may return an empty error body. */ }
    if (response.status === 401 && token && getAuthToken() === token) invalidateAuthSession()
    throw new ApiError('http', messageForHttpStatus(response.status, data), response.status, validationErrorsFrom(data))
  }
  if (!response.headers.get('content-type')?.includes('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')) {
    throw new ApiError('invalid', 'The backend returned an invalid Excel export.', response.status)
  }
  const disposition = response.headers.get('content-disposition') ?? ''
  const filename = disposition.match(/filename="?([^";]+)"?/i)?.[1] ?? 'report.xlsx'
  const blob = await response.blob()
  if (signal?.aborted || getAuthToken() !== token) return
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = filename
  document.body.appendChild(link)
  link.click()
  link.remove()
  window.setTimeout(() => URL.revokeObjectURL(url), 0)
}

export function getUserFacingApiMessage(error: unknown): string {
  if (error instanceof ApiError) {
    if (error.kind === 'network' || error.kind === 'timeout') {
      return 'Unable to connect'
    }

    return error.message
  }

  return 'Unable to connect'
}
