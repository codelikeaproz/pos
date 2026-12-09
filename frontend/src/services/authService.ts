import { apiRequest, ApiError } from './apiClient'
import { clearAuthToken, setAuthToken } from './authToken'
import type {
  CurrentUser,
  CurrentUserResponse,
  LoginResponse,
  ProfileInput
} from '../types/auth'
import { userRoles } from '../types/auth'

function isCurrentUser(value: unknown): value is CurrentUser {
  if (!value || typeof value !== 'object') {
    return false
  }

  const record = value as Record<string, unknown>
  const station = record.station
  const hasValidStation = station === null || (
    typeof station === 'object' &&
    station !== null &&
    typeof (station as Record<string, unknown>).id === 'number' &&
    typeof (station as Record<string, unknown>).name === 'string'
  )

  return (
    typeof record.id === 'number' &&
    typeof record.name === 'string' &&
    typeof record.email === 'string' &&
    (record.sex === 'male' || record.sex === 'female') &&
    userRoles.some((role) => role === record.role) &&
    hasValidStation
  )
}

export async function login(
  email: string,
  password: string
): Promise<LoginResponse> {
  const data = await apiRequest<LoginResponse>('/api/login', {
    method: 'POST',
    body: { email, password },
    auth: false
  })

  if (!data?.token || !isCurrentUser(data.user)) {
    throw new ApiError('invalid', 'Unexpected response from the backend.')
  }

  setAuthToken(data.token)
  return data
}

export async function fetchCurrentUser(
  signal?: AbortSignal
): Promise<CurrentUser> {
  const data = await apiRequest<CurrentUserResponse>('/api/current-user', {
    method: 'GET',
    signal
  })

  if (!isCurrentUser(data?.user)) {
    throw new ApiError('invalid', 'Unexpected response from the backend.')
  }

  return data.user
}

export async function updateProfile(input: ProfileInput): Promise<CurrentUser> {
  const data = await apiRequest<CurrentUserResponse>('/api/current-user', {
    method: 'PATCH',
    body: input
  })

  if (!isCurrentUser(data?.user)) {
    throw new ApiError('invalid', 'Unexpected response from the backend.')
  }

  return data.user
}

export async function logout(): Promise<void> {
  // apiRequest captures the token for server revocation before local sign-out.
  const request = apiRequest<{ message?: string }>('/api/logout', {
    method: 'POST',
    invalidateSessionOnUnauthorized: false
  })
  clearAuthToken()

  try {
    await request
  } catch (error) {
    if (!(error instanceof ApiError && error.status === 401)) {
      throw error
    }
  }
}

export function extractLoginErrorMessage(error: unknown): string {
  if (error instanceof ApiError) {
    if (error.kind === 'network' || error.kind === 'timeout') {
      return 'Unable to connect to the server.'
    }

    if (error.status === 422) {
      return 'Invalid credentials.'
    }

    if (error.status === 401) {
      return 'Invalid credentials.'
    }

    if (error.status !== null && error.status >= 500) {
      return 'The backend encountered an unexpected error.'
    }

    return error.message || 'Unable to sign in.'
  }

  return 'Unable to sign in.'
}
