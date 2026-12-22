<script setup>
import { computed, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { query } from '../api';
import { auth } from '../auth';
import { date, duration, thisMonth } from '../format';
import { t } from '../kit/i18n';
import { label } from '../labels';
import { useList } from '../composables/useList';
import Badge from '../components/Badge.vue';
import DepartmentSelect from '../components/DepartmentSelect.vue';
import EmptyState from '../components/EmptyState.vue';
import Hint from '../components/Hint.vue';
import LoadError from '../components/LoadError.vue';
import MonthNav from '../components/MonthNav.vue';
import PageHeader from '../components/PageHeader.vue';
import Pagination from '../components/Pagination.vue';
import Panel from '../components/Panel.vue';
import SearchInput from '../components/SearchInput.vue';
import Skeleton from '../components/Skeleton.vue';

/** The month of everybody at a glance: one row per person, one small cell per day. */
const props = defineProps({ month: String });
const router = useRouter();

const month = ref(props.month ?? thisMonth());
const search = ref('');
const departmentId = ref('');
watch(month, (value) => router.replace(`/attendance${query({ month: value })}`));

const list = useList('/attendance', () => ({ month: month.value, search: search.value, department_id: departmentId.value }));
const dates = computed(() => list.rows[0]?.days.map((day) => day.date) ?? []);

/** Late gets its own look, although the API calls it present. */
const look = (day) => (['present', 'working'].includes(day.status) && day.late ? 'late' : day.status);
const LEGEND = ['present', 'late', 'absent', 'incomplete', 'leave', 'holiday', 'rest'];
const wordFor = (state) => (state === 'late' ? t('attendance.late') : label('dayStatuses', state));

function describe(day) {
    const parts = [date(day.date), wordFor(look(day))];
    if (day.late) parts.push(duration(day.late));
    if (day.overtime) parts.push(`${t('attendance.overtime')} ${duration(day.overtime)}`);
    return parts.join(' · ');
}
</script>

<template>
    <PageHeader :title="t('nav.attendance')" :subtitle="t('attendance.subtitle')">
        <RouterLink v-if="auth.isHr" to="/imports" class="btn">{{ t('imports.new') }}</RouterLink>
    </PageHeader>
    <Hint id="grid">{{ t('attendance.hint') }}</Hint>

    <Panel>
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <MonthNav v-model="month" />
            <SearchInput v-model="search" :placeholder="t('employees.searchName')" :aria-label="t('employees.searchName')" class="max-w-52" />
            <DepartmentSelect v-if="auth.isHr" v-model="departmentId" class="max-w-52" />
            <Badge v-if="list.meta?.is_closed">{{ t('attendance.closed') }}</Badge>
        </div>

        <LoadError v-if="list.error" :error="list.error" what="attendance" @retry="list.load" />
        <EmptyState v-else-if="!list.loading && !list.rows.length" :title="t('empty.filtered')" />
        <Skeleton v-else-if="!list.rows.length" class="h-96 w-full" />
        <template v-else>
            <div class="table-scroll" :aria-busy="list.loading">
                <table class="grid-table" :class="list.loading ? 'opacity-60' : ''">
                    <thead>
                        <tr>
                            <th class="name">{{ t('fields.name') }}</th>
                            <th v-for="day in dates" :key="day" :title="date(day)" :class="{ today: day === new Date().toLocaleDateString('en-CA') }">{{ Number(day.slice(8)) }}</th>
                            <th class="total">{{ t('attendance.absent') }}</th>
                            <th class="total">{{ t('attendance.late') }}</th>
                            <th class="total">{{ t('attendance.overtime') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="person in list.rows" :key="person.id">
                            <th scope="row" class="name">
                                <RouterLink :to="`/employees/${person.id}?tab=attendance&month=${month}`" class="quiet-link"><bdi>{{ person.name }}</bdi></RouterLink>
                            </th>
                            <td v-for="day in person.days" :key="day.date">
                                <span class="day" :class="look(day)" :title="describe(day)"><span class="sr-only">{{ wordFor(look(day)) }}</span></span>
                            </td>
                            <td class="total" :class="person.totals.absent ? 'text-danger' : 'text-soft'">{{ person.totals.absent || '—' }}</td>
                            <td class="total" :class="person.totals.late_minutes + person.totals.early_minutes ? '' : 'text-soft'">
                                {{ person.totals.late_minutes + person.totals.early_minutes ? duration(person.totals.late_minutes + person.totals.early_minutes) : '—' }}
                            </td>
                            <td class="total" :class="person.totals.overtime_minutes + person.totals.rest_overtime_minutes ? '' : 'text-soft'">
                                {{ person.totals.overtime_minutes + person.totals.rest_overtime_minutes ? duration(person.totals.overtime_minutes + person.totals.rest_overtime_minutes) : '—' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-sm text-soft">
                <li v-for="state in LEGEND" :key="state" class="flex items-center gap-1.5"><span class="day size-4!" :class="state" aria-hidden="true"></span>{{ wordFor(state) }}</li>
            </ul>
            <Pagination :meta="list.meta" @change="list.goTo" />
        </template>
    </Panel>
</template>

<style scoped>
.grid-table { width: 100%; border-spacing: 2px; border-collapse: separate; font-size: .875rem; }
.grid-table th { font-weight: 400; color: var(--soft); font-variant-numeric: tabular-nums; }
.grid-table td, .grid-table th { padding: 0; text-align: center; white-space: nowrap; }
/* The names stay while the days scroll. */
.grid-table .name { position: sticky; inset-inline-start: 0; z-index: 1; background: var(--panel); padding-inline-end: .75rem; text-align: start; }
.grid-table tbody .name { color: var(--ink); font-weight: 600; }
.grid-table .total { padding-inline-start: .75rem; }
.grid-table .today { background: var(--ink); color: var(--paper); font-weight: 600; }

/* Shape as well as colour: full = here, half = late, hollow = absent, corner = one fingerprint, hatched = leave. */
.day { display: block; min-width: 1.05rem; height: 1.6rem; background: color-mix(in srgb, var(--line) 45%, transparent); }
.day.present, .day.working { background: var(--act); }
.day.late { background: linear-gradient(to top, var(--act) 50%, var(--warn) 50%); }
.day.absent { background: transparent; box-shadow: inset 0 0 0 3px var(--danger); }
.day.incomplete { background: linear-gradient(135deg, var(--warn) 50%, color-mix(in srgb, var(--warn) 25%, transparent) 50%); }
.day.leave { background: repeating-linear-gradient(135deg, var(--p) 0 3px, transparent 3px 6px); }
.day.holiday { background: color-mix(in srgb, var(--p) 30%, transparent); }
.day.upcoming, .day.not_employed { background: transparent; box-shadow: inset 0 -1px var(--line); }
</style>
