import { useEffect, useRef, useState } from 'react'
import { Modal } from '../../components/feedback/Modal'
import { Button } from '../../components/ui/Button'
import { Input } from '../../components/ui/Input'
import { Label } from '../../components/ui/Label'
import { formatPesoCents, seniorDiscountCents } from '../../lib/posCalculations'
import type { SeniorDiscount } from '../../types/pos'

export function SeniorDiscountDialog({ open, subtotalCents, value, onClose, onApply, onRemove }: { open: boolean; subtotalCents: bigint; value: SeniorDiscount | null; onClose: () => void; onApply: (value: SeniorDiscount) => void; onRemove: () => void }) {
  const [step, setStep] = useState<'counts' | 'identity'>('counts')
  const [customers, setCustomers] = useState('')
  const [seniors, setSeniors] = useState('')
  const [seniorName, setSeniorName] = useState('')
  const [seniorIdNumber, setSeniorIdNumber] = useState('')
  const [error, setError] = useState<string | null>(null)
  const customerRef = useRef<HTMLInputElement>(null)
  const seniorNameRef = useRef<HTMLInputElement>(null)

  useEffect(() => {
    if (!open) return
    setStep('counts')
    setCustomers(value ? String(value.customerCount) : '')
    setSeniors(value ? String(value.seniorCount) : '')
    setSeniorName(value?.seniorName ?? '')
    setSeniorIdNumber(value?.seniorIdNumber ?? '')
    setError(null)
    const frame = window.requestAnimationFrame(() => customerRef.current?.focus())
    return () => window.cancelAnimationFrame(frame)
  }, [open, value])

  const customerCount = /^\d+$/.test(customers) ? Number(customers) : 0
  const seniorCount = /^\d+$/.test(seniors) ? Number(seniors) : 0
  const tooManySeniors = customerCount > 0 && seniorCount > customerCount
  const discount = seniorDiscountCents(subtotalCents, customerCount, seniorCount)
  const finalTotal = subtotalCents - discount

  function next(): void {
    if (tooManySeniors) return
    if (!Number.isInteger(customerCount) || customerCount < 1) { setError('Number of Customers must be at least 1.'); return }
    if (!Number.isInteger(seniorCount) || seniorCount < 1) { setError('Number of Senior Citizens must be at least 1.'); return }
    setError(null)
    setStep('identity')
    window.requestAnimationFrame(() => seniorNameRef.current?.focus())
  }

  function apply(): void {
    if (!seniorName.trim()) { setError('Senior Name is required.'); return }
    if (!seniorIdNumber.trim()) { setError('Senior ID is required.'); return }
    onApply({ customerCount, seniorCount, seniorName: seniorName.trim(), seniorIdNumber: seniorIdNumber.trim() })
  }

  const actions = step === 'counts'
    ? <>{value ? <Button variant="outline" onClick={onRemove}>Remove Discount</Button> : null}<Button onClick={next} disabled={tooManySeniors}>Next</Button></>
    : <><Button variant="outline" onClick={() => { setStep('counts'); setError(null); window.requestAnimationFrame(() => customerRef.current?.focus()) }}>Back</Button><Button onClick={apply}>Apply Discount</Button></>

  return <Modal open={open} title={step === 'counts' ? 'Apply Discount' : 'Senior Citizen Details'} onClose={onClose} actions={actions}>
    <div className="senior-discount-dialog">
      {step === 'counts' ? <>
        <div><Label htmlFor="discount-customers" required>Number of Customers</Label><Input ref={customerRef} id="discount-customers" type="text" inputMode="numeric" value={customers} onChange={(event) => { setCustomers(event.target.value); setError(null) }} /></div>
        <div><Label htmlFor="discount-seniors" required>Number of Senior Citizens</Label><Input id="discount-seniors" type="text" inputMode="numeric" value={seniors} aria-invalid={tooManySeniors} aria-describedby={tooManySeniors ? 'discount-seniors-error' : undefined} onChange={(event) => { setSeniors(event.target.value); setError(null) }} /></div>
        {error ? <p className="page__field-error">{error}</p> : null}
        {tooManySeniors ? <p id="discount-seniors-error" role="alert" className="page__field-error">Number of Senior Citizens cannot exceed Number of Customers.</p> : <dl className="senior-discount-dialog__summary">
          <div><dt>Initial Price</dt><dd>{formatPesoCents(subtotalCents)}</dd></div>
          <div><dt>Discount</dt><dd>-{formatPesoCents(discount)}</dd></div>
          <div className="senior-discount-dialog__total"><dt>Final Total</dt><dd>{formatPesoCents(finalTotal)}</dd></div>
        </dl>}
      </> : <>
        <div><Label htmlFor="discount-senior-name" required>Senior Name</Label><Input ref={seniorNameRef} id="discount-senior-name" value={seniorName} maxLength={255} onChange={(event) => { setSeniorName(event.target.value); setError(null) }} /></div>
        <div><Label htmlFor="discount-senior-id" required>Senior ID</Label><Input id="discount-senior-id" value={seniorIdNumber} maxLength={100} onChange={(event) => { setSeniorIdNumber(event.target.value); setError(null) }} /></div>
        {error ? <p className="page__field-error">{error}</p> : null}
      </>}
    </div>
  </Modal>
}
