import { useCallback, useEffect, useState } from 'react'
import { type StatusSort } from '../components/ui/StatusSortHeader'
import { Alert } from '../components/feedback/Alert'
import { LoadingState } from '../components/feedback/LoadingState'
import { Modal } from '../components/feedback/Modal'
import { useToast } from '../components/feedback/Toast'
import { Button } from '../components/ui/Button'
import { SearchField } from '../components/ui/SearchField'
import { Label } from '../components/ui/Label'
import { Select } from '../components/ui/Select'
import { Pagination, type AdminPageSize } from '../components/ui/Pagination'
import {
  EmployeeForm,
  type EmployeeFieldErrors
} from '../features/employees/EmployeeForm'
import { EmployeeTable } from '../features/employees/EmployeeTable'
import { useAuth } from '../features/auth/AuthContext'
import { AppIcons, iconSize, iconStroke } from '../lib/uiIcons'
import { ApiError, getUserFacingApiMessage } from '../services/apiClient'
import { getAuthToken } from '../services/authToken'
import { roleLabel, type UserRole } from '../types/auth'
import {
  createEmployee,
  loadEmployees,
  loadEmployeeOptions,
  updateEmployee,
  updateEmployeeStatus
} from '../services/userService'
import type { Employee, EmployeeInput, EmployeeList, EmployeeOptions } from '../types/user'
import './employees-page.css'

type FormDialog = { mode: 'create' } | { mode: 'edit'; employee: Employee }

const EMPTY_LIST: EmployeeList = {
  employees: [],
  currentPage: 1,
  lastPage: 1,
  total: 0,
  protectedAdminId: null
}
const EMPTY_OPTIONS: EmployeeOptions = { stations: [], roles: [] }

function fieldErrorsFrom(error: unknown): EmployeeFieldErrors {
  if (!(error instanceof ApiError)) {
    return {}
  }

  return {
    name: error.errors.name?.[0],
    email: error.errors.email?.[0],
    password: error.errors.password?.[0],
    sex: error.errors.sex?.[0],
    role: error.errors.role?.[0],
    station_id: error.errors.station_id?.[0]
  }
}

