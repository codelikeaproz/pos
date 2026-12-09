import type { UserRole, UserSex } from './auth'

export type Employee = {
  id: number
  name: string
  email: string
  sex: UserSex
  role: UserRole
  is_active: boolean
  station: { id: number; name: string } | null
}

export type EmployeeInput = {
  name: string
  email: string
  password?: string
  password_confirmation?: string
  sex: UserSex
  role: UserRole
  station_id: number | null
}

export type EmployeeOptions = { stations: { id: number; name: string }[]; roles: UserRole[] }

export type EmployeeList = {
  employees: Employee[]
  currentPage: number
  lastPage: number
  total: number
  protectedAdminId: number | null
}
