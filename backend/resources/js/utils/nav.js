// `key` is looked up through i18n (see resources/js/i18n); `label` is the
// English fallback and is also used as a stable identifier in some layouts.
export const adminMenu = [
  { key: 'nav.dashboard', label: 'Dashboard', to: '/admin/dashboard', icon: 'LayoutDashboard' },
  { key: 'nav.chat', label: 'Chat', to: '/admin/chat', icon: 'Comments' },
  { key: 'nav.meetings', label: 'Meetings', to: '/admin/meetings', icon: 'CalendarCheck' },
  { key: 'nav.approvals', label: 'Approvals', to: '/admin/approvals', icon: 'UserCheck' },
  { key: 'nav.students', label: 'Students', to: '/admin/students', icon: 'Users' },
  { key: 'nav.leaders', label: 'Leaders', to: '/admin/leaders', icon: 'UserCog' },
  { key: 'nav.dormitories', label: 'Dormitories', to: '/admin/dormitories', icon: 'Building2' },
  { key: 'nav.buildings', label: 'Buildings', to: '/admin/buildings', icon: 'Home' },
  { key: 'nav.floors', label: 'Floors', to: '/admin/floors', icon: 'Layers' },
  { key: 'nav.rooms', label: 'Rooms', to: '/admin/rooms', icon: 'DoorOpen' },
  { key: 'nav.beds', label: 'Beds', to: '/admin/beds', icon: 'BedDouble' },
  { key: 'nav.assignments', label: 'Assignments', to: '/admin/assignments', icon: 'ClipboardList' },
  { key: 'nav.billing', label: 'Billing', to: '/admin/billing', icon: 'Receipt' },
  { key: 'nav.payments', label: 'Payments', to: '/admin/payments', icon: 'CreditCard' },
  { key: 'nav.maintenance', label: 'Maintenance', to: '/admin/maintenance', icon: 'Wrench' },
  { key: 'nav.announcements', label: 'Announcements', to: '/admin/announcements', icon: 'Megaphone' },
  { key: 'nav.documents', label: 'Documents', to: '/admin/documents', icon: 'FileText' },
  { key: 'nav.reports', label: 'Reports', to: '/admin/reports', icon: 'BarChart3' },
  { key: 'nav.settings', label: 'Settings', to: '/admin/settings', icon: 'Settings' },
  { key: 'nav.notifications', label: 'Notifications', to: '/admin/notifications', icon: 'Bell' },
  { key: 'nav.profile', label: 'Profile', to: '/admin/profile', icon: 'User' },
];

export const leaderMenu = [
  { key: 'nav.dashboard', label: 'Dashboard', to: '/leader/dashboard', icon: 'LayoutDashboard' },
  { key: 'nav.chat', label: 'Chat', to: '/leader/chat', icon: 'Comments' },
  { key: 'nav.meetings', label: 'Meetings', to: '/leader/meetings', icon: 'CalendarCheck' },
  { key: 'nav.students', label: 'Students', to: '/leader/students', icon: 'Users' },
  { key: 'nav.rooms', label: 'Rooms', to: '/leader/rooms', icon: 'DoorOpen' },
  { key: 'nav.beds', label: 'Beds', to: '/leader/beds', icon: 'BedDouble' },
  { key: 'nav.billing', label: 'Billing', to: '/leader/billing', icon: 'Receipt' },
  { key: 'nav.payments', label: 'Payments', to: '/leader/payments', icon: 'CreditCard' },
  { key: 'nav.maintenance', label: 'Maintenance', to: '/leader/maintenance', icon: 'Wrench' },
  { key: 'nav.announcements', label: 'Announcements', to: '/leader/announcements', icon: 'Megaphone' },
  { key: 'nav.reports', label: 'Reports', to: '/leader/reports', icon: 'BarChart3' },
  { key: 'nav.notifications', label: 'Notifications', to: '/leader/notifications', icon: 'Bell' },
  { key: 'nav.profile', label: 'Profile', to: '/leader/profile', icon: 'User' },
];

export const studentMenu = [
  { key: 'nav.dashboard', label: 'Dashboard', to: '/student/dashboard', icon: 'LayoutDashboard' },
  { key: 'nav.chat', label: 'Chat', to: '/student/chat', icon: 'Comments' },
  { key: 'nav.meetings', label: 'Meetings', to: '/student/meetings', icon: 'CalendarCheck' },
  { key: 'nav.myRoom', label: 'My Room', to: '/student/room', icon: 'Home' },
  { key: 'nav.billing', label: 'Billing', to: '/student/billing', icon: 'Receipt' },
  { key: 'nav.payments', label: 'Payments', to: '/student/payments', icon: 'CreditCard' },
  { key: 'nav.maintenance', label: 'Maintenance', to: '/student/maintenance', icon: 'Wrench' },
  { key: 'nav.documents', label: 'Documents', to: '/student/documents', icon: 'FileText' },
  { key: 'nav.notifications', label: 'Notifications', to: '/student/notifications', icon: 'Bell' },
  { key: 'nav.profile', label: 'Profile', to: '/student/profile', icon: 'User' },
];
