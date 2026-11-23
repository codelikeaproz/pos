import { useEffect, useState } from 'react'
import { Alert } from '../../components/feedback/Alert'
import { Modal } from '../../components/feedback/Modal'
import { Button } from '../../components/ui/Button'
import { Input } from '../../components/ui/Input'
import { Label } from '../../components/ui/Label'
import type { MiscOrderDetails } from '../../types/pos'

export function MiscCollectionDialog({ open, value, onClose, onApply, onClear }: { open: boolean; value: MiscOrderDetails | null; onClose: () => void; onApply: (details: MiscOrderDetails) => void; onClear: () => void }) {
  const [referenceNumber, setReferenceNumber] = useState('')
  const [payerName, setPayerName] = useState('')
  const [description, setDescription] = useState('')
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    if (!open) return
    setReferenceNumber(value?.referenceNumber ?? '')
    setPayerName(value?.payerName ?? '')
    setDescription(value?.description ?? '')
    setError(null)
  }, [open, value])

  function apply(): void {
    const details = { referenceNumber: referenceNumber.trim(), payerName: payerName.trim(), description: description.trim() }
    if (!details.referenceNumber || !details.payerName || !details.description) { setError('Complete the Reference Number, Organization / Payer, and Description.'); return }
    onApply(details)
  }

  return <Modal open={open} title="MISC Order Details" onClose={onClose} actions={<>{value ? <Button variant="outline" onClick={onClear}>Clear MISC</Button> : null}<Button onClick={apply}>{value ? 'Update MISC' : 'Apply MISC'}</Button></>}>
    <div className="misc-collection-form">
      <div><Label htmlFor="misc-reference" required>Reference Number</Label><Input id="misc-reference" value={referenceNumber} maxLength={100} onChange={(event) => { setReferenceNumber(event.target.value); setError(null) }} /></div>
      <div><Label htmlFor="misc-payer" required>Organization / Payer</Label><Input id="misc-payer" value={payerName} maxLength={255} onChange={(event) => { setPayerName(event.target.value); setError(null) }} /></div>
      <div><Label htmlFor="misc-description" required>Description</Label><Input id="misc-description" value={description} maxLength={500} onChange={(event) => { setDescription(event.target.value); setError(null) }} /></div>
      {error ? <Alert tone="error">{error}</Alert> : null}
    </div>
  </Modal>
}
