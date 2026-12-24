import { createRouter, createWebHistory } from 'vue-router';
import { api } from './api';
import { auth } from './auth';
import { toast } from './toast';
import DashboardPage from './pages/DashboardPage.vue';
import EmployeePage from './pages/EmployeePage.vue';
import ForbiddenPage from './pages/ForbiddenPage.vue';
import LoginPage from './pages/LoginPage.vue';
import RequestsPage from './pages/RequestsPage.vue';

const hr = () => auth.isHr;
const lead = () => auth.leadsTeam;
const pick = (allowed, value) => (allowed.includes(value) ? value : allowed[0]);
const oneOf = (allowed) => (route) => ({ tab: pick(allowed, route.query.tab) });
const showOneOf = (allowed) => (route) => ({ show: pick(allowed, route.query.show) });

/**
 * `props` hands URL parts to the page as props, so pages do not read the route themselves.
 * meta.title: the text key of the browser tab, translated in App.vue. meta.menu: the sidebar link to highlight. meta.allowed: who may open the page. meta.public: open without signing in.
 * Pages that only HR or managers open are loaded when they are needed, so everybody else downloads less.
 */
const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/login', name: 'login', component: LoginPage, meta: { guest: true, title: 'titles.login' } },
        { path: '/careers', component: () => import('./pages/CareersPage.vue'), meta: { public: true, title: 'careers.title' } },
        { path: '/', component: DashboardPage, meta: { title: 'nav.home', menu: '/' } },
        { path: '/requests', component: RequestsPage, props: ({ query }) => ({ tab: query.tab, kind: query.kind, day: query.day, time: query.time }), meta: { title: 'nav.requests', menu: '/requests' } },
        { path: '/payslips', component: () => import('./pages/PayslipsPage.vue'), meta: { title: 'nav.payslips', menu: '/payslips' } },
        {
            path: '/employees/:id(\\d+)',
            component: EmployeePage,
            props: (route) => ({ id: Number(route.params.id), ...oneOf(['info', 'attendance', 'requests'])(route), month: route.query.month }),
            meta: { title: 'titles.employee', menu: '/employees' },
        },

        { path: '/employees', component: () => import('./pages/EmployeesPage.vue'), meta: { title: 'nav.employees', menu: '/employees', allowed: lead } },
        {
            path: '/attendance',
            component: () => import('./pages/AttendancePage.vue'),
            props: (route) => ({ month: route.query.month }),
            meta: { title: 'nav.attendance', menu: '/attendance', allowed: lead },
        },

        { path: '/policies', component: () => import('./pages/PoliciesPage.vue'), meta: { title: 'nav.policies', menu: '/policies' } },
        { path: '/reports', component: () => import('./pages/ReportsPage.vue'), props: (route) => ({ tab: route.query.tab }), meta: { title: 'nav.reports', menu: '/reports', allowed: lead } },
        { path: '/documents', component: () => import('./pages/DocumentsPage.vue'), props: oneOf(['checklist', 'types']), meta: { title: 'nav.documents', menu: '/documents', allowed: hr } },
        { path: '/equipment', component: () => import('./pages/EquipmentPage.vue'), props: showOneOf(['all', 'out', 'store', 'collect']), meta: { title: 'nav.equipment', menu: '/equipment', allowed: hr } },
        { path: '/structure', component: () => import('./pages/StructurePage.vue'), props: oneOf(['departments', 'people']), meta: { title: 'nav.structure', menu: '/structure', allowed: hr } },
        { path: '/recruitment', component: () => import('./pages/RecruitmentPage.vue'), meta: { title: 'nav.recruitment', menu: '/recruitment', allowed: hr } },
        { path: '/recruitment/:id(\\d+)', component: () => import('./pages/VacancyPage.vue'), props: true, meta: { title: 'titles.vacancy', menu: '/recruitment', allowed: hr } },
        { path: '/imports', component: () => import('./pages/ImportsPage.vue'), meta: { title: 'nav.imports', menu: '/imports', allowed: hr } },
        { path: '/schedule', component: () => import('./pages/SchedulePage.vue'), props: oneOf(['shifts', 'assignments', 'holidays']), meta: { title: 'nav.schedule', menu: '/schedule', allowed: hr } },
        { path: '/payroll', component: () => import('./pages/PayrollsPage.vue'), meta: { title: 'nav.payroll', menu: '/payroll', allowed: hr } },
        { path: '/payroll/:month(\\d{4}-\\d{2})', component: () => import('./pages/PayrollPage.vue'), props: true, meta: { title: 'nav.payroll', menu: '/payroll', allowed: hr } },
        { path: '/adjustments', component: () => import('./pages/AdjustmentsPage.vue'), props: (route) => ({ month: route.query.month }), meta: { title: 'nav.adjustments', menu: '/adjustments', allowed: hr } },
        { path: '/settings', component: () => import('./pages/SettingsPage.vue'), meta: { title: 'nav.settings', menu: '/settings', allowed: hr } },

        { path: '/forbidden', name: 'forbidden', component: ForbiddenPage, meta: { title: 'titles.forbidden' } },
        { path: '/:pathMatch(.*)*', redirect: '/' },
    ],
    scrollBehavior: (to, from, savedPosition) => (to.path === from.path ? undefined : (savedPosition ?? { top: 0 })),
});

// Every page except the login and careers pages needs a token; some also need a role.
router.beforeEach(async (to) => {
    if (to.meta.public) return true;
    if (to.meta.guest) return auth.isLoggedIn ? '/' : true;
    const login = { name: 'login', query: to.fullPath === '/' ? {} : { redirect: to.fullPath } };
    if (!auth.isLoggedIn) return login;

    // After a refresh we only have the token, so fetch the user first.
    if (!auth.user) {
        try {
            auth.user = (await api.get('/me')).data;
        } catch (e) {
            // Also drop the token when the server is down: with a token but no user, the login page would send us back here forever.
            auth.setToken(null);
            toast.error(e.message);
            return login;
        }
    }

    if (to.meta.allowed && !to.meta.allowed()) return { name: 'forbidden' };
});

// A new version was published while this tab was open, so the file of the page is gone: load the app again, at the page asked for.
router.onError((error, to) => {
    if (/dynamically imported module|importing a module/i.test(error.message)) window.location.assign(to.fullPath);
});

export default router;
