<script setup>
import { ref } from 'vue';
import { api } from '../../api';
import { auth } from '../../auth';
import { longMonth, money, thisMonth } from '../../format';
import { t } from '../../kit/i18n';
import { toast } from '../../toast';
import { useForm } from '../../composables/useForm';
import ConfirmDialog from '../ConfirmDialog.vue';
import FormActions from '../FormActions.vue';
import FormField from '../FormField.vue';
import Modal from '../Modal.vue';
import Panel from '../Panel.vue';
import SalaryCertificate from './SalaryCertificate.vue';

/** The salary now, and its history. A raise counts from the month it is given for; earlier months keep the old one. */
const props = defineProps({ employee: { type: Object, required: true } });
const emit = defineEmits(['changed']);

const open = ref(false);
const deleting = ref(null);
const form = useForm({ from_month: '', basic: '', allowances: '' });

function edit(salary, month = thisMonth()) {
    form.reset({ from_month: month, basic: salary?.basic ?? '', allowances: salary?.allowances ?? '0' });
    open.value = true;
}

async function save() {
    if (!(await form.submit((data) => api.put(`/employees/${props.employee.id}/salary`, data)))) return;
    toast.success(t('salary.saved'));
    open.value = false;
    emit('changed');
}
</script>

<template>
    <Panel :title="t('salary.title')">
        <template v-if="auth.isHr" #actions>
            <div class="flex flex-wrap gap-2">
                <SalaryCertificate :employee="employee" />
                <button class="btn-secondary btn-small" @click="edit(employee.salary)">{{ t('salary.change') }}</button>
            </div>
        </template>

        <ul>
            <li v-for="salary in employee.salaries" :key="salary.id" class="flex flex-wrap items-baseline justify-between gap-x-3 border-b border-line py-2 last:border-0" :class="salary.id === employee.salary?.id ? '' : 'text-soft'">
                <span>
                    <strong class="tabular-nums" :class="salary.id === employee.salary?.id ? 'text-lg' : 'font-normal'">{{ money(salary.basic) }}</strong>
                    <span v-if="Number(salary.allowances)" class="tabular-nums"> + {{ money(salary.allowances) }}</span>
                    <span class="block text-sm text-soft">{{ t('salary.from', { month: longMonth(salary.from_month) }) }}</span>
                </span>
                <span v-if="auth.isHr" class="-me-2">
                    <button class="row-action" @click="edit(salary, salary.from_month)">{{ t('common.edit') }}</button>
                    <button v-if="employee.salaries.length > 1" class="row-action-danger" @click="deleting = salary">{{ t('common.delete') }}</button>
                </span>
            </li>
        </ul>
        <p class="mt-1 text-sm text-soft">{{ t('salary.legend', { currency: auth.user.currency }) }}</p>

        <Modal :open="open" :title="t('salary.change')" @close="open = false">
            <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
                <FormField :label="t('fields.basic')" name="basic" :errors="form.errors">
                    <input v-model="form.fields.basic" class="input" inputmode="decimal" required dir="ltr" />
                </FormField>
                <FormField :label="t('fields.allowances')" name="allowances" :errors="form.errors">
                    <input v-model="form.fields.allowances" class="input" inputmode="decimal" required dir="ltr" />
                </FormField>
                <FormField :label="t('salary.fromMonth')" name="from_month" :errors="form.errors" :hint="t('salary.fromHint')" class="sm:col-span-2">
                    <input v-model="form.fields.from_month" type="month" class="input" required />
                </FormField>
                <FormActions class="sm:col-span-2" :saving="form.saving" @cancel="open = false" />
            </form>
        </Modal>
        <ConfirmDialog
            :open="Boolean(deleting)"
            :title="t('salary.deleteTitle')"
            :message="deleting ? t('salary.deleteText', { month: longMonth(deleting.from_month) }) : ''"
            :action="() => api.del(`/salaries/${deleting.id}`)"
            @close="deleting = null"
            @done="emit('changed')"
        />
    </Panel>
</template>
