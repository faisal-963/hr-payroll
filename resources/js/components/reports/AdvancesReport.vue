<script setup>
import { computed, ref } from 'vue';
import { auth } from '../../auth';
import { longMonth, money, thisMonth } from '../../format';
import { t } from '../../kit/i18n';
import PieceStats from '../../kit/PieceStats.vue';
import { useResource } from '../../composables/useResource';
import EmptyState from '../EmptyState.vue';
import LoadError from '../LoadError.vue';
import MonthNav from '../MonthNav.vue';
import Panel from '../Panel.vue';
import Skeleton from '../Skeleton.vue';

/** The advances that are being paid back in a month, and what is still to come after it. */
const month = ref(thisMonth());
const report = useResource(() => `/reports/advances?month=${month.value}`);
const totals = computed(() => report.meta?.totals);
const stats = computed(() => [
    { label: `${t('reports.dueIn', { month: longMonth(month.value) })} (${auth.user.currency})`, value: totals.value && money(totals.value.due) },
    { label: t('reports.total'), value: totals.value && money(totals.value.total) },
    { label: t('reports.before'), value: totals.value && money(totals.value.before) },
    { label: t('reports.after'), value: totals.value && money(totals.value.left) },
]);
</script>

<template>
    <div class="mb-3"><MonthNav v-model="month" /></div>
    <LoadError v-if="report.error" :error="report.error" @retry="report.load" />
    <template v-else>
        <PieceStats :stats="stats" class="figures" />
        <Panel class="mt-1">
            <Skeleton v-if="!report.data" class="h-40 w-full" />
            <EmptyState v-else-if="!report.data.length" :title="t('reports.noAdvances')" />
            <div v-else class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ t('fields.employee') }}</th>
                            <th class="num">{{ t('reports.total') }}</th>
                            <th class="num">{{ t('reports.before') }}</th>
                            <th class="num">{{ t('reports.due') }}</th>
                            <th class="num">{{ t('reports.after') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in report.data" :key="row.employee.id">
                            <td><RouterLink :to="`/employees/${row.employee.id}?tab=requests`" class="link"><bdi>{{ row.employee.name }}</bdi></RouterLink></td>
                            <td class="num">{{ money(row.total) }}</td>
                            <td class="num text-soft">{{ money(row.before) }}</td>
                            <td class="num font-semibold">{{ money(row.due) }}</td>
                            <td class="num">{{ money(row.left) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Panel>
    </template>
</template>
