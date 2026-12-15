import type { MatchingDateRange } from './pagination'

export type SaleRemittanceRow = { id:number; orderNumber:string; orNumber:string|null; orderedAt:string; customer:{id:number;name:string}|null; paymentMethod:'cash'; transactionType:'SALE'|'MISC'; station:{id:number;name:string}; cashier:{id:number;name:string}; originalEligibleCash:string; confirmedCashPayout:string; heldCash:string; eligibleToRemit:string; totalAmount:string; status:'remitted'|'not_remitted'|'payout_pending'|'nothing_to_remit'; remittedAt:string|null; remittedBy:{id:number;name:string}|null }
export type SaleRemittanceList = { orders:SaleRemittanceRow[]; currentPage:number; lastPage:number; total:number; matchingRange?: MatchingDateRange }
