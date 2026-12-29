<script setup>
import { computed, ref } from 'vue';
import { api } from '../api';
import { auth } from '../auth';
import { date, longMonth, money, toDateInput } from '../format';
import { t } from '../kit/i18n';
import PieceStats from '../kit/PieceStats.vue';
import { toast } from '../toast';
import { useForm } from '../composables/useForm';
import { useResource } from '../composables/useResource';
import Badge from '../components/Badge.vue';
import ConfirmDialog from '../components/ConfirmDialog.vue';
import DetailSkeleton from '../components/DetailSkeleton.vue';
import FormActions from '../components/FormActions.vue';
import FormField from '../components/FormField.vue';
import LoadError from '../components/LoadError.vue';
import Modal from '../components/Modal.vue';
import PageHeader from '../components/PageHeader.vue';
import Panel from '../components/Panel.vue';
import PayrollCheck from '../components/payroll/PayrollCheck.vue';
import PayslipLines from '../components/payroll/PayslipLines.vue';
import SearchInput from '../components/SearchInput.vue';
import StatusBadge from '../components/StatusBadge.vue';

/** One month: open, it is calculated from today's data each time; closed, it shows the stored payslips. */
const props = defineProps({ month: { type: String, required: true } });

const payroll = useResource(() => `/payrolls/${props.month}`);
const search = ref('');
const shown = ref(null); // the payslip in the dialog
const closing = ref(false);
const reopening = ref(false);
const downloading = ref(false);
const paying = ref(false);
const payment = useForm({ paid_on: '' });

const rows = computed(() => {
    const term = search.value.toLowerCase();
    return payroll.data?.payslips.filter(({ profile }) => `${profile.name} ${profile.code} ${profile.department}`.toLowerCase().includes(term)) ?? [];
});
const stats = computed(() => [
    { label: `${t('payslip.net')} (${auth.user.currency})`, value: payroll.data && money(payroll.data.totals.net) },
    { label: t('payslip.earnings'), value: payroll.data && money(payroll.data.totals.gross) },
    { label: t('payslip.deductions'), value: payroll.data && money(payroll.data.totals.deductions) },
    { label: t('nav.employees'), value: payroll.data?.payslips.length },
]);

async function savePayment(day) {
    if (!(await payment.submit(() => api.put(`/payrolls/${props.month}/paid`, { paid_on: day })))) return;
    toast.success(t(day ? 'payroll.paidSaved' : 'payroll.paidRemoved'));
    paying.value = false;
    payroll.load();
}

async function download(url, filename) {
    downloading.value = true;
    try {
        await api.download(url, filename);
    } catch (e) {
        toast.error(e.message);
    } finally {
        downloading.value = false;
    }
}
</script>

