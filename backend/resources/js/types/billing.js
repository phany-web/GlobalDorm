/** @typedef {{ id:number, bill_number:string, total_due:number, remaining_balance:number, status:string }} Bill */
export const BILL_STATUSES = ['unpaid', 'partial', 'paid', 'overdue'];