import { formatPosQuantity, formatPrice } from '../../lib/posCalculations'
import { formatManilaDateTime } from '../../lib/dateTime'
import type { CheckoutOrder } from '../../types/pos'
import './payment-receipt.css'

export function PaymentReceipt({ order }: { order: CheckoutOrder }) {
  const discounted = Number(order.discountAmount) > 0

  return <div className="pos-receipt-preview" tabIndex={0} aria-label="Scrollable receipt preview">
    <article className="pos-receipt" aria-label={`Receipt ${order.orNumber}`}>
      <header className="pos-receipt__header">
        <h3>CMU HomeStay</h3>
        <p>{order.transactionType === 'MISC' ? 'MISC Receipt' : 'Sale Receipt'}</p>
        <strong>NON-VAT</strong>
      </header>

      <dl className="pos-receipt__metadata">
        <div><dt>Station</dt><dd>{order.station.name}</dd></div>
        <div><dt>Date</dt><dd>{formatManilaDateTime(order.orderedAt)}</dd></div>
        <div className="pos-receipt__transaction"><dt>O.R No.</dt><dd>{order.orNumber}</dd></div>
        <div className="pos-receipt__transaction"><dt>Order</dt><dd>{order.orderNumber}</dd></div>
        <div><dt>Cashier</dt><dd>{order.cashier.name}</dd></div>
        <div><dt>Customer</dt><dd>{order.customer?.name ?? 'Walk-in'}</dd></div>
        <div><dt>Payment</dt><dd>{order.paymentMethod === 'credit' ? 'Credit / Utang' : 'Cash'}</dd></div>
        {order.transactionType === 'MISC' ? <>
          <div><dt>Reference</dt><dd>{order.miscReferenceNumber}</dd></div>
          <div><dt>Organization / Payer</dt><dd>{order.miscPayerName}</dd></div>
          {order.miscDescription?.trim() ? <div><dt>Description</dt><dd>{order.miscDescription}</dd></div> : null}
        </> : null}
      </dl>

      <section className="pos-receipt__items" aria-label="Purchased items">
        {order.items.map((item) => <div key={`${item.itemId}-${item.itemCode}`} className="pos-receipt__item">
          <div className="pos-receipt__item-name">{item.itemName}</div>
          <div className="pos-receipt__item-line">
            <span>{formatPosQuantity(item.quantity)} × {formatPrice(item.unitPrice)}</span>
            <span>{formatPrice(item.subtotal)}</span>
          </div>
        </div>)}
      </section>

      <dl className="pos-receipt__totals">
        {discounted ? <>
          <div><dt>Subtotal</dt><dd>{formatPrice(order.subtotalAmount)}</dd></div>
          <div><dt>Senior Discount</dt><dd>-{formatPrice(order.discountAmount)}</dd></div>
          <div><dt>Senior</dt><dd>{order.seniorName}</dd></div>
          <div><dt>Senior ID</dt><dd>{order.seniorIdNumber}</dd></div>
          <div><dt>Customers</dt><dd>{order.customerCount}</dd></div>
        </> : null}
        <div className="pos-receipt__grand-total"><dt>{order.transactionType === 'MISC' ? 'Miscellaneous' : 'Total'}</dt><dd>{formatPrice(order.totalAmount)}</dd></div>
        <div><dt>NON-VAT Sales</dt><dd>{formatPrice(order.vatExemptSales ?? order.totalAmount)}</dd></div>
        <div><dt>Amount Due</dt><dd>{formatPrice(order.totalAmount)}</dd></div>
        {order.paymentMethod === 'cash' ? <>
          <div><dt>Cash Received</dt><dd>{formatPrice(order.cashReceived ?? '0.00')}</dd></div>
          <div><dt>Change</dt><dd>{formatPrice(order.changeAmount ?? '0.00')}</dd></div>
        </> : null}
      </dl>

      <footer className="pos-receipt__footer">Thank you for your purchase!</footer>
    </article>
  </div>
}
