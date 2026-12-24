<script setup>
import { computed } from 'vue';
import { auth } from '../auth';
import { awaiting } from '../awaiting';
import { date, dateTime, duration, isolate, longMonth } from '../format';
import { t } from '../kit/i18n';
import PieceStats from '../kit/PieceStats.vue';
import { label } from '../labels';
import { useResource } from '../composables/useResource';
import Badge from '../components/Badge.vue';
import EmptyState from '../components/EmptyState.vue';
import ExpiryBadge from '../components/ExpiryBadge.vue';
import Hint from '../components/Hint.vue';
import LoadError from '../components/LoadError.vue';
import MyDay from '../components/MyDay.vue';
import PageHeader from '../components/PageHeader.vue';
import Panel from '../components/Panel.vue';
import RequestList from '../components/RequestList.vue';
import Skeleton from '../components/Skeleton.vue';

/** What needs somebody today. People without a team only see their own part. */
const home = useResource(() => '/dashboard');
const team = computed(() => home.data?.team);
const hr = computed(() => home.data?.hr);

const greeting = computed(() => {
    const hour = new Date().getHours();
    return t(`home.${hour < 12 ? 'morning' : hour < 18 ? 'afternoon' : 'evening'}`, { name: isolate(auth.user.name.split(' ')[0]) });
});

const stats = computed(() => {
    const today = team.value?.today;
    return [
        { label: t('home.here'), value: today && today.here + today.late, note: team.value && t('home.of', { count: team.value.headcount }), to: '/attendance' },
        { label: t('home.late'), value: today?.late },
        { label: t('home.missing'), value: today?.missing, danger: today?.missing > 0 },
        { label: t('home.leave'), value: today?.leave },
        { label: t('home.awaiting'), value: awaiting.count, to: '/requests' },
    ];
});

const STATES = { late: 'warn', missing: 'danger', leave: 'piece' };
const stateText = (person) => (person.state === 'late' ? t('home.lateBy', { time: duration(person.late) }) : person.state === 'leave' ? label('leaveTypes', person.leave_type) : t('home.missing'));
</script>

<template>
    <PageHeader :title="greeting" :subtitle="date(new Date().toISOString())">
        <RouterLink to="/requests?new=1" class="btn">{{ t('requests.new') }}</RouterLink>
    </PageHeader>
    <div v-if="auth.leadsTeam" class="hidden lg:block"><Hint id="finder">{{ t('home.hint') }}</Hint></div>

    <LoadError v-if="home.error" :error="home.error" @retry="home.load" />
    <Skeleton v-else-if="!home.data" class="h-64 w-full" />
    <template v-else>
        <RouterLink v-if="hr?.can_close" :to="`/payroll/${hr.next_to_close}`" class="notice notice-act mb-3 flex flex-wrap justify-between gap-2">
            {{ t('home.canClose', { month: longMonth(hr.next_to_close) }) }} <span class="link">{{ t('payroll.review') }}</span>
        </RouterLink>
        <RouterLink v-if="hr?.equipment_to_collect" to="/equipment?show=collect" class="notice mb-3 flex flex-wrap justify-between gap-2">
            {{ t('home.toCollect', { n: hr.equipment_to_collect }) }} <span class="link">{{ t('nav.equipment') }}</span>
        </RouterLink>
        <PieceStats v-if="team" :stats="stats" class="figures" />
        <MyDay v-if="home.data.mine" :mine="home.data.mine" :first="!team" />

        <Panel v-if="team && awaiting.count" :title="t('home.awaitingTitle')" class="mt-1">
            <RequestList :filters="{ awaiting: true }" show-employee what="awaiting" />
        </Panel>

        <Panel v-if="!team && home.data.mine" :title="t('home.myRequests')" class="mt-1">
            <RequestList :filters="{ employee_id: auth.employeeId }" />
        </Panel>

        <div v-if="team" class="mt-1 grid items-start gap-1 lg:grid-cols-2">
            <Panel :title="t('home.away')">
                <EmptyState v-if="!team.away.length" :title="t('home.allHere')" />
                <ul v-else>
                    <li v-for="person in team.away" :key="person.id" class="row">
                        <RouterLink :to="`/employees/${person.id}?tab=attendance`" class="link"><bdi>{{ person.name }}</bdi></RouterLink>
                        <Badge :tone="STATES[person.state]">{{ stateText(person) }}</Badge>
                    </li>
                </ul>
            </Panel>
            <Panel :title="t('home.toFix')">
                <EmptyState v-if="!team.to_fix.length" :title="t('home.nothingToFix')" />
                <ul v-else>
                    <li v-for="row in team.to_fix" :key="`${row.employee.id}${row.date}`" class="row">
                        <RouterLink :to="`/employees/${row.employee.id}?tab=attendance&month=${row.date.slice(0, 7)}`" class="link"><bdi>{{ row.employee.name }}</bdi></RouterLink>
                        <span class="text-soft">{{ date(row.date) }} · {{ t('home.onlyOne', { time: row.at }) }}</span>
                    </li>
                </ul>
                <p v-if="team.to_fix_count > team.to_fix.length" class="mt-2 text-sm text-soft">{{ t('home.more', { count: team.to_fix_count - team.to_fix.length }) }}</p>
            </Panel>
            <template v-if="hr">
                <Panel :title="t('home.documents')">
                    <EmptyState v-if="!hr.documents.length" :title="t('home.noDocuments')" />
                    <ul v-else>
                        <li v-for="row in hr.documents" :key="row.id" class="row">
                            <span><RouterLink :to="`/employees/${row.employee.id}`" class="link"><bdi>{{ row.employee.name }}</bdi></RouterLink> <span class="text-soft"><bdi>{{ row.type.name }}</bdi></span></span>
                            <ExpiryBadge :days="row.days_left" />
                        </li>
                    </ul>
                </Panel>
                <Panel :title="t('home.interviews')">
                    <template #actions><RouterLink to="/recruitment" class="link">{{ t('recruitment.openCount', { n: hr.open_vacancies }) }}</RouterLink></template>
                    <EmptyState v-if="!hr.interviews.length" :title="t('home.noInterviews')" />
                    <ul v-else>
                        <li v-for="row in hr.interviews" :key="row.id" class="row">
                            <span><RouterLink :to="`/recruitment/${row.vacancy_id}`" class="link"><bdi>{{ row.name }}</bdi></RouterLink> <span class="text-soft"><bdi>{{ row.position }}</bdi></span></span>
                            <span class="text-soft">{{ dateTime(row.interview_at) }}</span>
                        </li>
                    </ul>
                </Panel>
            </template>
        </div>
    </template>
</template>

<style scoped>
.row { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: .1rem .75rem; padding: .5rem 0; border-block-end: 1px solid var(--line); }
.row:last-child { border: 0; }
</style>
