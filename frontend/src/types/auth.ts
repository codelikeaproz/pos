export const userRoles = ['admin', 'manager', 'cashier', 'accounting', 'production', 'costing'] as const
export type UserRole = typeof userRoles[number]
export type UserSex = 'male' | 'female'

export type CurrentUser = {
  id: number
  name: string
  email: string
  sex: UserSex
  role: UserRole
  station: { id: number; name: string } | null
}

export type AuthStatus = 'unauthenticated' | 'authenticating' | 'authenticated'

export type LoginResponse = {
  message: string
  user: CurrentUser
  token: string
}

export type CurrentUserResponse = {
  user: CurrentUser
}

export type ProfileInput = Pick<CurrentUser, 'name' | 'email' | 'sex'> & {
  password?: string
  password_confirmation?: string
}

export function roleLabel(role: UserRole): string {
  return role === 'admin' ? 'Admin' : role === 'manager' ? 'Manager' : role === 'accounting' ? 'Accounting' : role === 'production' ? 'Production' : role === 'costing' ? 'Costing' : 'Cashier'
}

export function homePathForRole(role: UserRole): string {
  return role === 'admin' || role === 'manager' ? '/dashboard' : role === 'accounting' ? '/accounting-dashboard' : role === 'production' ? '/item-deliveries' : role === 'costing' ? '/role-home' : '/cashier-home'
}