<template>
    <LoadError v-if="payroll.error" :error="payroll.error" what="payroll" @retry="payroll.load" />
    <DetailSkeleton v-else-if="!payroll.data" />
    <template v-else>
        <PageHeader :title="longMonth(month)" :subtitle="{ open: t('payroll.openText'), closed: t('payroll.closedText'), paid: t('payroll.paidText', { date: date(payroll.data.paid_on) }) }[payroll.data.status]">
            <div class="flex flex-wrap items-center gap-2">
                <StatusBadge of="monthStatuses" :value="payroll.data.status" />
                <button class="btn-secondary" :disabled="downloading" @click="download(`/payrolls/${month}/export`, `payroll-${month}.csv`)">{{ t('payroll.export') }}</button>
                <button v-if="payroll.data.can_reopen" class="btn-secondary" @click="reopening = true">{{ t('payroll.reopen') }}</button>
                <button v-if="payroll.data.status === 'closed'" class="btn" @click="(payment.reset({ paid_on: toDateInput(new Date()) }), (paying = true))">{{ t('payroll.markPaid') }}</button>
                <button v-if="payroll.data.status === 'paid'" class="btn-secondary" :disabled="payment.saving" @click="savePayment(null)">{{ t('payroll.notPaid') }}</button>
                <button v-if="payroll.data.can_close" class="btn" @click="closing = true">{{ t('payroll.close') }}</button>
            </div>
        </PageHeader>

        <p v-if="payroll.data.status === 'open' && payroll.data.next_to_close !== month" class="notice notice-act mb-3">
            {{ t('payroll.order') }} <RouterLink :to="`/payroll/${payroll.data.next_to_close}`" class="link">{{ longMonth(payroll.data.next_to_close) }}</RouterLink>
        </p>
        <p v-if="payroll.data.status === 'open' && payroll.data.incomplete" class="notice mb-3">{{ t('payroll.incomplete', { n: payroll.data.incomplete }) }}</p>

        <PayrollCheck v-if="payroll.data.check" :check="payroll.data.check" @open="(id) => (shown = payroll.data.payslips.find((payslip) => payslip.employee_id === id))" />

        <PieceStats :stats="stats" class="figures" />
        <Panel class="mt-1">
            <SearchInput v-model="search" :delay="0" :placeholder="t('employees.searchName')" :aria-label="t('employees.searchName')" class="mb-4 max-w-xs" />
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ t('fields.name') }}</th>
                            <th>{{ t('fields.department') }}</th>
                            <th class="num">{{ t('attendance.absent') }}</th>
                            <th class="num">{{ t('payslip.earnings') }}</th>
                            <th class="num">{{ t('payslip.deductions') }}</th>
                            <th class="num">{{ t('payslip.net') }}</th>
                            <th><span class="sr-only">{{ t('common.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="payslip in rows" :key="payslip.employee_id">
                            <td>
                                <button class="link" @click="shown = payslip"><bdi>{{ payslip.profile.name }}</bdi></button>
                                <RouterLink v-if="payslip.attendance.incomplete && payroll.data.status === 'open'" :to="`/employees/${payslip.employee_id}?tab=attendance&month=${month}`" class="ms-2">
                                    <Badge tone="warn">{{ t('payroll.toFix', { n: payslip.attendance.incomplete }) }}</Badge>
                                </RouterLink>
                            </td>
                            <td class="text-soft"><bdi>{{ payslip.profile.department }}</bdi></td>
                            <td class="num" :class="payslip.attendance.absent ? '' : 'text-soft'">{{ payslip.attendance.absent || '—' }}</td>
                            <td class="num">{{ money(payslip.gross) }}</td>
                            <td class="num text-soft">{{ money(payslip.deductions) }}</td>
                            <td class="num font-semibold" :class="{ 'text-danger': Number(payslip.net) < 0 }">{{ money(payslip.net) }}</td>
                            <td class="text-end">
                                <button v-if="payslip.id" class="row-action" :disabled="downloading" @click="download(`/payslips/${payslip.id}/pdf`, `payslip-${month}-${payslip.profile.code}.pdf`)">PDF</button>
                                <button v-else class="row-action" @click="shown = payslip">{{ t('payroll.details') }}</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Panel>

        <Modal :open="Boolean(shown)" :title="shown?.profile.name" wide @close="shown = null">
            <p class="mb-3 text-soft">{{ shown.profile.position }} · {{ longMonth(month) }}</p>
            <PayslipLines :payslip="shown" />
            <p class="mt-4 text-end"><RouterLink :to="`/employees/${shown.employee_id}?tab=attendance&month=${month}`" class="link">{{ t('payroll.toAttendance') }}</RouterLink></p>
        </Modal>
        <Modal :open="paying" :title="t('payroll.markPaid')" @close="paying = false">
            <form class="space-y-4" @submit.prevent="savePayment(payment.fields.paid_on)">
                <FormField :label="t('payroll.paidOn')" name="paid_on" :errors="payment.errors" :hint="t('payroll.paidHint')">
                    <input v-model="payment.fields.paid_on" type="date" :max="toDateInput(new Date())" class="input" required />
                </FormField>
                <FormActions :saving="payment.saving" @cancel="paying = false" />
            </form>
        </Modal>
        <ConfirmDialog
            :open="closing"
            :title="t('payroll.closeTitle', { month: longMonth(month) })"
            :message="t('payroll.closeQuestion')"
            :confirm-label="t('payroll.close')"
            :danger="false"
            :action="() => api.post(`/payrolls/${month}/close`)"
            @close="closing = false"
            @done="(toast.success(t('payroll.closed')), payroll.load())"
        >
            <p v-if="payroll.data.check?.people.length" class="notice mt-3">{{ t('payrollCheck.people', { n: payroll.data.check.people.length }) }}</p>
            <p v-if="payroll.data.incomplete" class="notice mt-3">{{ t('payroll.incomplete', { n: payroll.data.incomplete }) }}</p>
        </ConfirmDialog>
        <ConfirmDialog
            :open="reopening"
            :title="t('payroll.reopenTitle', { month: longMonth(month) })"
            :message="t('payroll.reopenText')"
            :confirm-label="t('payroll.reopen')"
            :action="() => api.post(`/payrolls/${month}/reopen`)"
            @close="reopening = false"
            @done="payroll.load"
        />
    </template>
</template>
