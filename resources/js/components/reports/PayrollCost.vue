<script setup>
import { computed, ref } from 'vue';
import { auth } from '../../auth';
import { useResource } from '../../composables/useResource';
import { downloadCsv } from '../../csv';
import { leftToRight, longMonth, money, month as monthName, number, thisMonth } from '../../format';
import { t } from '../../kit/i18n';
import PieceBar from '../../kit/PieceBar.vue';
import MonthNav from '../MonthNav.vue';
import Panel from '../Panel.vue';
import ColumnBars from './ColumnBars.vue';
import ReportPanel from './ReportPanel.vue';

/** What the salaries cost, department by department, compared with the month before. */
const month = ref(thisMonth());
const report = useResource(() => `/reports/payroll-cost?month=${month.value}`);

const total = computed(() => report.data.departments.reduce((sum, row) => sum + Number(row.cost), 0));
const share = (row) => (total.value ? (Number(row.cost) / total.value) * 100 : 0);
const change = (row) => (row.before === null ? null : Number(row.cost) - Number(row.before));
const signed = (value) => leftToRight(`${value > 0 ? '+' : ''}${money(value)}`);

const months = computed(() =>
    report.data.months.map((row) => ({
        key: row.month,
        label: monthName(row.month, false),
        text: number(row.cost, { notation: 'compact', maximumFractionDigits: 1 }),
        note: t('reports.people', { n: row.people }),
        parts: [{ value: Number(row.cost), color: row.month === month.value ? 'var(--p)' : 'var(--d)' }],
    })),
);

const exportRows = () =>
    downloadCsv(
        `${t('reports.tabs.cost')}-${month.value}`,
        [t('fields.department'), t('nav.employees'), t('reports.overtime'), t('reports.bonuses'), t('reports.cost'), t('reports.monthBefore')],
        report.data.departments.map((row) => [row.name, row.people, row.overtime, row.bonus, row.cost, row.before]),
    );
</script>

<template>
    <div class="mb-3"><MonthNav v-model="month" :max="thisMonth()" /></div>
    <ReportPanel
        :title="`${t('reports.costOf', { month: longMonth(month) })} (${auth.user.currency})`"
        :hint="t('reports.costHint')"
        :report="report"
        :is-empty="report.data?.departments.length === 0"
        :empty="t('reports.beforePayroll')"
        @export="exportRows"
    >
        <p class="mb-4 text-3xl font-bold tabular-nums">{{ money(total) }}</p>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('fields.department') }}</th>
                        <th class="num">{{ t('nav.employees') }}</th>
                        <th class="num">{{ t('reports.overtime') }}</th>
                        <th class="num">{{ t('reports.bonuses') }}</th>
                        <th class="num">{{ t('reports.cost') }}</th>
                        <th class="num">{{ t('reports.change') }}</th>
                        <th class="w-40"><span class="sr-only">{{ t('reports.share') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in report.data.departments" :key="row.name">
                        <td class="font-semibold"><bdi>{{ row.name }}</bdi></td>
                        <td class="num">{{ row.people }}</td>
                        <td class="num" :class="{ 'text-soft': !Number(row.overtime) }">{{ Number(row.overtime) ? money(row.overtime) : '—' }}</td>
                        <td class="num" :class="{ 'text-soft': !Number(row.bonus) }">{{ Number(row.bonus) ? money(row.bonus) : '—' }}</td>
                        <td class="num font-semibold">{{ money(row.cost) }}</td>
                        <td class="num text-soft">{{ change(row) === null ? '—' : signed(change(row)) }}</td>
                        <td><PieceBar :percent="share(row)" :label="`${Math.round(share(row))}%`" /></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </ReportPanel>
    <Panel v-if="report.data?.months.length > 1" :title="t('reports.lastMonths')" class="mt-1"><ColumnBars :columns="months" /></Panel>
</template>
