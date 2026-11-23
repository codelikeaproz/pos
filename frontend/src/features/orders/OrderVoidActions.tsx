import { useState } from 'react'
import { Alert } from '../../components/feedback/Alert'
import { Modal } from '../../components/feedback/Modal'
import { useToast } from '../../components/feedback/Toast'
import { Button } from '../../components/ui/Button'
import { Input } from '../../components/ui/Input'
import { Label } from '../../components/ui/Label'
import { formatQuantity } from '../../lib/posCalculations'
import { getUserFacingApiMessage } from '../../services/apiClient'
import { voidOrder, voidOrderItems } from '../../services/orderService'
import type { OrderDetail } from '../../types/order'

type Target = 'full' | 'items'
type Selection = Record<number, string>

export function OrderVoidActions({ order, onUpdated }: { order: OrderDetail; onUpdated: (order: OrderDetail) => void }) {
  const { showToast } = useToast()
  const [target, setTarget] = useState<Target | null>(null)
  const [selected, setSelected] = useState<Selection>({})
  const [reason, setReason] = useState('')
  const [error, setError] = useState<string | null>(null)
  const [saving, setSaving] = useState(false)
  const blocked = order.status === 'VOIDED' || order.remittedAt !== null
  const eligibleItems = order.items.filter((item) => Number(item.remainingQuantity) > 0)
  const selectedItems = eligibleItems.filter((item) => selected[item.orderItemId] !== undefined)
  const partialBlocked = blocked || Number(order.discountAmount) > 0

  function open(next: Target): void {
    setTarget(next); setReason(''); setError(null)
  }

  function toggle(item: OrderDetail['items'][number], checked: boolean): void {
    setSelected((current) => {
      if (checked) return { ...current, [item.orderItemId]: item.remainingQuantity }
      const next = { ...current }; delete next[item.orderItemId]; return next
    })
  }

  async function submit(): Promise<void> {
    if (!target || saving) return
    if (!reason.trim()) { setError('Void reason is required.'); return }
    setSaving(true); setError(null)
    try {
      const response = target === 'full'
        ? await voidOrder(order.id, reason.trim())
        : await voidOrderItems(order.id, selectedItems.map((item) => ({ orderItemId: item.orderItemId, quantity: selected[item.orderItemId].trim() })), reason.trim())
      onUpdated(response.order); setTarget(null); setSelected({}); showToast(response.message, 'success')
    } catch (failure) { setError(getUserFacingApiMessage(failure)) }
    finally { setSaving(false) }
  }

  return <section className="transaction-void-actions">
    <div className="transaction-void-actions__heading"><div><h3>Void Controls</h3><p>Select items and adjust their void quantities, or void the entire transaction.</p></div><Button variant="danger" disabled={blocked} onClick={() => open('full')}>Void Transaction</Button></div>
    {order.remittedAt ? <Alert tone="warning">This Cash Order is already remitted and cannot be voided.</Alert> : null}
    {order.status !== 'VOIDED' ? <div className="transaction-void-selection">
      <div className="transaction-void-selection__row transaction-void-selection__header"><span>Select</span><span>Item</span><span>Item Code</span><span>Remaining</span><span>Void Qty</span></div>
      {eligibleItems.map((item) => { const checked = selected[item.orderItemId] !== undefined; return <div className="transaction-void-selection__row" key={item.orderItemId}>
        <span><input type="checkbox" checked={checked} disabled={partialBlocked} aria-label={`Select ${item.itemName} for voiding`} onChange={(event) => toggle(item, event.target.checked)} /></span>
        <span>{item.itemName}</span><span>{item.itemCode}</span><span>{formatQuantity(item.remainingQuantity)} {item.unit}</span>
        <Input aria-label={`Void quantity for ${item.itemName}`} inputMode="decimal" disabled={!checked || partialBlocked} value={checked ? selected[item.orderItemId] : ''} onChange={(event) => setSelected((current) => ({ ...current, [item.orderItemId]: event.target.value }))} />
      </div> })}
      <div className="transaction-void-selection__actions"><Button variant="danger" disabled={partialBlocked || selectedItems.length === 0} onClick={() => open('items')}>Void Items</Button></div>
    </div> : null}
    {Number(order.discountAmount) > 0 && order.status !== 'VOIDED' ? <p className="page__field-help">Senior-discounted Orders support full transaction void only.</p> : null}
    <Modal open={target !== null} title={target === 'items' ? 'Void Items' : 'Void Transaction'} onClose={() => { if (!saving) setTarget(null) }} actions={<Button variant="danger" disabled={saving} onClick={() => void submit()}>{saving ? 'Voiding…' : target === 'items' ? 'Void Items' : 'Void Transaction'}</Button>}>
      <div className="transaction-void-dialog">
        <p>This restores inventory and records an irreversible Void history. It does not delete the original sale or reuse its O.R Number.</p>
        {target === 'items' ? <div className="transaction-void-dialog__summary"><div className="transaction-void-dialog__summary-header"><span>Item</span><span>Void Qty</span></div>{selectedItems.map((item) => <div className="transaction-void-dialog__summary-row" key={item.orderItemId}><span>{item.itemName}</span><span>{selected[item.orderItemId]} {item.unit}</span></div>)}</div> : null}
        <div><Label htmlFor="void-reason" required>Reason</Label><textarea id="void-reason" className="ui-input transaction-void-dialog__reason" maxLength={500} value={reason} onChange={(event) => { setReason(event.target.value); setError(null) }} /></div>
        {error ? <Alert tone="error">{error}</Alert> : null}
      </div>
    </Modal>
  </section>
}
