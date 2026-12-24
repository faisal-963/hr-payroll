<script setup>
import { computed, ref, watch, watchEffect } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, query } from './api';
import { auth } from './auth';
import { awaiting, refreshAwaiting } from './awaiting';
import AppShell from './kit/AppShell.vue';
import { t } from './kit/i18n';
import QuickFinder from './kit/QuickFinder.vue';
import ToastHost from './components/ToastHost.vue';

const router = useRouter();
const route = useRoute();
const finder = ref(null);

// Computed, so the menu follows the language, the role and the number of waiting requests.
const sections = computed(() => {
    const link = (to, text, badge) => ({ to, label: text, badge, current: route.meta.menu === to });
    const me = `/employees/${auth.employeeId}`;
    const isMe = route.path === me;

    const main = [link('/', t('nav.home')), link('/requests', t('nav.requests'), awaiting.count)];
    if (auth.employeeId) main.push({ to: me, label: t('nav.me'), current: isMe }, link('/payslips', t('nav.payslips')));
    main.push(link('/policies', t('nav.policies')));

    const groups = [{ links: main }];
    if (auth.leadsTeam) {
        const people = [{ ...link('/employees', t('nav.employees')), current: route.meta.menu === '/employees' && !isMe }];
        const time = [link('/attendance', t('nav.attendance'))];
        if (auth.isHr) {
            people.push(link('/structure', t('nav.structure')), link('/recruitment', t('nav.recruitment')), link('/documents', t('nav.documents')), link('/equipment', t('nav.equipment')));
            time.push(link('/imports', t('nav.imports')), link('/schedule', t('nav.schedule')));
        }
        time.push(link('/reports', t('nav.reports')));
        groups.push({ heading: t('nav.people'), links: people }, { heading: t('nav.time'), links: time });
    }
    if (auth.isHr) {
        groups.push({ heading: t('nav.pay'), links: [link('/payroll', t('nav.payroll')), link('/adjustments', t('nav.adjustments')), link('/settings', t('nav.settings'))] });
    }
    return groups;
});

/** What Ctrl+K offers before and while typing: the "New …" dialogs (see useNewForm.js) and every page of the menu. */
const commands = computed(() => {
    const go = (text, to, hint) => ({ label: text, hint, run: () => router.push(to) });
    const action = (text, to) => go(text, to, t('kinds.action'));
    const actions = ['leave', 'permission', 'overtime', 'advance', 'punch'].map((kind) => action(t(`requests.newKind.${kind}`), `/requests?new=1&kind=${kind}`));
    if (auth.isHr) {
        actions.push(
            action(t('employees.new'), '/employees?new=1'),
            action(t('imports.new'), '/imports'),
            action(t('adjustments.new'), '/adjustments?new=1'),
            action(t('recruitment.new'), '/recruitment?new=1'),
            action(t('equipment.new'), '/equipment?new=1'),
        );
    }
    const pages = sections.value.flatMap((section) => section.links).map((link) => go(link.label, link.to, t('kinds.page')));

    return [...actions, ...pages, { label: t('nav.signOut'), hint: t('kinds.action'), run: logout }];
});

/** Employees matching the term, for those who may see any. */
async function search(term) {
    if (!auth.leadsTeam) return [];
    const { data } = await api.get(`/employees${query({ search: term })}`);
    return data.slice(0, 6).map((person) => ({ label: `${person.name} · ${person.position.title}`, hint: t('kinds.employee'), run: () => router.push(`/employees/${person.id}`) }));
}

watchEffect(() => {
    if (route.meta.title) document.title = `${t(route.meta.title)} · ${t('app.name')}`;
});

// Refreshed on every page change, and after a decision (see RequestList.vue).
watch([() => route.path, () => auth.user], () => (auth.user ? refreshAwaiting() : (awaiting.count = null)), { immediate: true });

async function logout() {
    await api.post('/logout').catch(() => {}); // sign out here even if the server cannot be reached
    auth.setToken(null);
    router.push({ name: 'login' });
}
</script>

<template>
    <!-- The menu layout needs a user, the bare one is for the login and careers pages. In between (just signed out, not at /login yet) nothing is drawn. -->
    <template v-if="auth.user && !route.meta.guest && !route.meta.public">
        <AppShell :name="t('app.name')" :sections="sections" @find="finder.open()">
            <template #account>
                <div class="border-t border-line px-2.5 pt-3">
                    <p class="font-semibold"><bdi>{{ auth.user.name }}</bdi></p>
                    <p class="flex flex-wrap items-center justify-between gap-2 text-sm text-soft">
                        {{ t(`roles.${auth.role}`) }}
                        <button type="button" class="link" @click="logout">{{ t('nav.signOut') }}</button>
                    </p>
                </div>
            </template>
            <RouterView />
        </AppShell>
        <!-- Outside #app, because an open dialog makes everything in #app inert (see Modal.vue). -->
        <Teleport to="body"><QuickFinder ref="finder" :commands="commands" :search="search" /></Teleport>
    </template>
    <RouterView v-else-if="route.meta.guest || route.meta.public" />
    <ToastHost />
</template>
