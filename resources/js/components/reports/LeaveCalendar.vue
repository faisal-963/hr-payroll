<script setup>
import { computed, ref, watch } from 'vue';
import { addMonths, date, isolate, leftToRight, thisMonth, toDateInput, weekday } from '../../format';
import { t } from '../../kit/i18n';
import { codes, label } from '../../labels';
import { useResource } from '../../composables/useResource';
import EmptyState from '../EmptyState.vue';
import LoadError from '../LoadError.vue';
import MonthNav from '../MonthNav.vue';
import Panel from '../Panel.vue';
import Skeleton from '../Skeleton.vue';

/** Who is away and when: a column for each day of the month, a row for each person, a bar for each leave. */
const month = ref(thisMonth());
const calendar = useResource(() => `/reports/leave-calendar?month=${month.value}`);

// On a narrow screen the month scrolls sideways: start at today.
const todayCell = ref(null);
watch(todayCell, (cell) => cell?.scrollIntoView({ inline: 'center', block: 'nearest' }));

const COLORS = { annual: 'a', sick: 'b', special: 'c', unpaid: 'd' }; // the piece colours of kit.css
const today = toDateInput(new Date());

const days = computed(() => {
    const end = addMonths(month.value, 1);
    const list = [];
    for (let day = new Date(`${month.value}-01T00:00`); toDateInput(day) < `${end}-01`; day.setDate(day.getDate() + 1)) list.push(toDateInput(day));
    return list;
});
const holiday = (day) => calendar.meta?.holidays.find((h) => h.date === day)?.name;

/** Where a bar starts and ends. Column 1 holds the names, so the first of the month is column 2. */
function columns(leave) {
    const first = leave.starts_on < days.value[0] ? 0 : days.value.indexOf(leave.starts_on);
    const last = leave.ends_on > days.value.at(-1) ? days.value.length - 1 : days.value.indexOf(leave.ends_on);
    return `${first + 2} / ${last + 3}`;
}

function describe(leave) {
    const pending = leave.status === 'pending' ? ` (${label('requestStatuses', 'pending')})` : '';
    return `${label('leaveTypes', leave.type)}${pending}: ${date(leave.starts_on)} – ${date(leave.ends_on)}`;
}

const awayToday = computed(() =>
    calendar.data
        .filter(({ leaves }) => leaves.some((leave) => leave.status === 'approved' && leave.starts_on <= today && today <= leave.ends_on))
        .map(({ employee }) => isolate(employee.name)),
);
</script>

<template>
    <Panel :title="t('reports.tabs.calendar')">
        <template #actions><MonthNav v-model="month" /></template>
        <LoadError v-if="calendar.error" :error="calendar.error" @retry="calendar.load" />
        <Skeleton v-else-if="!calendar.data" class="h-64 w-full" />
        <EmptyState v-else-if="!calendar.data.length" :title="t('reports.nobodyAway')" />
        <template v-else>
            <p v-if="month === thisMonth()" class="mb-3">
                {{ awayToday.length ? t('reports.awayToday', { names: awayToday.join(t('common.comma')) }) : t('reports.allHere') }}
            </p>

            <div class="table-scroll">
                <div class="calendar" :style="{ '--days': days.length }" role="table" :aria-label="t('reports.tabs.calendar')">
                    <div class="row head" role="row">
                        <span class="name" role="columnheader">{{ t('fields.employee') }}</span>
                        <span v-for="day in days" :key="day" :ref="(cell) => day === today && (todayCell = cell)" class="day" :class="{ today: day === today, holiday: holiday(day) }" :title="holiday(day) ?? weekday(day)" role="columnheader">{{ Number(day.slice(8)) }}</span>
                    </div>
                    <div v-for="{ employee, leaves } in calendar.data" :key="employee.id" class="row" role="row">
                        <span class="name" role="rowheader"><RouterLink :to="`/employees/${employee.id}?tab=requests`" class="link"><bdi>{{ employee.name }}</bdi></RouterLink></span>
                        <span
                            v-for="leave in leaves"
                            :key="leave.id"
                            class="leave"
                            :class="{ hatch: leave.status === 'pending' }"
                            :style="{ gridColumn: columns(leave), '--color': `var(--${COLORS[leave.type]})`, '--text': `var(--on-${COLORS[leave.type]})` }"
                            :title="describe(leave)"
                            role="cell"
                        >
                            <span class="sr-only">{{ describe(leave) }}</span>
                            <span v-if="leave.starts_on !== leave.ends_on" aria-hidden="true">{{ leftToRight(`${Number(leave.starts_on.slice(8))}–${Number(leave.ends_on.slice(8))}`) }}</span>
                        </span>
                    </div>
                </div>
            </div>

            <ul class="mt-4 flex flex-wrap gap-x-5 gap-y-1 text-sm">
                <li v-for="type in codes('leaveTypes')" :key="type" class="flex items-center gap-2"><i class="key" :style="{ background: `var(--${COLORS[type]})` }"></i>{{ label('leaveTypes', type) }}</li>
                <li class="flex items-center gap-2"><i class="key hatch border border-line"></i>{{ label('requestStatuses', 'pending') }}</li>
            </ul>
        </template>
    </Panel>
</template>

<style scoped>
.calendar { min-width: 51rem; }
.row { display: grid; grid-template-columns: 9rem repeat(var(--days), 1fr); align-items: center; min-height: 2.4rem; border-block-end: 1px solid var(--line); }
.head { color: var(--soft); font-size: .875rem; }
.name { grid-column: 1; position: sticky; inset-inline-start: 0; z-index: 1; align-self: stretch; display: flex; align-items: center; padding-inline-end: .5rem; background: var(--panel); }
.day { text-align: center; font-variant-numeric: tabular-nums; }
.day.holiday { color: var(--danger); }
.day.today { background: var(--p); color: var(--on-p); font-weight: 600; }
.leave { grid-row: 1; margin-inline: 1px; height: 1.6rem; overflow: hidden; text-align: center; font-size: .8rem; line-height: 1.6rem; white-space: nowrap; background-color: var(--color); color: var(--text); }
.leave.hatch { --h: var(--color); background-color: transparent; color: var(--ink); border: 1px solid var(--color); line-height: 1.5rem; }
.key { width: 1.1rem; height: 1.1rem; }
</style>
