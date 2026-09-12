/** @typedef {{ id:number, payment_number:string, amount:number, currency:'USD'|'KHR' }} Payment */
export const PAYMENT_STATUSES = ['pending', 'completed', 'failed', 'refunded'];