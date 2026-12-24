import { useState } from 'react'
import { currentManilaDateTimeLocal } from '../../lib/dateTime'
import { Input } from './Input'
import { Label } from './Label'

const periods = [
  ['all', 'All Dates'],
  ['today', 'Today'],
  ['yesterday', 'Yesterday'],
  ['this_week', 'This Week'],
  ['this_month', 'This Month'],
  ['custom', 'Custom'],
] as const

type Period = typeof periods[number][0]
type DatePeriod = { period: Period; from: string; to: string }

export function resolveDatePeriod({ period, from, to }: DatePeriod, now = new Date()) {
  if (period === 'all') return { fromDate: '', toDate: '' }
  if (period === 'custom') return { fromDate: from, toDate: to }

  const today = currentManilaDateTimeLocal(now).slice(0, 10)
  const day = new Date(today)
  if (period === 'yesterday') {
    day.setUTCDate(day.getUTCDate() - 1)
    const yesterday = day.toISOString().slice(0, 10)
    return { fromDate: yesterday, toDate: yesterday }
  }
  if (period === 'this_week') {
    day.setUTCDate(day.getUTCDate() - (day.getUTCDay() + 6) % 7)
    return { fromDate: day.toISOString().slice(0, 10), toDate: today }
  }

  return { fromDate: period === 'this_month' ? today.slice(0, 8) + '01' : today, toDate: today }
}

export function useDatePeriod(initialPeriod: Period = 'all') {
  const [value, setValue] = useState<DatePeriod>({ period: initialPeriod, from: '', to: '' })
  return { value, setValue, ...resolveDatePeriod(value) }
}

export function DatePeriodFilter({ id, value, onChange, allowedPeriods }: {
  id: string
  value: DatePeriod
  onChange: (value: DatePeriod) => void
  allowedPeriods?: readonly Period[]
}) {
  const fromId = id + '-from'
  const toId = id + '-to'

  return <>
    <div>
      <Label htmlFor={id}>Period</Label>
      <select id={id} className="ui-input" value={value.period} onChange={(event) => onChange({ ...value, period: event.target.value as Period })}>
        {periods.filter(([key]) => !allowedPeriods || allowedPeriods.includes(key))
          .map(([key, label]) => <option key={key} value={key}>{label}</option>)}
      </select>
    </div>
    {value.period === 'custom' ? <>
      <div><Label htmlFor={fromId}>From</Label><Input id={fromId} type="date" value={value.from} max={value.to || undefined} onChange={(event) => {
        const from = event.target.value
        onChange({ ...value, from, to: from && value.to && from > value.to ? '' : value.to })
      }} /></div>
      <div><Label htmlFor={toId}>To</Label><Input id={toId} type="date" value={value.to} min={value.from || undefined} onChange={(event) => {
        const to = event.target.value
        onChange({ ...value, to, from: to && value.from && to < value.from ? '' : value.from })
      }} /></div>
    </> : null}
  </>
}
