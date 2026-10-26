import { ROLES } from '~/utils/constants';

/*
|--------------------------------------------------------------------------
| Who is who
|--------------------------------------------------------------------------
| The three roles, spelled out for a human and coloured to match the badges
| elsewhere: the office, the floor leader, the student.
|
| A role is a word in the database ('leader') and a sentence on screen
| ('Floor leader'), and this is the one place that translation lives.
*/
const LABELS = {
    [ROLES.ADMIN]: 'Administrator',
    [ROLES.LEADER]: 'Floor leader',
    [ROLES.STUDENT]: 'Student',
};

const TONES = {
    [ROLES.ADMIN]: 'badge-violet',
    [ROLES.LEADER]: 'badge-sky',
    [ROLES.STUDENT]: 'badge-slate',
};

export function useRoles() {
    const auth = useAuthStore();

    function roleLabel(role) {
        return LABELS[role] || humanise(role || '') || 'Member';
    }

    function roleTone(role) {
        return TONES[role] || 'badge-slate';
    }

    /** The signed-in visitor's role, in words. */
    const myRoleLabel = computed(() => roleLabel(auth.role));

    /** Students may only ever see their own record; the office sees everybody. */
    const seesEveryone = computed(() => auth.isStaff);

    const isAdmin   = computed(() => auth.role === ROLES.ADMIN);
    const isLeader  = computed(() => auth.role === ROLES.LEADER);
    const isStudent = computed(() => auth.role === ROLES.STUDENT);
    const isStaff   = computed(() => auth.role === ROLES.ADMIN || auth.role === ROLES.LEADER);

    return { roleLabel, roleTone, myRoleLabel, seesEveryone, labels: LABELS, isAdmin, isLeader, isStudent, isStaff };
}
