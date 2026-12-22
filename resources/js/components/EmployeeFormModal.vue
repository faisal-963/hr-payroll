<script setup>
import { computed, ref, watch } from 'vue';
import { api } from '../api';
import { auth } from '../auth';
import { isolate, toDateInput } from '../format';
import { t } from '../kit/i18n';
import { codes, label } from '../labels';
import { land } from '../landed';
import { toast } from '../toast';
import { useForm } from '../composables/useForm';
import EmployeePicker from './EmployeePicker.vue';
import FormActions from './FormActions.vue';
import FormField from './FormField.vue';
import Modal from './Modal.vue';

/**
 * A new employee, the one in `employee` to edit, or the `candidate` being hired: the same form, already filled in.
 * The salary is only asked for once; after that it has its own history on the employee's page.
 */
const props = defineProps({ open: Boolean, employee: Object, candidate: Object, positionId: Number });
const emit = defineEmits(['close', 'saved']);

const form = useForm({
    code: '', name: '', email: '', phone: '', position_id: '', manager_id: '', shift_id: '', hired_on: '', left_on: '', annual_leave_days: 21, work_mode: 'on_site',
    bank_name: '', bank_account: '', notes: '', basic: '', allowances: '',
});
const departments = ref([]);
const shifts = ref([]);

const title = computed(() => {
    if (props.employee) return t('employees.editTitle', { name: isolate(props.employee.name) });
    return props.candidate ? t('recruitment.hireTitle', { name: isolate(props.candidate.name) }) : t('employees.new');
});

watch(
    () => props.open,
    async (open) => {
        if (!open) return;
        const { employee: e, candidate: c } = props;
        form.reset(
            e
                ? {
                      code: e.code, name: e.name, email: e.email ?? '', phone: e.phone ?? '', position_id: e.position.id, manager_id: e.manager?.id ?? '', shift_id: e.shift.id,
                      hired_on: e.hired_on, left_on: e.left_on ?? '', annual_leave_days: e.annual_leave_days, notes: e.notes ?? '',
                      work_mode: e.work_mode, bank_name: e.bank_name ?? '', bank_account: e.bank_account ?? '',
                  }
                : { name: c?.name ?? '', email: c?.email ?? '', phone: c?.phone ?? '', basic: c?.expected_salary ?? '', position_id: props.positionId ?? '', hired_on: toDateInput(new Date()) },
        );
        try {
            const [structure, shiftList, next] = await Promise.all([api.get('/structure'), api.get('/shifts'), e ? null : api.get('/employees/next-code')]);
            departments.value = structure.data.departments.filter((department) => department.positions.length);
            shifts.value = shiftList.data;
            if (!e) {
                form.fields.code ||= next.data.code;
                form.fields.shift_id ||= shifts.value[0]?.id ?? '';
            }
        } catch (error) {
            toast.error(error.message);
        }
    },
    { immediate: true },
);

async function save() {
    let saved;
    const ok = await form.submit(async (fields) => {
        // An empty box means "nothing", which the API writes as null.
        const data = Object.fromEntries(Object.entries(fields).map(([key, value]) => [key, value === '' ? null : value]));
        if (props.candidate) saved = { id: (await api.post(`/candidates/${props.candidate.id}/hire`, data)).data.employee_id, name: data.name };
        else saved = (await (props.employee ? api.put(`/employees/${props.employee.id}`, data) : api.post('/employees', data))).data;
    });
    if (!ok) return;
    land('employees', saved.id);
    toast.success(t(props.employee ? 'employees.updated' : 'employees.created', { name: isolate(saved.name) }));
    emit('saved', saved);
    emit('close');
}
</script>

