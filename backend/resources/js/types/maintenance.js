/** @typedef {{ id:number, title:string, priority:string, status:string }} MaintenanceRequest */
export const MAINTENANCE_STATUSES = ['submitted', 'in_progress', 'fixed', 'rejected'];
export const MAINTENANCE_PRIORITIES = ['low', 'normal', 'high', 'urgent'];