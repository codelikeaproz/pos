import { useState } from 'react'
import { Alert } from '../../components/feedback/Alert'
import { Modal } from '../../components/feedback/Modal'
import { Button } from '../../components/ui/Button'
import { Input } from '../../components/ui/Input'
import { Label } from '../../components/ui/Label'
import { ApiError, getUserFacingApiMessage } from '../../services/apiClient'
import { approveItem, updateItem } from '../../services/itemService'
import { addPrice } from '../../services/priceService'
import type { Item } from '../../types/item'
import type { Production } from '../../types/production'
import { ItemForm } from '../items/ItemForm'

export function ProductionReviewAction({ production, item, priceItemId, unitSuggestions, onClose, onRefresh }: {
  production: Production
  item: Item | null
  priceItemId: number | null
  unitSuggestions: readonly string[]
  onClose: () => void
  onRefresh: () => Promise<void>
}) {
  const [amount, setAmount] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [shortcutError, setShortcutError] = useState<string>()
  const [saved, setSaved] = useState(false)

  async function run(action: () => Promise<unknown>) {
    setBusy(true)
    setError(null)
    setShortcutError(undefined)
    try {
      if (!saved) {
        await action()
        setSaved(true)
      }
      await onRefresh()
      onClose()
    } catch (failure) {
      const fieldError = failure instanceof ApiError ? failure.errors.pos_shortcut?.[0] : undefined
      if (fieldError) setShortcutError(fieldError)
      else setError(getUserFacingApiMessage(failure))
    } finally {
      setBusy(false)
    }
  }

  return <Modal open title={item ? 'Review Product' : 'Station Selling Price'} onClose={() => !busy && onClose()} actions={saved
    ? <Button disabled={busy} onClick={() => void run(onRefresh)}>Refresh Production</Button>
    : item ? <>
      {item.approval_status === 'PENDING' ? <Button variant="outline" disabled={busy || item.pos_shortcut === null} title={item.pos_shortcut === null ? 'Save a POS shortcut first' : undefined} onClick={() => void run(() => approveItem(item.id))}>Approve Saved Product</Button> : null}
      <Button type="submit" form="production-product-review" disabled={busy}>Save Product Details</Button>
    </> : <Button disabled={busy || !amount.trim()} onClick={() => priceItemId !== null && void run(() => addPrice(production.station.id, priceItemId, amount.trim()))}>Save Selling Price</Button>}>
    {error ? <Alert tone="error">{error}</Alert> : null}
    {saved ? <p>The change was saved. Refresh to see it in Production.</p> : item ? <>
      <p>The POS shortcut applies to {production.station.name}. Other Product details apply across Stations.</p>
      <ItemForm formId="production-product-review" item={item} errors={{ pos_shortcut: shortcutError }} unitSuggestions={unitSuggestions} disabled={busy} showStatus={false} requireShortcut onSubmit={(input) => void run(() => updateItem(item.id, { ...input, shortcut_station_id: production.station.id }))} />
    </> : <>
      <p>Station: {production.station.name}</p>
      <Label htmlFor="production-selling-price" required>Selling Price (₱)</Label>
      <Input id="production-selling-price" inputMode="decimal" value={amount} disabled={busy} onChange={(event) => setAmount(event.target.value)} />
    </>}
  </Modal>
}
