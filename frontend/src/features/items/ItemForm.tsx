import { FormEvent, useState } from 'react'
import { Input } from '../../components/ui/Input'
import { Label } from '../../components/ui/Label'
import { posShortcutMaxLength, posShortcutPattern } from '../../lib/posShortcut'
import type { Item, ItemInput } from '../../types/item'

export type ItemFieldErrors = Partial<Record<'item_code' | 'pos_shortcut' | 'name' | 'units_backup' | 'unit' | 'initial_selling_price', string>>

type Props = {
  formId: string
  item?: Item
  errors: ItemFieldErrors
  disabled?: boolean
  unitSuggestions: readonly string[]
  onSubmit: (input: ItemInput) => void
  showStatus?: boolean
  showShortcut?: boolean
  requireShortcut?: boolean
  sellingPriceStation?: string
}

export function ItemForm({ formId, item, errors, disabled = false, unitSuggestions, onSubmit, showStatus = true, showShortcut = true, requireShortcut = false, sellingPriceStation }: Props) {
  const [itemCode, setItemCode] = useState(item?.item_code.toUpperCase() ?? '')
  const [name, setName] = useState(item?.name.toUpperCase() ?? '')
  const [posShortcut, setPosShortcut] = useState(item?.pos_shortcut ? String(item.pos_shortcut) : '')
  const [unitsBackup, setUnitsBackup] = useState(item?.units_backup.toUpperCase() ?? 'PCS')
  const [isActive, setIsActive] = useState(item?.is_active ?? true)
  const [sellingPrice, setSellingPrice] = useState('')

  function normalizeInput(input: HTMLInputElement, setValue: (value: string) => void): void {
    const { value, selectionStart, selectionEnd, selectionDirection } = input
    const upper = value.toUpperCase()
    if (upper !== value && selectionStart !== null && selectionEnd !== null) {
      input.value = upper
      input.setSelectionRange(value.slice(0, selectionStart).toUpperCase().length,
        value.slice(0, selectionEnd).toUpperCase().length, selectionDirection ?? undefined)
    }
    setValue(upper)
  }

  function submit(event: FormEvent<HTMLFormElement>): void {
    event.preventDefault()
    const unitLabel = unitsBackup.trim().toUpperCase()
    onSubmit({
      item_code: itemCode.trim().toUpperCase(),
      name: name.trim().toUpperCase(),
      units_backup: unitLabel,
      unit: item?.unit ?? unitLabel,
      ...(showShortcut ? { pos_shortcut: posShortcut.trim() || null } : {}),
      ...(showStatus ? { is_active: isActive } : {}),
      ...(sellingPriceStation && sellingPrice.trim() ? { initial_selling_price: sellingPrice.trim() } : {})
    })
  }

  return (
    <form id={formId} className="item-form" onSubmit={submit}>
      {!item && showStatus ? <div className="item-form__field"><Label htmlFor={`${formId}-status`}>Status</Label><select id={`${formId}-status`} className="ui-input" value={isActive ? 'active' : 'inactive'} onChange={(event) => setIsActive(event.target.value === 'active')} disabled={disabled}><option value="active">Active</option><option value="inactive">Inactive</option></select></div> : null}
      <div className="item-form__field">
        <Label htmlFor={`${formId}-item-code`} required>Item Code</Label>
        <Input id={`${formId}-item-code`} value={itemCode} onChange={(event) => {
          if ((event.nativeEvent as InputEvent).isComposing) setItemCode(event.currentTarget.value)
          else normalizeInput(event.currentTarget, setItemCode)
        }} onCompositionEnd={(event) => normalizeInput(event.currentTarget, setItemCode)} required maxLength={100} disabled={disabled} error={Boolean(errors.item_code)} aria-describedby={errors.item_code ? `${formId}-item-code-error` : undefined} placeholder="ITM-001" />
        {errors.item_code ? <span id={`${formId}-item-code-error`} className="page__field-error">{errors.item_code}</span> : null}
      </div>
      <div className="item-form__field">
        <Label htmlFor={`${formId}-name`} required>Item Name</Label>
        <Input id={`${formId}-name`} value={name} onChange={(event) => {
          if ((event.nativeEvent as InputEvent).isComposing) setName(event.currentTarget.value)
          else normalizeInput(event.currentTarget, setName)
        }} onCompositionEnd={(event) => normalizeInput(event.currentTarget, setName)} required maxLength={255} disabled={disabled} error={Boolean(errors.name)} aria-describedby={errors.name ? `${formId}-name-error` : undefined} />
        {errors.name ? <span id={`${formId}-name-error`} className="page__field-error">{errors.name}</span> : null}
      </div>
      {showShortcut ? <div className="item-form__field">
        <Label htmlFor={`${formId}-pos-shortcut`} required={requireShortcut}>POS Shortcut</Label>
        <Input id={`${formId}-pos-shortcut`} type="text" pattern={posShortcutPattern} maxLength={posShortcutMaxLength} required={requireShortcut} value={posShortcut} onChange={(event) => setPosShortcut(event.target.value)} disabled={disabled} error={Boolean(errors.pos_shortcut)} aria-describedby={`${formId}-pos-shortcut-help${errors.pos_shortcut ? ` ${formId}-pos-shortcut-error` : ''}`} />
        <span id={`${formId}-pos-shortcut-help`} className="page__field-help">Use a shortcut like 1, 1.1, or 1.1.2. In POS, 1.1*3 adds three units.</span>
        {errors.pos_shortcut ? <span id={`${formId}-pos-shortcut-error`} className="page__field-error">{errors.pos_shortcut}</span> : null}
      </div> : null}
      <div className="item-form__field">
        <Label htmlFor={`${formId}-units-backup`} required>Unit</Label>
        <Input id={`${formId}-units-backup`} list={`${formId}-unit-suggestions`} value={unitsBackup} onChange={(event) => {
          if ((event.nativeEvent as InputEvent).isComposing) setUnitsBackup(event.currentTarget.value)
          else normalizeInput(event.currentTarget, setUnitsBackup)
        }} onCompositionEnd={(event) => normalizeInput(event.currentTarget, setUnitsBackup)} required maxLength={50} disabled={disabled} error={Boolean(errors.units_backup)} aria-describedby={errors.units_backup ? `${formId}-units-backup-error` : undefined} placeholder="Select or type a unit" />
        <datalist id={`${formId}-unit-suggestions`}>
          {unitSuggestions.map((option) => <option key={option} value={option} />)}
        </datalist>
        {errors.units_backup ? <span id={`${formId}-units-backup-error`} className="page__field-error">{errors.units_backup}</span> : null}
      </div>
      {sellingPriceStation ? <div className="item-form__field">
        <Label htmlFor={`${formId}-selling-price`}>Selling Price (₱)</Label>
        <Input id={`${formId}-selling-price`} inputMode="decimal" value={sellingPrice} onChange={(event) => setSellingPrice(event.target.value)} disabled={disabled} error={Boolean(errors.initial_selling_price)} aria-describedby={errors.initial_selling_price ? `${formId}-selling-price-error` : undefined} placeholder="0.00" />
        {errors.initial_selling_price ? <span id={`${formId}-selling-price-error`} className="page__field-error">{errors.initial_selling_price}</span> : null}
      </div> : null}
    </form>
  )
}
