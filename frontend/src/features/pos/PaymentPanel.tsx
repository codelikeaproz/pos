import { Alert } from '../../components/feedback/Alert'
import { Button } from '../../components/ui/Button'
import { formatPesoCents, moneyToCents } from '../../lib/posCalculations'
import type { PosCustomer } from '../../types/customer'
import './payment.css'

type Props = {
  subtotal: string
  discount: string
  total: string
  cashReceived: string
  change: string
  error: string | null
  processing: boolean
  disabled: boolean
  paymentMethod: 'cash' | 'credit'
  customer: PosCustomer | null
  isMisc: boolean
  onCashSelect: () => void
  onCreditSelect: () => void
  onPay: () => void
  payRef: RefObject<HTMLButtonElement | null>
}

export function PaymentPanel({ subtotal, discount, total, cashReceived, change, error, processing, disabled, paymentMethod, customer, isMisc, onCashSelect, onCreditSelect, onPay, payRef }: Props) {
  const cashRef = useRef<HTMLButtonElement>(null)
  const creditRef = useRef<HTMLButtonElement>(null)
  const [focusedChoice, setFocusedChoice] = useState<'cash' | 'credit' | null>(null)
  const entryChoice = focusedChoice ?? paymentMethod
  const cashDisplay = cashReceived ? formatPesoCents(moneyToCents(cashReceived) ?? 0n) : '—'

  function moveChoice(event: KeyboardEvent<HTMLDivElement>): void {
    if (event.nativeEvent.isComposing) return
    if (event.key === 'ArrowUp' || event.key === 'ArrowLeft') {
      event.preventDefault()
      cashRef.current?.focus()
    } else if (event.key === 'ArrowDown' || event.key === 'ArrowRight') {
      event.preventDefault()
      creditRef.current?.focus()
    }
  }

  return <section className="pos-payment">
    <h3 className="pos-payment__heading">Mode of Payment</h3>
    <div className="pos-payment__methods" role="group" aria-label="Mode of Payment" onKeyDown={moveChoice} onBlur={(event) => { if (!event.currentTarget.contains(event.relatedTarget)) setFocusedChoice(null) }}>
      <button ref={cashRef} tabIndex={entryChoice === 'cash' ? 0 : -1} onFocus={() => setFocusedChoice('cash')} type="button" className={`pos-payment__method pos-payment__method--cash${paymentMethod === 'cash' ? ' pos-payment__method--active' : ''}`} aria-pressed={paymentMethod === 'cash'} disabled={processing} onClick={onCashSelect}>F3 - Cash</button>
      <button ref={creditRef} tabIndex={entryChoice === 'credit' ? 0 : -1} onFocus={() => setFocusedChoice('credit')} type="button" className={`pos-payment__method pos-payment__method--credit${paymentMethod === 'credit' ? ' pos-payment__method--active' : ''}`} aria-pressed={paymentMethod === 'credit'} disabled={processing} onClick={onCreditSelect}>F4 - Credit / Utang</button>
    </div>
    <div className="pos-payment__subtotal"><span>Subtotal</span><strong>{subtotal}</strong></div>
    <div className="pos-payment__discount"><span>Discount</span><strong>-{discount}</strong></div>
    <div className="pos-payment__total"><span>{isMisc ? 'Miscellaneous' : 'Total Amount'}</span><strong>{total}</strong></div>
    {paymentMethod === 'cash' ? <><div className="pos-payment__cash"><span>Cash Received</span><strong>{cashDisplay}</strong></div><div className="pos-payment__change"><span>Change</span><strong>{change}</strong></div></> : <div className="pos-payment__customer"><span>Customer</span>{customer ? <strong>{customer.name}</strong> : <p>Press F4 to select a Customer.</p>}</div>}
    {error ? <Alert tone="warning">{error}</Alert> : null}
    <Button ref={payRef} disabled={disabled || processing} onClick={onPay}>{processing ? 'Processing…' : paymentMethod === 'cash' ? 'Pay' : 'Submit Credit'}</Button>
  </section>
}
import { useRef, useState, type KeyboardEvent, type RefObject } from 'react'
