<script setup>
import { ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { api, query } from '../api';
import { auth } from '../auth';
import { duration, isolate, money, thisMonth } from '../format';
import { t } from '../kit/i18n';
import { codes, label } from '../labels';
import { isLanded, land } from '../landed';
import { toast } from '../toast';
import { useForm } from '../composables/useForm';
import { useNewForm } from '../composables/useNewForm';
import { useResource } from '../composables/useResource';
import Badge from '../components/Badge.vue';
import ConfirmDialog from '../components/ConfirmDialog.vue';
import EmployeePicker from '../components/EmployeePicker.vue';
import EmptyState from '../components/EmptyState.vue';
import FormActions from '../components/FormActions.vue';
import FormField from '../components/FormField.vue';
import LoadError from '../components/LoadError.vue';
import Modal from '../components/Modal.vue';
import MonthNav from '../components/MonthNav.vue';
import PageHeader from '../components/PageHeader.vue';
import Panel from '../components/Panel.vue';
import Skeleton from '../components/Skeleton.vue';
import StatusBadge from '../components/StatusBadge.vue';

/** What attendance cannot know: a bonus for a good month, a deduction for a lost tool. */
const props = defineProps({ month: String });
const router = useRouter();

const month = ref(props.month ?? thisMonth());
watch(month, (value) => router.replace(`/adjustments${query({ month: value })}`));
const list = useResource(() => `/adjustments?month=${month.value}`);

const open = useNewForm();
const editing = ref(null);
const deleting = ref(null);
const form = useForm({ employee_id: '', month: '', kind: 'bonus', by: 'amount', amount: '', hours: '', reason: '' });
watch(open, (isOpen) => {
    const row = editing.value;
    if (isOpen) form.reset(row ? { ...row, employee_id: row.employee.id, amount: row.amount ?? '', by: row.minutes ? 'time' : 'amount', hours: row.minutes ? row.minutes / 60 : '' } : { month: month.value });
});

function edit(row = null) {
    editing.value = row;
    open.value = true;
}

async function save() {
    let saved;
    const ok = await form.submit(async ({ employee_id, month: of, kind, by, amount, hours, reason }) => {
        const data = { employee_id, month: of, kind, reason, ...(by === 'time' ? { minutes: Math.round(hours * 60) } : { amount }) };
        saved = (await (editing.value ? api.put(`/adjustments/${editing.value.id}`, data) : api.post('/adjustments', data))).data;
    });
    if (!ok) return;
    land('adjustments', saved.id);
    toast.success(t('adjustments.saved', { name: isolate(saved.employee.name) }));
    close();
    if (saved.month === month.value) list.load();
    else month.value = saved.month;
}

function close() {
    open.value = false;
    editing.value = null;
}
</script>

<template>
    <PageHeader :title="t('nav.adjustments')" :subtitle="t('adjustments.subtitle')">
        <button class="btn" @click="edit()">{{ t('adjustments.new') }}</button>
    </PageHeader>
    <Panel>
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <MonthNav v-model="month" />
            <Badge v-if="list.meta?.is_closed">{{ t('attendance.closed') }}</Badge>
        </div>
        <LoadError v-if="list.error" :error="list.error" @retry="list.load" />
        <Skeleton v-else-if="!list.data" class="h-40 w-full" />
        <EmptyState v-else-if="!list.data.length" :title="t('adjustments.empty')" />
        <div v-else class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('fields.employee') }}</th>
                        <th>{{ t('fields.type') }}</th>
                        <th>{{ t('fields.reason') }}</th>
                        <th class="num">{{ t('fields.amount') }} ({{ auth.user.currency }})</th>
                        <th><span class="sr-only">{{ t('common.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in list.data" :key="row.id" :class="{ land: isLanded('adjustments', row.id) }">
                        <td><RouterLink :to="`/employees/${row.employee.id}`" class="link"><bdi>{{ row.employee.name }}</bdi></RouterLink></td>
                        <td><StatusBadge of="adjustmentKinds" :value="row.kind" /></td>
                        <td class="whitespace-normal!"><bdi>{{ row.reason }}</bdi></td>
                        <td class="num">{{ row.minutes ? duration(row.minutes) : money(row.amount) }}</td>
                        <td class="text-end">
                            <template v-if="!list.meta.is_closed">
                                <button class="row-action" @click="edit(row)">{{ t('common.edit') }}</button>
                                <button class="row-action-danger" @click="deleting = row">{{ t('common.delete') }}</button>
                            </template>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </Panel>

    <Modal :open="open" :title="editing ? t('adjustments.edit') : t('adjustments.new')" @close="close">
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
            <FormField :label="t('fields.employee')" name="employee_id" :errors="form.errors" class="sm:col-span-2">
                <EmployeePicker v-model="form.fields.employee_id" :text="editing?.employee.name ?? ''" required />
            </FormField>
            <FormField :label="t('fields.type')" name="kind" :errors="form.errors">
                <select v-model="form.fields.kind" class="input">
                    <option v-for="code in codes('adjustmentKinds')" :key="code" :value="code">{{ label('adjustmentKinds', code) }}</option>
                </select>
            </FormField>
            <FormField :label="t('adjustments.by')" name="by">
                <select v-model="form.fields.by" class="input">
                    <option value="amount">{{ t('adjustments.byAmount') }}</option>
                    <option value="time">{{ t('adjustments.byTime') }}</option>
                </select>
            </FormField>
            <FormField v-if="form.fields.by === 'amount'" :label="`${t('fields.amount')} (${auth.user.currency})`" name="amount" :errors="form.errors" class="sm:col-span-2">
                <input v-model="form.fields.amount" class="input" inputmode="decimal" required dir="ltr" />
            </FormField>
            <FormField v-else :label="t('adjustments.hours')" name="minutes" :errors="form.errors" :hint="t('adjustments.hoursHint')" class="sm:col-span-2">
                <input v-model="form.fields.hours" type="number" min="0.25" max="240" step="0.25" class="input" required />
            </FormField>
            <FormField :label="t('fields.reason')" name="reason" :errors="form.errors" :hint="t('adjustments.reasonHint')" class="sm:col-span-2">
                <input v-model="form.fields.reason" class="input" maxlength="255" required />
            </FormField>
            <FormField :label="t('fields.month')" name="month" :errors="form.errors" class="sm:col-span-2">
                <input v-model="form.fields.month" type="month" class="input" required />
            </FormField>
            <FormActions class="sm:col-span-2" :saving="form.saving" @cancel="close" />
        </form>
    </Modal>
    <ConfirmDialog
        :open="Boolean(deleting)"
        :message="deleting ? t('adjustments.deleteText', { name: isolate(deleting.employee.name), reason: isolate(deleting.reason) }) : ''"
        :action="() => api.del(`/adjustments/${deleting.id}`)"
        @close="deleting = null"
        @done="list.load"
    />
</template>
