import { FormEvent, useState } from 'react'
import { Input } from '../../components/ui/Input'
import { Label } from '../../components/ui/Label'
import type { Item, ItemInput } from '../../types/item'

export type ItemFieldErrors = Partial<Record<'item_code' | 'pos_shortcut' | 'name' | 'units_backup' | 'unit' | 'price', string>>

type Props = {
  formId: string
  item?: Item
  errors: ItemFieldErrors
  disabled?: boolean
  unitSuggestions: readonly string[]
  onSubmit: (input: ItemInput) => void
}

export function ItemForm({ formId, item, errors, disabled = false, unitSuggestions, onSubmit }: Props) {
  const [itemCode, setItemCode] = useState(item?.item_code ?? '')
  const [name, setName] = useState(item?.name ?? '')
  const [posShortcut, setPosShortcut] = useState(item?.pos_shortcut ? String(item.pos_shortcut) : '')
  const [unitsBackup, setUnitsBackup] = useState(item?.units_backup ?? 'pcs')
  const [price, setPrice] = useState(item?.price ?? '')
  const [isActive, setIsActive] = useState(item?.is_active ?? true)

  function submit(event: FormEvent<HTMLFormElement>): void {
    event.preventDefault()
    onSubmit({ item_code: itemCode.trim(), pos_shortcut: posShortcut.trim() ? Number(posShortcut) : null, name: name.trim(), units_backup: unitsBackup.trim(), unit: item?.unit ?? unitsBackup.trim(), ...(item ? {} : { price: price.trim() }), is_active: isActive })
  }

  return (
    <form id={formId} className="item-form" onSubmit={submit}>
      {!item ? <div className="item-form__field"><Label htmlFor={`${formId}-status`}>Status</Label><select id={`${formId}-status`} className="ui-input" value={isActive ? 'active' : 'inactive'} onChange={(event) => setIsActive(event.target.value === 'active')} disabled={disabled}><option value="active">Active</option><option value="inactive">Inactive</option></select></div> : null}
      <div className="item-form__field">
        <Label htmlFor={`${formId}-item-code`} required>Item Code</Label>
        <Input id={`${formId}-item-code`} value={itemCode} onChange={(event) => setItemCode(event.target.value)} required maxLength={100} disabled={disabled} error={Boolean(errors.item_code)} aria-describedby={errors.item_code ? `${formId}-item-code-error` : undefined} placeholder="ITM-001" />
        {errors.item_code ? <span id={`${formId}-item-code-error`} className="page__field-error">{errors.item_code}</span> : null}
      </div>
      <div className="item-form__field">
        <Label htmlFor={`${formId}-name`} required>Item Name</Label>
        <Input id={`${formId}-name`} value={name} onChange={(event) => setName(event.target.value)} required maxLength={255} disabled={disabled} error={Boolean(errors.name)} aria-describedby={errors.name ? `${formId}-name-error` : undefined} />
        {errors.name ? <span id={`${formId}-name-error`} className="page__field-error">{errors.name}</span> : null}
      </div>
      <div className="item-form__field">
        <Label htmlFor={`${formId}-pos-shortcut`}>POS Shortcut</Label>
        <Input id={`${formId}-pos-shortcut`} type="number" inputMode="numeric" min="1" step="1" value={posShortcut} onChange={(event) => setPosShortcut(event.target.value)} disabled={disabled} error={Boolean(errors.pos_shortcut)} aria-describedby={`${formId}-pos-shortcut-help${errors.pos_shortcut ? ` ${formId}-pos-shortcut-error` : ''}`} placeholder="1" />
        <span id={`${formId}-pos-shortcut-help`} className="page__field-help">Used for fast POS entry such as 1*3: shortcut 1, quantity 3.</span>
        {errors.pos_shortcut ? <span id={`${formId}-pos-shortcut-error`} className="page__field-error">{errors.pos_shortcut}</span> : null}
      </div>
      <div className="item-form__field">
        <Label htmlFor={`${formId}-units-backup`} required>Unit</Label>
        <Input id={`${formId}-units-backup`} list={`${formId}-unit-suggestions`} value={unitsBackup} onChange={(event) => setUnitsBackup(event.target.value)} required maxLength={50} disabled={disabled} error={Boolean(errors.units_backup)} aria-describedby={errors.units_backup ? `${formId}-units-backup-error` : undefined} placeholder="Select or type a unit" />
        <datalist id={`${formId}-unit-suggestions`}>
          {unitSuggestions.map((option) => <option key={option.toLowerCase()} value={option} />)}
        </datalist>
        {errors.units_backup ? <span id={`${formId}-units-backup-error`} className="page__field-error">{errors.units_backup}</span> : null}
      </div>
      <div className="item-form__field">
        <Label htmlFor={`${formId}-price`} required={!item}>{item ? 'Current Price' : 'Initial Price'}</Label>
        {item ? <p id={`${formId}-price`}>{item.price === null ? 'No active price' : `₱${item.price}`} · Change prices in Price Management.</p> : <div className="item-form__price"><span aria-hidden="true">₱</span><Input id={`${formId}-price`} type="number" inputMode="decimal" min="0" step="0.01" value={price} onChange={(event) => setPrice(event.target.value)} required disabled={disabled} error={Boolean(errors.price)} aria-describedby={errors.price ? `${formId}-price-error` : undefined} placeholder="0.00" /></div>}
        {errors.price ? <span id={`${formId}-price-error`} className="page__field-error">{errors.price}</span> : null}
      </div>
    </form>
  )
}
