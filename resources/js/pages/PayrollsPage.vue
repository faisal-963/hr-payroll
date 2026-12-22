<script setup>
import { auth } from '../auth';
import { date, longMonth, money } from '../format';
import { t } from '../kit/i18n';
import { useResource } from '../composables/useResource';
import LoadError from '../components/LoadError.vue';
import PageHeader from '../components/PageHeader.vue';
import Panel from '../components/Panel.vue';
import Skeleton from '../components/Skeleton.vue';
import StatusBadge from '../components/StatusBadge.vue';

const payrolls = useResource(() => '/payrolls');
</script>

<template>
    <PageHeader :title="t('nav.payroll')" :subtitle="t('payroll.subtitle')" />
    <Panel>
        <LoadError v-if="payrolls.error" :error="payrolls.error" what="payroll" @retry="payrolls.load" />
        <Skeleton v-else-if="!payrolls.data" class="h-48 w-full" />
        <div v-else class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('fields.month') }}</th>
                        <th>{{ t('fields.status') }}</th>
                        <th class="num">{{ t('nav.employees') }}</th>
                        <th class="num">{{ t('payslip.net') }} ({{ auth.user.currency }})</th>
                        <th>{{ t('payroll.closedBy') }}</th>
                        <th><span class="sr-only">{{ t('common.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in payrolls.data" :key="row.month">
                        <td><RouterLink :to="`/payroll/${row.month}`" class="link">{{ longMonth(row.month) }}</RouterLink></td>
                        <td><StatusBadge of="monthStatuses" :value="row.status" /></td>
                        <td class="num">{{ row.employees ?? '—' }}</td>
                        <td class="num">{{ row.net ? money(row.net) : '—' }}</td>
                        <td class="text-soft"><template v-if="row.closed_at"><bdi>{{ row.closed_by }}</bdi> · {{ date(row.closed_at) }}</template><template v-else>—</template></td>
                        <td class="text-end"><RouterLink v-if="row.can_close" :to="`/payroll/${row.month}`" class="btn btn-small">{{ t('payroll.review') }}</RouterLink></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </Panel>
</template>