export function EmployeesPage() {
  const { currentUser, refreshCurrentUser } = useAuth()
  const managerMode = currentUser?.role === 'manager'
  const { showToast } = useToast()
  const [employeeList, setEmployeeList] = useState<EmployeeList>(EMPTY_LIST)
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [statusSort, setStatusSort] = useState<StatusSort>('')
  const [roleFilter, setRoleFilter] = useState<UserRole | ''>('')
  const [statusFilter, setStatusFilter] = useState<'' | 'active' | 'inactive'>('')
  const [pageSize, setPageSize] = useState<AdminPageSize>(10)
  const [loading, setLoading] = useState(true)
  const [pageError, setPageError] = useState<string | null>(null)
  const [formDialog, setFormDialog] = useState<FormDialog | null>(null)
  const [statusTarget, setStatusTarget] = useState<Employee | null>(null)
  const [submitting, setSubmitting] = useState(false)
  const [formError, setFormError] = useState<string | null>(null)
  const [fieldErrors, setFieldErrors] = useState<EmployeeFieldErrors>({})
  const [options, setOptions] = useState<EmployeeOptions>(EMPTY_OPTIONS)
  const [optionsError, setOptionsError] = useState<string | null>(null)

  const refreshOptions = useCallback(async (signal?: AbortSignal) => {
    const token = getAuthToken()
    setOptionsError(null)
    try {
      const result = await loadEmployeeOptions(signal)
      if (!signal?.aborted && token === getAuthToken()) setOptions({ ...result, roles: result.roles ?? [] })
    } catch (error) {
      if (!signal?.aborted && token === getAuthToken()) setOptionsError(getUserFacingApiMessage(error))
    }
  }, [])
  useEffect(() => {
    const controller = new AbortController()
    void refreshOptions(controller.signal)
    return () => controller.abort()
  }, [refreshOptions])

  const refreshEmployees = useCallback(
    async (signal?: AbortSignal) => {
      const token = getAuthToken()
      setLoading(true)
      setPageError(null)

      try {
        const result = await loadEmployees(search, page, pageSize, signal, statusSort, roleFilter, statusFilter)
        if (!signal?.aborted && token === getAuthToken()) {
          if (page > result.lastPage) setPage(result.lastPage)
          else setEmployeeList(result)
        }
      } catch (error) {
        if (!signal?.aborted && token === getAuthToken()) {
          setPageError(getUserFacingApiMessage(error))
        }
      } finally {
        if (!signal?.aborted && token === getAuthToken()) {
          setLoading(false)
        }
      }
    },
    [page, pageSize, search, statusSort, roleFilter, statusFilter]
  )

  useEffect(() => {
    const timeoutId = window.setTimeout(() => {
      setPage(1)
      setSearch(searchInput.trim())
    }, 350)

    return () => window.clearTimeout(timeoutId)
  }, [searchInput])

  useEffect(() => {
    const controller = new AbortController()
    void refreshEmployees(controller.signal)
    return () => controller.abort()
  }, [refreshEmployees])

  function openCreateDialog(): void {
    setFieldErrors({})
    setFormError(null)
    setFormDialog({ mode: 'create' })
  }

  function openEditDialog(employee: Employee): void {
    setFieldErrors({})
    setFormError(null)
    setFormDialog({ mode: 'edit', employee })
  }

  function closeFormDialog(): void {
    if (!submitting) {
      setFormDialog(null)
      setFieldErrors({})
      setFormError(null)
    }
  }

  async function handleSave(input: EmployeeInput): Promise<void> {
    if (!formDialog || submitting) {
      return
    }

    const token = getAuthToken()
    setSubmitting(true)
    setFieldErrors({})
    setFormError(null)

    try {
      const response =
        formDialog.mode === 'create'
          ? await createEmployee(input)
          : await updateEmployee(formDialog.employee.id, input)

      if (token !== getAuthToken()) return
      if (
        formDialog.mode === 'edit' &&
        formDialog.employee.id === currentUser?.id
      ) {
        await refreshCurrentUser()
      }

      if (token !== getAuthToken()) return
      setFormDialog(null)
      showToast(response.message)
      await refreshEmployees()
    } catch (error) {
      if (token !== getAuthToken()) return
      setFieldErrors(fieldErrorsFrom(error))
      setFormError(getUserFacingApiMessage(error))
    } finally {
      if (token === getAuthToken()) setSubmitting(false)
    }
  }

  async function handleStatusChange(): Promise<void> {
    if (!statusTarget || submitting) {
      return
    }

    const token = getAuthToken()
    setSubmitting(true)
    setFormError(null)

    try {
      const response = await updateEmployeeStatus(statusTarget.id, !statusTarget.is_active)
      if (token !== getAuthToken()) return
      setStatusTarget(null)
      showToast(response.message)
      await refreshEmployees()
    } catch (error) {
      if (token === getAuthToken()) setFormError(getUserFacingApiMessage(error))
    } finally {
      if (token === getAuthToken()) setSubmitting(false)
    }
  }

  const editingEmployee =
    formDialog?.mode === 'edit' ? formDialog.employee : undefined
  const formId = editingEmployee ? `edit-employee-${editingEmployee.id}` : 'add-employee'

  return (
    <section className="page employee-page">
      <header className="page__header employee-page__header">
        <div>
          <h1 className="page__title">User Management</h1>
          <p className="page__description">
            {managerMode ? `Manage employees assigned to ${currentUser.station?.name ?? 'your Station'}.` : 'Manage the users who can access the POS.'}
          </p>
        </div>
        <Button
          onClick={openCreateDialog}
          disabled={managerMode && options.roles.length === 0}
          icon={<AppIcons.add size={iconSize} strokeWidth={iconStroke} />}
        >
          {managerMode ? 'Add User' : 'Add Employee'}
        </Button>
      </header>

      <div className="page-filter-bar">
        <SearchField value={searchInput} onChange={setSearchInput} onClear={() => { setSearchInput(''); setSearch(''); setPage(1) }} placeholder="Search users by name or email..." label="Search users by name or email" />
        {managerMode ? <>
          <div>
            <Label htmlFor="employee-role-filter">Role</Label>
            <Select id="employee-role-filter" value={roleFilter} onChange={(event) => { setRoleFilter(event.target.value as UserRole | ''); setPage(1) }} options={[{ value: '', label: 'All Roles' }, ...options.roles.map((value) => ({ value, label: roleLabel(value) }))]} />
          </div>
          <div>
            <Label htmlFor="employee-status-filter">Status</Label>
            <Select id="employee-status-filter" value={statusFilter} onChange={(event) => { setStatusFilter(event.target.value as typeof statusFilter); setPage(1) }} options={[{ value: '', label: 'All Statuses' }, { value: 'active', label: 'Active' }, { value: 'inactive', label: 'Inactive' }]} />
          </div>
        </> : null}
      </div>

      {optionsError ? <Alert tone="error" title="User options could not be loaded">
        {optionsError}
        <Button variant="outline" onClick={() => void refreshOptions()}>Try Again</Button>
      </Alert> : null}

      {pageError ? (
        <Alert tone="error" title="Employees could not be loaded">
          {pageError}
          <div className="employee-page__retry">
            <Button variant="outline" onClick={() => void refreshEmployees()}>
              Try Again
            </Button>
          </div>
        </Alert>
      ) : null}

      {loading ? (
        <LoadingState label="Loading employees…" />
      ) : (
        <>
          <div className="employee-page__summary">
            {employeeList.total} user{employeeList.total === 1 ? '' : 's'}
          </div>
          <EmployeeTable
            statusSort={statusSort}
            onStatusSortChange={(value) => { setStatusSort(value); setPage(1) }}
            employees={employeeList.employees}
            currentUserId={currentUser?.id ?? 0}
            showStation={!managerMode}
            onEdit={openEditDialog}
            onStatusChange={(employee) => {
              setFormError(null)
              setStatusTarget(employee)
            }}
          />
          <Pagination currentPage={employeeList.currentPage} lastPage={employeeList.lastPage} label="Employee" onPageChange={setPage} pageSize={pageSize} onPageSizeChange={(value) => { setPageSize(value); setPage(1) }} />
        </>
      )}

      <Modal
        open={formDialog !== null}
        title={editingEmployee ? 'Edit User' : 'Add User'}
        onClose={closeFormDialog}
        actions={
            <Button
              type="submit"
              form={formId}
              disabled={submitting || (managerMode && options.roles.length === 0)}
              icon={<AppIcons.save size={iconSize} strokeWidth={iconStroke} />}
            >
              {submitting ? 'Saving…' : 'Save User'}
            </Button>
        }
      >
        {formError ? (
          <Alert tone="error" title="Employee could not be saved">
            {formError}
          </Alert>
        ) : null}
        {formDialog ? (
          <EmployeeForm
            key={formId}
            formId={formId}
            employee={editingEmployee}
            errors={fieldErrors}
            disabled={submitting}
            options={options}
            managerMode={managerMode}
            roleLocked={editingEmployee?.id === employeeList.protectedAdminId}
            onSubmit={(input) => void handleSave(input)}
          />
        ) : null}
      </Modal>

      <Modal
        open={statusTarget !== null}
        title={`${statusTarget?.is_active ? 'Deactivate' : 'Reactivate'} User?`}
        onClose={() => {
          if (!submitting) {
            setStatusTarget(null)
            setFormError(null)
          }
        }}
        actions={
            <Button
              variant={statusTarget?.is_active ? 'danger' : 'primary'}
              disabled={submitting}
              onClick={() => void handleStatusChange()}
              icon={statusTarget?.is_active ? <AppIcons.deactivate size={iconSize} strokeWidth={iconStroke} /> : <AppIcons.activate size={iconSize} strokeWidth={iconStroke} />}
            >
              {submitting ? 'Saving…' : `${statusTarget?.is_active ? 'Deactivate' : 'Reactivate'} User`}
            </Button>
        }
      >
        {formError ? (
          <Alert tone="error" title="User status could not be changed">
            {formError}
          </Alert>
        ) : null}
        <div className="employee-delete">
          <AppIcons.warning
            className="employee-delete__icon"
            size={32}
            strokeWidth={iconStroke}
            aria-hidden="true"
          />
          <div>
            <p>
              Are you sure you want to {statusTarget?.is_active ? 'deactivate' : 'reactivate'} <strong>{statusTarget?.name}</strong>?
            </p>
            <p>{statusTarget?.is_active ? 'They will be signed out and unable to log in. Historical records will remain.' : 'They will be allowed to log in again.'}</p>
          </div>
        </div>
      </Modal>
    </section>
  )
}
