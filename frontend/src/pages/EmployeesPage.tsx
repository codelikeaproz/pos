import { useCallback, useEffect, useState } from 'react'
import { type StatusSort } from '../components/ui/StatusSortHeader'
import { Alert } from '../components/feedback/Alert'
import { LoadingState } from '../components/feedback/LoadingState'
import { Modal } from '../components/feedback/Modal'
import { useToast } from '../components/feedback/Toast'
import { Button } from '../components/ui/Button'
import { SearchField } from '../components/ui/SearchField'
import { Pagination, type AdminPageSize } from '../components/ui/Pagination'
import {
  EmployeeForm,
  type EmployeeFieldErrors
} from '../features/employees/EmployeeForm'
import { EmployeeTable } from '../features/employees/EmployeeTable'
import { useAuth } from '../features/auth/AuthContext'
import { AppIcons, iconSize, iconStroke } from '../lib/icons'
import { ApiError, getUserFacingApiMessage } from '../services/apiClient'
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
const EMPTY_OPTIONS: EmployeeOptions = { stations: [] }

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
  const [pageSize, setPageSize] = useState<AdminPageSize>(10)
  const [loading, setLoading] = useState(true)
  const [pageError, setPageError] = useState<string | null>(null)
  const [formDialog, setFormDialog] = useState<FormDialog | null>(null)
  const [statusTarget, setStatusTarget] = useState<Employee | null>(null)
  const [submitting, setSubmitting] = useState(false)
  const [formError, setFormError] = useState<string | null>(null)
  const [fieldErrors, setFieldErrors] = useState<EmployeeFieldErrors>({})
  const [options, setOptions] = useState<EmployeeOptions>(EMPTY_OPTIONS)

  useEffect(() => {
    loadEmployeeOptions().then(setOptions).catch((error) => setPageError(getUserFacingApiMessage(error)))
  }, [])

  const refreshEmployees = useCallback(
    async (signal?: AbortSignal) => {
      setLoading(true)
      setPageError(null)

      try {
        const result = await loadEmployees(search, page, pageSize, signal, statusSort)
        setEmployeeList(result)
      } catch (error) {
        if (!signal?.aborted) {
          setPageError(getUserFacingApiMessage(error))
        }
      } finally {
        if (!signal?.aborted) {
          setLoading(false)
        }
      }
    },
    [page, pageSize, search, statusSort]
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
    if (!formDialog) {
      return
    }

    setSubmitting(true)
    setFieldErrors({})
    setFormError(null)

    try {
      const response =
        formDialog.mode === 'create'
          ? await createEmployee(input)
          : await updateEmployee(formDialog.employee.id, input)

      if (
        formDialog.mode === 'edit' &&
        formDialog.employee.id === currentUser?.id
      ) {
        await refreshCurrentUser()
      }

      setFormDialog(null)
      showToast(response.message)
      await refreshEmployees()
    } catch (error) {
      setFieldErrors(fieldErrorsFrom(error))
      setFormError(getUserFacingApiMessage(error))
    } finally {
      setSubmitting(false)
    }
  }

  async function handleStatusChange(): Promise<void> {
    if (!statusTarget) {
      return
    }

    setSubmitting(true)
    setFormError(null)

    try {
      const response = await updateEmployeeStatus(statusTarget.id, !statusTarget.is_active)
      setStatusTarget(null)
      showToast(response.message)
      await refreshEmployees()
    } catch (error) {
      setFormError(getUserFacingApiMessage(error))
    } finally {
      setSubmitting(false)
    }
  }

  const editingEmployee =
    formDialog?.mode === 'edit' ? formDialog.employee : undefined
  const formId = editingEmployee ? `edit-employee-${editingEmployee.id}` : 'add-employee'

  return (
    <section className="page employee-page">
      <header className="page__header employee-page__header">
        <div>
          <h1 className="page__title">{managerMode ? 'Cashier Management' : 'User Management'}</h1>
          <p className="page__description">
            {managerMode ? `Manage Cashier accounts assigned to ${currentUser.station?.name ?? 'your Station'}.` : 'Manage the users who can access the POS.'}
          </p>
        </div>
        <Button
          onClick={openCreateDialog}
          icon={<AppIcons.add size={iconSize} strokeWidth={iconStroke} />}
        >
          {managerMode ? 'Add Cashier' : 'Add Employee'}
        </Button>
      </header>

      <SearchField value={searchInput} onChange={setSearchInput} onClear={() => { setSearchInput(''); setSearch(''); setPage(1) }} placeholder={`Search ${managerMode ? 'Cashiers' : 'users'} by name or email...`} label={`Search ${managerMode ? 'Cashiers' : 'users'} by name or email`} />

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
            {employeeList.total} {managerMode ? 'Cashier' : 'user'}{employeeList.total === 1 ? '' : 's'}
          </div>
          <EmployeeTable
            statusSort={statusSort}
            onStatusSortChange={(value) => { setStatusSort(value); setPage(1) }}
            employees={employeeList.employees}
            currentUserId={currentUser?.id ?? 0}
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
        title={editingEmployee ? `Edit ${managerMode ? 'Cashier' : 'User'}` : `Add ${managerMode ? 'Cashier' : 'User'}`}
        onClose={closeFormDialog}
        actions={
            <Button
              type="submit"
              form={formId}
              disabled={submitting}
              icon={<AppIcons.save size={iconSize} strokeWidth={iconStroke} />}
            >
              {submitting ? 'Saving…' : `Save ${managerMode ? 'Cashier' : 'User'}`}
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
        title={`${statusTarget?.is_active ? 'Deactivate' : 'Reactivate'} ${managerMode ? 'Cashier' : 'User'}?`}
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
              {submitting ? 'Saving…' : `${statusTarget?.is_active ? 'Deactivate' : 'Reactivate'} ${managerMode ? 'Cashier' : 'User'}`}
            </Button>
        }
      >
        {formError ? (
          <Alert tone="error" title={`${managerMode ? 'Cashier' : 'User'} status could not be changed`}>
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
