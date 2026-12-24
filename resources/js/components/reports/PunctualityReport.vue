<script setup>
import { computed, ref } from 'vue';
import { useResource } from '../../composables/useResource';
import { downloadCsv } from '../../csv';
import { duration, percent, thisMonth } from '../../format';
import { date, t } from '../../kit/i18n';
import PieceStats from '../../kit/PieceStats.vue';
import MonthNav from '../MonthNav.vue';
import Panel from '../Panel.vue';
import ColumnBars from './ColumnBars.vue';
import ReportPanel from './ReportPanel.vue';

/** Who came late or not at all in a month, and on which days of the week it happens. */
const month = ref(thisMonth());
const report = useResource(() => `/reports/punctuality?month=${month.value}`);

const people = computed(() => report.data?.people ?? []);
const sum = (key) => people.value.reduce((total, row) => total + row[key], 0);
/** The share of the working days on which somebody was there, and on time. */
const onTime = (expected, absent, late) => (expected ? percent(Math.round(((expected - absent - late) / expected) * 100)) : '—');

const stats = computed(() => {
    const loaded = (value) => report.data && value;
    return [
        { label: t('reports.onTime'), value: loaded(onTime(sum('expected_days'), sum('absent_days'), sum('late_days'))) },
        { label: t('reports.lateDays'), value: loaded(sum('late_days')) },
        { label: t('reports.lateTime'), value: loaded(duration(sum('late_minutes'))) },
        { label: t('reports.absentDays'), value: loaded(sum('absent_days')), danger: sum('absent_days') > 0 },
    ];
});

// 1 March 2026 was a Sunday, and 0 is Sunday. Days on which nobody works have nothing to show.
const weekdayName = (weekday) => date(`2026-03-0${weekday + 1}`, { weekday: 'short' });
const weekdays = computed(() =>
    report.data.weekdays
        .filter((day) => day.late + day.absent > 0 || day.weekday < 5)
        .map((day) => ({
            key: day.weekday,
            label: weekdayName(day.weekday),
            text: day.late + day.absent,
            parts: [{ value: day.absent, color: 'var(--danger)' }, { value: day.late, color: 'var(--c)' }],
        })),
);

const exportRows = () =>
    downloadCsv(
        `${t('reports.tabs.punctuality')}-${month.value}`,
        [t('fields.employee'), t('fields.department'), t('reports.workDays'), t('reports.absentDays'), t('reports.lateDays'), t('reports.lateMinutes'), t('reports.earlyMinutes')],
        people.value.map((row) => [row.employee.name, row.department, row.expected_days, row.absent_days, row.late_days, row.late_minutes, row.early_minutes]),
    );
</script>

<template>
    <div class="mb-3"><MonthNav v-model="month" :max="thisMonth()" /></div>
    <PieceStats v-if="!report.error" :stats="stats" class="figures" />
    <Panel v-if="report.data && sum('late_days') + sum('absent_days') > 0" :title="t('reports.byWeekday')" class="mt-1">
        <ColumnBars :columns="weekdays" />
        <p class="mt-4 flex flex-wrap gap-x-6 text-sm">
            <span class="flex items-center gap-2"><i class="size-3" style="background: var(--c)" aria-hidden="true"></i>{{ t('reports.lateDays') }}</span>
            <span class="flex items-center gap-2"><i class="size-3" style="background: var(--danger)" aria-hidden="true"></i>{{ t('reports.absentDays') }}</span>
        </p>
    </Panel>
    <ReportPanel :title="t('reports.byPerson')" :hint="t('reports.punctualityHint')" :report="report" :is-empty="!people.length" :empty="t('reports.nobodyThen')" class="mt-1" @export="exportRows">
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('fields.employee') }}</th>
                        <th>{{ t('fields.department') }}</th>
                        <th class="num">{{ t('reports.absentDays') }}</th>
                        <th class="num">{{ t('reports.lateDays') }}</th>
                        <th class="num">{{ t('reports.lateTime') }}</th>
                        <th class="num">{{ t('reports.earlyTime') }}</th>
                        <th class="num">{{ t('reports.onTime') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in people" :key="row.employee.id">
                        <td><RouterLink :to="`/employees/${row.employee.id}?tab=attendance&month=${month}`" class="link"><bdi>{{ row.employee.name }}</bdi></RouterLink></td>
                        <td class="text-soft"><bdi>{{ row.department }}</bdi></td>
                        <td class="num" :class="row.absent_days ? 'font-semibold text-danger' : 'text-soft'">{{ row.absent_days || '—' }}</td>
                        <td class="num" :class="{ 'text-soft': !row.late_days }">{{ row.late_days || '—' }}</td>
                        <td class="num" :class="{ 'text-soft': !row.late_minutes }">{{ row.late_minutes ? duration(row.late_minutes) : '—' }}</td>
                        <td class="num" :class="{ 'text-soft': !row.early_minutes }">{{ row.early_minutes ? duration(row.early_minutes) : '—' }}</td>
                        <td class="num font-semibold">{{ onTime(row.expected_days, row.absent_days, row.late_days) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </ReportPanel>
</template>
