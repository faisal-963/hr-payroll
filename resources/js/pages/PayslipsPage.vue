<script setup>
import { computed, ref } from 'vue';
import { api } from '../api';
import { longMonth, money } from '../format';
import { t } from '../kit/i18n';
import { toast } from '../toast';
import { useResource } from '../composables/useResource';
import DetailSkeleton from '../components/DetailSkeleton.vue';
import EmptyState from '../components/EmptyState.vue';
import LoadError from '../components/LoadError.vue';
import PageHeader from '../components/PageHeader.vue';
import Panel from '../components/Panel.vue';
import PayslipLines from '../components/payroll/PayslipLines.vue';

/** The user's own payslips: the newest is open, the others are one click away. */
const payslips = useResource(() => '/payslips');
const chosenId = ref(null);
const chosen = computed(() => payslips.data?.find(({ id }) => id === chosenId.value) ?? payslips.data?.[0]);
const downloading = ref(false);

async function download() {
    downloading.value = true;
    try {
        await api.download(`/payslips/${chosen.value.id}/pdf`, `payslip-${chosen.value.month}-${chosen.value.profile.code}.pdf`);
    } catch (e) {
        toast.error(e.message);
    } finally {
        downloading.value = false;
    }
}
</script>

<template>
    <LoadError v-if="payslips.error" :error="payslips.error" what="payroll" @retry="payslips.load" />
    <DetailSkeleton v-else-if="!payslips.data" />
    <template v-else>
        <PageHeader :title="t('nav.payslips')" :subtitle="t('payslip.subtitle')">
            <button v-if="chosen" class="btn" :disabled="downloading" @click="download">{{ t('payslip.download') }}</button>
        </PageHeader>
        <EmptyState v-if="!chosen" :title="t('payslip.empty')" />
        <div v-else class="grid items-start gap-1 lg:grid-cols-[16rem_1fr]">
            <Panel>
                <ul class="space-y-1">
                    <li v-for="payslip in payslips.data" :key="payslip.id">
                        <button class="month" :aria-current="payslip === chosen" @click="chosenId = payslip.id"><span>{{ longMonth(payslip.month) }}</span><span class="tabular-nums">{{ money(payslip.net) }}</span></button>
                    </li>
                </ul>
            </Panel>
            <Panel :title="longMonth(chosen.month)"><PayslipLines :payslip="chosen" /></Panel>
        </div>
    </template>
</template>

<style scoped>
.month { display: flex; width: 100%; flex-wrap: wrap; justify-content: space-between; column-gap: .75rem; padding: .5rem .75rem; background: var(--paper); border-inline-start: 4px solid transparent; }
.month:hover { border-color: var(--line); }
.month[aria-current="true"] { border-color: var(--p); font-weight: 600; }
</style>
