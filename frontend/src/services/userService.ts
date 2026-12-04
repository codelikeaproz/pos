import type { Employee, EmployeeInput, EmployeeList, EmployeeOptions } from '../types/user'
import { apiRequest } from './apiClient'

type PaginatedUsersResponse = {
  data: Employee[]
  protected_admin_id: number | null
  meta: {
    current_page: number
    last_page: number
    total: number
  }
}

type UserResponse = {
  message: string
  user: Employee
}

export async function loadEmployees(
  search: string,
  page: number,
  perPage: number,
  signal?: AbortSignal, statusSort: '' | 'asc' | 'desc' = ''
): Promise<EmployeeList> {
  const params = new URLSearchParams({ page: String(page), per_page: String(perPage) })
  if (statusSort) params.set('status_sort', statusSort)
  if (search.trim()) {
    params.set('search', search.trim())
  }

  const response = await apiRequest<PaginatedUsersResponse>(
    `/api/users?${params.toString()}`,
    { signal }
  )

  return {
    employees: response.data,
    currentPage: response.meta.current_page,
    lastPage: response.meta.last_page,
    total: response.meta.total,
    protectedAdminId: response.protected_admin_id
  }
}

export function createEmployee(input: EmployeeInput): Promise<UserResponse> {
  return apiRequest<UserResponse>('/api/users', {
    method: 'POST',
    body: input
  })
}

export function updateEmployee(
  employeeId: number,
  input: EmployeeInput
): Promise<UserResponse> {
  return apiRequest<UserResponse>(`/api/users/${employeeId}`, {
    method: 'PUT',
    body: input
  })
}

export function updateEmployeeStatus(employeeId: number, isActive: boolean): Promise<UserResponse> {
  return apiRequest<UserResponse>(`/api/users/${employeeId}/status`, {
    method: 'PATCH',
    body: { is_active: isActive }
  })
}

export function loadEmployeeOptions(): Promise<EmployeeOptions> {
  return apiRequest('/api/employee-options')
}
