import { FormEvent, useRef, useState } from 'react'
import { Input } from '../../components/ui/Input'
import { Label } from '../../components/ui/Label'
import { Select } from '../../components/ui/Select'
import { roleLabel, userRoles, type UserRole, type UserSex } from '../../types/auth'
import type { Employee, EmployeeInput, EmployeeOptions } from '../../types/user'

export type EmployeeFieldErrors = Partial<
  Record<'name' | 'email' | 'password' | 'role' | 'sex' | 'station_id', string>
>

type EmployeeFormProps = {
  formId: string
  employee?: Employee
  errors: EmployeeFieldErrors
  disabled?: boolean
  options: EmployeeOptions
  managerMode?: boolean
  roleLocked?: boolean
  onSubmit: (input: EmployeeInput) => void
}

export function EmployeeForm({
  formId,
  employee,
  errors,
  disabled = false,
  options,
  managerMode = false,
  roleLocked = false,
  onSubmit
}: EmployeeFormProps) {
  const [name, setName] = useState(employee?.name ?? '')
  const [email, setEmail] = useState(employee?.email ?? '')
  const [password, setPassword] = useState('')
  const [passwordConfirmation, setPasswordConfirmation] = useState('')
  const [confirmationError, setConfirmationError] = useState<string | null>(null)
  const confirmationRef = useRef<HTMLInputElement>(null)
  const [role, setRole] = useState<UserRole>(employee?.role ?? 'cashier')
  const [sex, setSex] = useState<UserSex>(employee?.sex ?? 'male')
  const [stationId, setStationId] = useState(employee?.station?.id ?? 0)
  const effectiveStationId = managerMode ? (options.stations[0]?.id ?? stationId) : stationId
  const stationRequired = role !== 'admin'
  const roles = managerMode ? options.roles : userRoles
  const roleChanged = Boolean(employee && !roleLocked && role !== employee.role)

  function handleSubmit(event: FormEvent<HTMLFormElement>): void {
    event.preventDefault()

    if (password !== passwordConfirmation) {
      setConfirmationError(!passwordConfirmation
        ? 'Confirm the password.'
        : 'Passwords do not match.')
      confirmationRef.current?.focus()
      return
    }

    const input: EmployeeInput = {
      name: name.trim(),
      email: email.trim(),
      role,
      sex,
      station_id: role === 'admin' ? null : effectiveStationId || null
    }

    if (password) {
      input.password = password
      input.password_confirmation = passwordConfirmation
    }

    onSubmit(input)
  }

  return (
    <form id={formId} className="employee-form" onSubmit={handleSubmit}>
      <div className="employee-form__field">
        <Label htmlFor={`${formId}-name`} required>
          Name
        </Label>
        <Input
          id={`${formId}-name`}
          value={name}
          onChange={(event) => setName(event.target.value)}
          autoComplete="name"
          maxLength={255}
          required
          disabled={disabled}
          error={Boolean(errors.name)}
          aria-describedby={errors.name ? `${formId}-name-error` : undefined}
        />
        {errors.name ? (
          <span id={`${formId}-name-error`} className="page__field-error">
            {errors.name}
          </span>
        ) : null}
      </div>

      <div className="employee-form__field">
        <Label htmlFor={`${formId}-email`} required>
          Email
        </Label>
        <Input
          id={`${formId}-email`}
          type="email"
          value={email}
          onChange={(event) => setEmail(event.target.value)}
          autoComplete="email"
          maxLength={255}
          required
          disabled={disabled}
          error={Boolean(errors.email)}
          aria-describedby={errors.email ? `${formId}-email-error` : undefined}
        />
        {errors.email ? (
          <span id={`${formId}-email-error`} className="page__field-error">
            {errors.email}
          </span>
        ) : null}
      </div>

      <div className="employee-form__field">
        <Label htmlFor={`${formId}-password`} required={!employee}>
          {employee ? 'New Password (optional)' : 'Password'}
        </Label>
        <Input
          id={`${formId}-password`}
          type="password"
          value={password}
          onChange={(event) => {
            setPassword(event.target.value)
            setConfirmationError(null)
          }}
          autoComplete="new-password"
          minLength={8}
          required={!employee}
          disabled={disabled}
          error={Boolean(errors.password)}
          shakeOnError
          aria-describedby={`${formId}-password-help${
            errors.password ? ` ${formId}-password-error` : ''
          }`}
        />
        <span id={`${formId}-password-help`} className="employee-form__help">
          {employee
            ? 'Leave both password fields blank to keep the current password.'
            : 'Use at least 8 characters.'}
        </span>
        {errors.password ? (
          <span id={`${formId}-password-error`} className="page__field-error">
            {errors.password}
          </span>
        ) : null}
      </div>

      <div className="employee-form__field">
        <Label htmlFor={`${formId}-password-confirmation`} required={!employee || Boolean(password)}>
          Confirm Password
        </Label>
        <Input
          ref={confirmationRef}
          id={`${formId}-password-confirmation`}
          type="password"
          value={passwordConfirmation}
          onChange={(event) => {
            setPasswordConfirmation(event.target.value)
            setConfirmationError(null)
          }}
          autoComplete="new-password"
          disabled={disabled}
          aria-required={!employee || Boolean(password)}
          error={Boolean(confirmationError)}
          shakeOnError
          aria-describedby={confirmationError ? `${formId}-password-confirmation-error` : undefined}
        />
        {confirmationError ? (
          <span id={`${formId}-password-confirmation-error`} role="alert" className="page__field-error">
            {confirmationError}
          </span>
        ) : null}
      </div>

      <div className="employee-form__field">
        <Label htmlFor={`${formId}-sex`} required>
          Sex
        </Label>
        <Select
          id={`${formId}-sex`}
          value={sex}
          onChange={(event) => setSex(event.target.value as UserSex)}
          options={[{ value: 'male', label: 'Male' }, { value: 'female', label: 'Female' }]}
          required
          disabled={disabled}
          error={Boolean(errors.sex)}
          aria-describedby={errors.sex ? `${formId}-sex-error` : undefined}
        />
        {errors.sex ? <span id={`${formId}-sex-error`} className="page__field-error">{errors.sex}</span> : null}
      </div>

      {managerMode ? <div className="employee-form__field">
        <Label htmlFor={`${formId}-station`}>Assigned Station</Label>
        <Input id={`${formId}-station`} readOnly value={options.stations[0]?.name ?? employee?.station?.name ?? ''} />
        {!employee ? <span className="employee-form__help">The user will automatically belong to your assigned Station.</span> : null}
      </div> : <div className="employee-form__field">
        <Label htmlFor={`${formId}-station`} required={stationRequired}>Station</Label>
        <Select
          id={`${formId}-station`}
          value={stationId || ''}
          onChange={(event) => setStationId(Number(event.target.value))}
          options={[{ value: '', label: 'No Station' }, ...options.stations.map((station) => ({ value: String(station.id), label: station.name }))]}
          disabled={disabled || role === 'admin'}
          required={stationRequired}
          error={Boolean(errors.station_id)}
        />
        {errors.station_id ? <span className="page__field-error">{errors.station_id}</span> : null}
      </div>}
      <div className="employee-form__field">
        <Label htmlFor={`${formId}-role`} required>
          Role
        </Label>
        <Select
          id={`${formId}-role`}
          value={role}
          onChange={(event) => setRole(event.target.value as UserRole)}
          options={roles.map((value) => ({ value, label: roleLabel(value) }))}
          required
          disabled={disabled || roleLocked}
          error={Boolean(errors.role)}
          aria-describedby={[roleLocked || roleChanged ? `${formId}-role-help` : '', errors.role ? `${formId}-role-error` : ''].filter(Boolean).join(' ') || undefined}
        />
        {roleLocked ? <span id={`${formId}-role-help`} className="employee-form__help">Role cannot be changed because this is the only active Admin.</span> : null}
        {roleChanged ? <span id={`${formId}-role-help`} className="employee-form__help">Changing the role signs this user out. They must sign in again.</span> : null}
        {errors.role ? (
          <span id={`${formId}-role-error`} className="page__field-error">
            {errors.role}
          </span>
        ) : null}
      </div>
    </form>
  )
}
