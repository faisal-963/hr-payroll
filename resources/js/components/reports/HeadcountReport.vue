<script setup>
import { computed } from 'vue';
import { useResource } from '../../composables/useResource';
import { downloadCsv } from '../../csv';
import { date, leftToRight, month as monthName, percent } from '../../format';
import { t } from '../../kit/i18n';
import PieceStats from '../../kit/PieceStats.vue';
import Badge from '../Badge.vue';
import EmptyState from '../EmptyState.vue';
import Panel from '../Panel.vue';
import ColumnBars from './ColumnBars.vue';
import ReportPanel from './ReportPanel.vue';

/** How the team grew or shrank in the last twelve months. */
const report = useResource(() => '/reports/headcount');

const stats = computed(() => {
    const totals = report.data?.totals;
    return [
        { label: t('reports.today'), value: report.data?.months.at(-1).people },
        { label: t('reports.joined'), value: totals?.joined },
        { label: t('reports.hasLeft'), value: totals?.left },
        { label: t('reports.turnover'), value: totals && percent(totals.turnover), note: t('reports.turnoverHint') },
    ];
});

const moved = ({ joined, left }) => leftToRight([joined && `+${joined}`, left && `−${left}`].filter(Boolean).join(' ') || '·');
const months = computed(() =>
    report.data.months.map((row) => ({ key: row.month, label: monthName(row.month, false), text: row.people, note: moved(row), parts: [{ value: row.people, color: 'var(--p)' }] })),
);

const exportRows = () =>
    downloadCsv(
        t('reports.tabs.headcount'),
        [t('fields.month'), t('nav.employees'), t('reports.joined'), t('reports.hasLeft')],
        report.data.months.map((row) => [row.month, row.people, row.joined, row.left]),
    );
</script>

<template>
    <PieceStats v-if="!report.error" :stats="stats" class="figures" />
    <ReportPanel :title="t('reports.lastYear')" :hint="t('reports.headcountHint')" :report="report" class="mt-1" @export="exportRows">
        <div class="overflow-x-auto"><ColumnBars :columns="months" class="min-w-xl" /></div>
    </ReportPanel>
    <div v-if="report.data" class="mt-1 grid items-start gap-1 lg:grid-cols-[3fr_2fr]">
        <Panel :title="t('reports.byDepartment')">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ t('fields.department') }}</th>
                            <th class="num">{{ t('nav.employees') }}</th>
                            <th class="num">{{ t('reports.joined') }}</th>
                            <th class="num">{{ t('reports.hasLeft') }}</th>
                            <th class="num">{{ t('reports.years') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in report.data.departments" :key="row.name">
                            <td class="font-semibold"><bdi>{{ row.name }}</bdi></td>
                            <td class="num">{{ row.people }}</td>
                            <td class="num" :class="{ 'text-soft': !row.joined }">{{ row.joined || '—' }}</td>
                            <td class="num" :class="{ 'text-soft': !row.left }">{{ row.left || '—' }}</td>
                            <td class="num">{{ row.years }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Panel>
        <Panel :title="t('reports.moves')">
            <EmptyState v-if="!report.data.moves.length" :title="t('reports.noMoves')" />
            <ul v-else>
                <li v-for="move in report.data.moves" :key="`${move.kind}${move.employee.id}`" class="flex flex-wrap items-baseline justify-between gap-x-3 border-b border-line py-2 last:border-0">
                    <span><RouterLink :to="`/employees/${move.employee.id}`" class="link"><bdi>{{ move.employee.name }}</bdi></RouterLink> <span class="text-soft"><bdi>{{ move.department }}</bdi></span></span>
                    <span class="flex items-baseline gap-2"><span class="text-sm text-soft">{{ date(move.date) }}</span> <Badge :tone="move.kind === 'joined' ? 'act' : 'warn'">{{ t(`reports.move.${move.kind}`) }}</Badge></span>
                </li>
            </ul>
        </Panel>
    </div>
</template>
