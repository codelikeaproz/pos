import type { ReactNode } from 'react'
import './transaction-metadata.css'

export function TransactionMetadata({ children }: { children: ReactNode }) {
  return <dl className="transaction-detail__meta">{children}</dl>
}