<template>
    <Modal :open="open" :title="title" wide @close="emit('close')">
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
            <FormField :label="t('fields.name')" name="name" :errors="form.errors">
                <input v-model="form.fields.name" class="input" maxlength="255" required />
            </FormField>
            <FormField :label="t('fields.code')" name="code" :errors="form.errors" :hint="t('employees.codeHint')">
                <input v-model="form.fields.code" class="input" maxlength="20" required dir="ltr" />
            </FormField>
            <FormField :label="t('fields.position')" name="position_id" :errors="form.errors">
                <select v-model="form.fields.position_id" class="input" required>
                    <option value="" disabled>{{ t('common.choose') }}</option>
                    <optgroup v-for="department in departments" :key="department.id" :label="department.name">
                        <option v-for="position in department.positions" :key="position.id" :value="position.id">{{ position.title }}</option>
                    </optgroup>
                </select>
            </FormField>
            <FormField :label="t('fields.manager')" name="manager_id" :errors="form.errors" optional>
                <EmployeePicker v-model="form.fields.manager_id" :text="employee?.manager?.name" :none="t('employees.noManager')" />
            </FormField>
            <FormField :label="t('fields.hiredOn')" name="hired_on" :errors="form.errors">
                <input v-model="form.fields.hired_on" type="date" class="input" required />
            </FormField>
            <FormField :label="t('fields.shift')" name="shift_id" :errors="form.errors">
                <select v-model="form.fields.shift_id" class="input" required>
                    <option v-for="shift in shifts" :key="shift.id" :value="shift.id">{{ shift.name }} · {{ shift.starts_at }}–{{ shift.ends_at }}</option>
                </select>
            </FormField>
            <FormField :label="t('fields.workMode')" name="work_mode" :errors="form.errors" :hint="t(`employees.workHints.${form.fields.work_mode}`)">
                <select v-model="form.fields.work_mode" class="input">
                    <option v-for="code in codes('workModes')" :key="code" :value="code">{{ label('workModes', code) }}</option>
                </select>
            </FormField>
            <template v-if="!employee">
                <FormField :label="t('fields.basic')" name="basic" :errors="form.errors">
                    <input v-model="form.fields.basic" class="input" inputmode="decimal" required dir="ltr" :placeholder="auth.user.currency" />
                </FormField>
                <FormField :label="t('fields.allowances')" name="allowances" :errors="form.errors" optional>
                    <input v-model="form.fields.allowances" class="input" inputmode="decimal" dir="ltr" :placeholder="auth.user.currency" />
                </FormField>
            </template>
            <FormField :label="t('fields.email')" name="email" :errors="form.errors" optional>
                <input v-model="form.fields.email" type="email" class="input" />
            </FormField>
            <FormField :label="t('fields.phone')" name="phone" :errors="form.errors" optional>
                <input v-model="form.fields.phone" type="tel" class="input" />
            </FormField>
            <FormField :label="t('fields.annualLeave')" name="annual_leave_days" :errors="form.errors">
                <input v-model="form.fields.annual_leave_days" type="number" min="0" max="60" class="input" required />
            </FormField>
            <FormField v-if="employee" :label="t('fields.leftOn')" name="left_on" :errors="form.errors" :hint="t('employees.leftHint')" optional>
                <input v-model="form.fields.left_on" type="date" class="input" />
            </FormField>
            <FormField :label="t('fields.bankName')" name="bank_name" :errors="form.errors" optional>
                <input v-model="form.fields.bank_name" class="input" maxlength="100" />
            </FormField>
            <FormField :label="t('fields.bankAccount')" name="bank_account" :errors="form.errors" optional>
                <input v-model="form.fields.bank_account" class="input" maxlength="50" dir="ltr" />
            </FormField>
            <FormField :label="t('fields.notes')" name="notes" :errors="form.errors" class="sm:col-span-2" optional>
                <textarea v-model="form.fields.notes" rows="2" class="input"></textarea>
            </FormField>
            <FormActions class="sm:col-span-2" :saving="form.saving" :label="candidate ? t('recruitment.hire') : undefined" @cancel="emit('close')" />
        </form>
    </Modal>
</template>
