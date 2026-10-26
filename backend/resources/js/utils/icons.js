/*
|--------------------------------------------------------------------------
| Icons by name
|--------------------------------------------------------------------------
| The menus in utils/constants.js carry an icon *name* ('LayoutDashboard'),
| because they are plain data. This is the one place those names are turned
| into components, so a menu entry and its drawing stay in step - add an icon
| here and it can be used from the data file straight away.
|
| Pages import the handful of icons they draw directly from '@lucide/vue',
| which the bundler can tree-shake; this map is only for the dynamic cases
| (the sidebar, the account menu, the command palette).
*/
import {
    BarChart3,
    Bell,
    Building2,
    CalendarCheck,
    CircleUser,
    Cpu,
    CreditCard,
    Database,
    DoorOpen,
    FileText,
    KeyRound,
    LayoutDashboard,
    Megaphone,
    MessageSquare,
    Receipt,
    Settings,
    ShieldAlert,
    ShieldCheck,
    Sparkles,
    Terminal,
    Users,
    UserPlus,
    UserCheck,
    Wrench,
} from '@lucide/vue';

export const ICONS = {
    BarChart3,
    Bell,
    Building2,
    CalendarCheck,
    CircleUser,
    Cpu,
    CreditCard,
    Database,
    DoorOpen,
    FileText,
    KeyRound,
    LayoutDashboard,
    Megaphone,
    MessageSquare,
    Receipt,
    Settings,
    ShieldAlert,
    ShieldCheck,
    Sparkles,
    Terminal,
    Users,
    UserPlus,
    UserCheck,
    Wrench,
};

/** The component for a name, or Sparkles when the name is not in the map. */
export function icon(name) {
    return ICONS[name] || Sparkles;
}
