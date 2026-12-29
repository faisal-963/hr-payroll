<script setup>
import { ref } from 'vue';
import { date } from '../../format';
import { t } from '../../kit/i18n';
import PieceBar from '../../kit/PieceBar.vue';
import { useResource } from '../../composables/useResource';
import EmptyState from '../EmptyState.vue';
import LoadError from '../LoadError.vue';
import Panel from '../Panel.vue';
import Skeleton from '../Skeleton.vue';
import YearNav from '../YearNav.vue';

/** The annual leave of everybody in one year: what they are entitled to, what they took and what is left. */
const year = ref(new Date().getFullYear());
const report = useResource(() => `/reports/leave?year=${year.value}`);
const all = (row) => row.entitled + row.carried;
</script>

<template>
    <Panel :title="t('reports.tabs.leave')">
        <template #actions><YearNav v-model="year" /></template>
        <LoadError v-if="report.error" :error="report.error" @retry="report.load" />
        <Skeleton v-else-if="!report.data" class="h-64 w-full" />
        <EmptyState v-else-if="!report.data.length" :title="t('reports.nobody')" />
        <div v-else class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('fields.employee') }}</th>
                        <th>{{ t('fields.hiredOn') }}</th>
                        <th class="num">{{ t('reports.entitled') }}</th>
                        <th class="num">{{ t('reports.carried') }}</th>
                        <th class="num">{{ t('reports.used') }}</th>
                        <th class="num">{{ t('reports.pending') }}</th>
                        <th class="num">{{ t('reports.left') }}</th>
                        <th class="w-40"><span class="sr-only">{{ t('reports.left') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in report.data" :key="row.employee.id">
                        <td><RouterLink :to="`/employees/${row.employee.id}?tab=requests`" class="link"><bdi>{{ row.employee.name }}</bdi></RouterLink></td>
                        <td class="text-soft">{{ date(row.hired_on) }}</td>
                        <td class="num">{{ row.entitled }}</td>
                        <td class="num" :class="row.carried ? '' : 'text-soft'">{{ row.carried || '—' }}</td>
                        <td class="num">{{ row.used }}</td>
                        <td class="num" :class="row.pending ? '' : 'text-soft'">{{ row.pending || '—' }}</td>
                        <td class="num font-semibold">{{ row.left }}</td>
                        <td><PieceBar :percent="all(row) ? (row.left / all(row)) * 100 : 0" :label="t('balance.of', { left: row.left, all: all(row) })" /></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </Panel>
</template>
