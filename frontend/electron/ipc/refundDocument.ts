import { printFooter } from './printFooter'

const manila = new Intl.DateTimeFormat('en-US', {
  timeZone: 'Asia/Manila', month: 'long', day: 'numeric', year: 'numeric',
  hour: 'numeric', minute: '2-digit', hour12: true
})

function object(value: unknown): Record<string, unknown> | null {
  return value !== null && typeof value === 'object' && !Array.isArray(value) ? value as Record<string, unknown> : null
}

function escape(value: string): string {
  return value.replace(/[&<>"']/g, (character) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  })[character]!)
}

function field(value: unknown, limit = 255): string {
  if (typeof value !== 'string' || !value.trim() || value.length > limit) throw new Error('Invalid print field')
  return escape(value)
}

function date(value: unknown): string {
  if (typeof value !== 'string' || !Number.isFinite(Date.parse(value))) throw new Error('Invalid date')
  return manila.format(new Date(value))
}

function decimal(value: unknown): string {
  if (typeof value !== 'string' || !/^\d{1,10}\.\d{2}$/.test(value)) throw new Error('Invalid print amount')
  return value
}

function cents(value: unknown): bigint {
  return BigInt(decimal(value).replace('.', ''))
}

function money(value: unknown): string {
  return 'PHP ' + decimal(value)
}

function quantity(value: unknown): string {
  return decimal(value).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1')
}

const payoutLabels = {
  NOT_REQUIRED: 'Payout Not Required',
  PENDING_PAYOUT: 'PENDING PAYOUT',
  PAID_OUT: 'Paid Out',
  UNRECORDED: 'PAYOUT REQUIRES REVIEW'
} as const

export function refundDocument(value: unknown, now: Date): string | null {
  const refund = object(object(value)?.data)
  const payout = object(refund?.payout)
  if (!refund || !payout || !Array.isArray(refund.items) || refund.items.length === 0 || refund.items.length > 5000
    || typeof payout.status !== 'string' || !Object.prototype.hasOwnProperty.call(payoutLabels, payout.status)
    || (refund.payment_method !== 'credit' && refund.payment_method !== 'cash')) return null

  try {
    const status = payout.status as keyof typeof payoutLabels
    const gross = cents(refund.gross_amount)
    const discount = cents(refund.discount_amount)
    const net = cents(refund.refund_amount)
    const debt = cents(refund.receivable_adjustment_amount)
    const cash = cents(refund.cash_refund_amount)
    const pending = cents(payout.pending_amount)
    const confirmed = cents(payout.confirmed_amount)
    const requiresCash = cash > BigInt(0)
    if (net <= BigInt(0) || gross - discount !== net || debt + cash !== net || pending + confirmed !== cash
      || (refund.payment_method === 'cash' && debt !== BigInt(0))
      || (status === 'PAID_OUT' && (!requiresCash || confirmed !== cash))
      || ((status === 'PENDING_PAYOUT' || status === 'UNRECORDED') && (!requiresCash || pending !== cash))
      || (status === 'NOT_REQUIRED' && requiresCash)) return null

    const settled = status === 'PAID_OUT' || status === 'NOT_REQUIRED'
    const isCash = refund.payment_method === 'cash'
    const title = settled ? 'REFUND RECEIPT' : 'REFUND RECORD'
    let lineGross = BigInt(0)
    let lineDiscount = BigInt(0)
    const rows = refund.items.map((candidate) => {
      const item = object(candidate)
      if (!item) throw new Error('Invalid Refund Item')
      const grossAmount = cents(item.gross_refund_amount)
      const discountAmount = cents(item.allocated_discount_amount)
      if (grossAmount - discountAmount !== cents(item.refund_amount)) throw new Error('Invalid Refund Item amounts')
      lineGross += grossAmount
      lineDiscount += discountAmount
      return `<section class="item"><strong>` + field(item.item_name_snapshot) + `</strong><div>` + field(item.item_code_snapshot)
        + `</div><div>` + quantity(item.refunded_quantity) + ' ' + field(item.unit_snapshot, 50) + ' × ' + money(item.historical_unit_price)
        + `</div><div class="total"><span>Item Refund</span><span>` + money(item.refund_amount) + `</span></div>`
        + (item.restock_quantity && cents(item.restock_quantity) > BigInt(0) ? '<div>Restocked ' + quantity(item.restock_quantity) + '</div>' : '')
        + '</section>'
    }).join('')
    if (lineGross !== gross || lineDiscount !== discount) return null
    const funding = payout.funding_source === 'UNREMITTED_CASH' ? 'Unremitted Cash'
      : payout.funding_source === 'ACCOUNTING_REFUND_FUNDS' ? 'Accounting Refund Funds' : null
    if (requiresCash && status !== 'UNRECORDED' && !funding) return null
    if (status !== 'PAID_OUT' && (payout.paid_at || payout.paid_by_name || payout.handover_reference)) return null
    const label = (key: string, content: string) => '<div><strong>' + key + '</strong> ' + content + '</div>'
    const total = (key: string, content: unknown) => '<div class="total"><span>' + key + '</span><span>' + money(content) + '</span></div>'
    return `<!doctype html><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'unsafe-inline'"><title>` + title + `</title><style>` + printFooter(now, 'receipt') + `
      body{box-sizing:border-box;width:67mm;margin:2mm 0 0;padding:0;background:#fff;color:#000;font:400 10pt/1.25 "Courier New",monospace;overflow-wrap:anywhere}
      header{text-align:center;margin-bottom:3mm}h1{font-size:12pt;margin:2mm 0}p{margin:2mm 0}
      .item{border-top:1px dashed #000;padding:1mm 0;break-inside:avoid}
      .summary{border-top:1px dashed #000;margin-top:1mm;padding-top:1mm;break-inside:avoid}
      .total{display:flex;justify-content:space-between;column-gap:2mm}.total span:last-child{white-space:nowrap}
      .reason{white-space:pre-wrap}
      </style><header>CENTRAL MINDANAO UNIVERSITY<br>UNIVERSITY HOMESTAY<br>Musuan, Maramag, Bukidnon<h1>` + title + `</h1></header>`
      + label('Refund No.', field(refund.refund_number, 64))
      + label('Original O.R.', refund.or_number === null ? '—' : field(refund.or_number))
      + label('Station', field(refund.station_name))
      + label('Refunded On', date(refund.refunded_at))
      + label('Original Payment', refund.payment_method === 'credit' ? 'Credit / Utang' : 'Cash')
      + (refund.misc_reference_number ? label('MISC Reference', field(refund.misc_reference_number)) : '')
      + label('Processed By', field(refund.processor_name))
      + rows + '<section class="summary">'
      + total('Gross Refund', refund.gross_amount)
      + (!isCash || discount > BigInt(0) ? total(isCash ? 'Allocated Senior Discount' : 'Senior Discount', refund.discount_amount) : '')
      + total(isCash && settled ? 'Total Cash Refund' : 'Total Refund', refund.refund_amount)
      + (!isCash ? total('Receivable Reduction', refund.receivable_adjustment_amount) : '')
      + total(isCash ? 'Confirmed Cash Returned' : 'Cash Returned', payout.confirmed_amount)
      + (!isCash || !settled ? total(isCash ? 'Outstanding Cash Payout' : 'Pending Payout', payout.pending_amount) : '')
      + label('Status', payoutLabels[status])
      + (payout.funding_source === 'ACCOUNTING_REFUND_FUNDS' && funding ? label('Funding', funding) : '')
      + (status === 'PAID_OUT' ? label('Confirmed By', field(payout.paid_by_name)) + label('Handover', field(payout.handover_reference, 120)) + label('Confirmed On', date(payout.paid_at)) : '')
      + '</section><p class="reason"><strong>Reason</strong><br>' + field(refund.reason, 500) + '</p>'
      + (!settled ? '<p>This record does not confirm cash handover.</p>' : '')
  } catch {
    return null
  }
}
