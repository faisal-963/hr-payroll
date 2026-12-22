import { reactive } from 'vue';

// The Sanctum token is kept in localStorage so a page refresh keeps the user signed in. The user comes from GET /api/me.
const KEY = 'hr_payroll_token';

/** UI-side checks only, to hide what the user may not do. The API enforces every rule itself. */
export const auth = reactive({
    token: localStorage.getItem(KEY),
    user: null,

    get isLoggedIn() {
        return Boolean(this.token);
    },

    get isHr() {
        return this.user?.role === 'hr';
    },

    /** Sees other people: HR everybody, a manager the people below. */
    get leadsTeam() {
        return this.isHr || Boolean(this.user?.leads_team);
    },

    /** For the name of the role on screen. A manager is not a role of the API: whoever has people below them is one. */
    get role() {
        return !this.isHr && this.leadsTeam ? 'manager' : this.user?.role;
    },

    /** The user as a member of staff. Null for an account that only manages the system. */
    get employeeId() {
        return this.user?.employee_id ?? null;
    },

    setToken(token) {
        this.token = token;
        token ? localStorage.setItem(KEY, token) : localStorage.removeItem(KEY);
        if (!token) this.user = null;
    },
});
