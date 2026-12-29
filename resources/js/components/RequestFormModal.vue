<script setup>
import { computed, ref, watch } from 'vue';
import { api } from '../api';
import { auth } from '../auth';
import { daysFromNow, duration, money, thisMonth, toDateInput } from '../format';
import { t } from '../kit/i18n';
import { codes, label } from '../labels';
import { land } from '../landed';
import { toast } from '../toast';
import { useForm } from '../composables/useForm';
import EmployeePicker from './EmployeePicker.vue';
import FormActions from './FormActions.vue';
import FormField from './FormField.vue';
import Modal from './Modal.vue';

/** Leave, permission, overtime, advance or a missing fingerprint: choose one and only its fields show. HR also chooses for whom. */
const props = defineProps({ open: Boolean, kind: String, day: String, time: String });
const emit = defineEmits(['close', 'saved']);

const form = useForm({
    employee_id: '', kind: 'leave', reason: '',
    leave_type: 'annual', starts_on: '', ends_on: '', from_time: '09:00', to_time: '10:00', is_paid: true, minutes: 60, amount: '', instalments: 1, first_month: '',
});
const FIELDS = {
    leave: ['leave_type', 'starts_on', 'ends_on'],
    permission: ['starts_on', 'from_time', 'to_time', 'is_paid'],
    overtime: ['starts_on', 'minutes'],
    advance: ['amount', 'instalments', 'first_month'],
    punch: ['starts_on', 'from_time'],
};
const DURATIONS = [30, 60, 90, 120, 180, 240, 300, 360, 480];

watch(
    () => props.open,
    (open) => {
        if (!open) return;
        const tomorrow = toDateInput(daysFromNow(1));
        const first = props.day ?? tomorrow;
        form.reset({
            kind: props.kind in FIELDS ? props.kind : 'leave', starts_on: first, ends_on: first, first_month: thisMonth(),
            employee_id: auth.employeeId ?? '', ...(props.time && { from_time: props.time }),
        });
    },
    { immediate: true },
);

// A missing fingerprint is never in the future, everything else mostly is.
watch(
    () => form.fields.kind,
    (kind) => {
        const today = toDateInput(new Date());
        if (kind === 'punch' && form.fields.starts_on > today) form.fields.starts_on = today;
    },
);

// The last day never stays before the first one.
watch(
    () => form.fields.starts_on,
    (first) => first > form.fields.ends_on && (form.fields.ends_on = first),
);

// What is left of the leave in the year it is asked for, and what is still owed, before asking instead of after a refusal.
const info = ref(null);
watch(
    [() => props.open, () => form.fields.employee_id, () => form.fields.starts_on.slice(0, 4)],
    async ([open, id, year]) => {
        info.value = null;
        if (open && id) info.value = (await api.get(`/employees/${id}?year=${year}`).catch(() => null))?.meta ?? null;
    },
    { immediate: true },
);
const hint = computed(() => {
    if (!info.value) return '';
    if (form.fields.kind === 'leave' && form.fields.leave_type === 'annual') return t('requests.balanceHint', { days: t('units.days', { n: info.value.balance.left }), year: String(info.value.balance.year) });
    return form.fields.kind === 'advance' && Number(info.value.owed) ? t('requests.owedHint', { amount: money(info.value.owed) }) : '';
});

async function save() {
    let saved;
    const ok = await form.submit(async (fields) => {
        const data = Object.fromEntries(['kind', 'reason', ...FIELDS[fields.kind]].map((name) => [name, fields[name] === '' ? null : fields[name]]));
        if (auth.isHr) data.employee_id = fields.employee_id || null;
        saved = (await api.post('/requests', data)).data;
    });
    if (!ok) return;
    land('requests', saved.id);
    toast.success(t('requests.sent'));
    emit('saved', saved);
    emit('close');
}
</script>

<template>
    <Modal :open="open" :title="t('requests.new')" @close="emit('close')">
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
            <fieldset class="sm:col-span-2">
                <legend class="sr-only">{{ t('fields.type') }}</legend>
                <div class="grid grid-cols-2 gap-1 sm:grid-cols-5">
                    <label v-for="code in codes('requestKinds')" :key="code" class="kind">
                        <input v-model="form.fields.kind" type="radio" name="kind" :value="code" class="sr-only" />
                        {{ label('requestKinds', code) }}
                    </label>
                </div>
            </fieldset>

            <FormField v-if="auth.isHr" :label="t('fields.employee')" name="employee_id" :errors="form.errors" class="sm:col-span-2">
                <EmployeePicker v-model="form.fields.employee_id" :text="auth.employeeId ? auth.user.name : ''" required />
            </FormField>

            <template v-if="form.fields.kind === 'leave'">
                <FormField :label="t('fields.leaveType')" name="leave_type" :errors="form.errors" :hint="hint" class="sm:col-span-2">
                    <select v-model="form.fields.leave_type" class="input">
                        <option v-for="code in codes('leaveTypes')" :key="code" :value="code">{{ label('leaveTypes', code) }}</option>
                    </select>
                </FormField>
                <FormField :label="t('fields.firstDay')" name="starts_on" :errors="form.errors">
                    <input v-model="form.fields.starts_on" type="date" class="input" required />
                </FormField>
                <FormField :label="t('fields.lastDay')" name="ends_on" :errors="form.errors">
                    <input v-model="form.fields.ends_on" type="date" :min="form.fields.starts_on" class="input" required />
                </FormField>
            </template>

            <template v-else-if="form.fields.kind === 'permission'">
                <FormField :label="t('fields.day')" name="starts_on" :errors="form.errors" class="sm:col-span-2">
                    <input v-model="form.fields.starts_on" type="date" class="input" required />
                </FormField>
                <FormField :label="t('fields.from')" name="from_time" :errors="form.errors">
                    <input v-model="form.fields.from_time" type="time" class="input" required />
                </FormField>
                <FormField :label="t('fields.to')" name="to_time" :errors="form.errors">
                    <input v-model="form.fields.to_time" type="time" class="input" required />
                </FormField>
                <FormField :label="t('requests.pay')" name="is_paid" :errors="form.errors" class="sm:col-span-2">
                    <select v-model="form.fields.is_paid" class="input">
                        <option :value="true">{{ t('requests.paidTime') }}</option>
                        <option :value="false">{{ t('requests.unpaidTime') }}</option>
                    </select>
                </FormField>
            </template>

            <template v-else-if="form.fields.kind === 'punch'">
                <FormField :label="t('fields.day')" name="starts_on" :errors="form.errors">
                    <input v-model="form.fields.starts_on" type="date" :max="toDateInput(new Date())" class="input" required />
                </FormField>
                <FormField :label="t('requests.punchTime')" name="from_time" :errors="form.errors">
                    <input v-model="form.fields.from_time" type="time" class="input" required />
                </FormField>
                <p class="text-sm text-soft sm:col-span-2">{{ t('requests.punchHint') }}</p>
            </template>

            <template v-else-if="form.fields.kind === 'overtime'">
                <FormField :label="t('fields.day')" name="starts_on" :errors="form.errors">
                    <input v-model="form.fields.starts_on" type="date" class="input" required />
                </FormField>
                <FormField :label="t('fields.duration')" name="minutes" :errors="form.errors">
                    <select v-model="form.fields.minutes" class="input">
                        <option v-for="minutes in DURATIONS" :key="minutes" :value="minutes">{{ duration(minutes) }}</option>
                    </select>
                </FormField>
                <p class="text-sm text-soft sm:col-span-2">{{ t('requests.overtimeHint') }}</p>
            </template>

            <template v-else>
                <FormField :label="`${t('fields.amount')} (${auth.user.currency})`" name="amount" :errors="form.errors" :hint="hint">
                    <input v-model="form.fields.amount" class="input" inputmode="decimal" required dir="ltr" />
                </FormField>
                <FormField :label="t('fields.instalments')" name="instalments" :errors="form.errors">
                    <input v-model="form.fields.instalments" type="number" min="1" max="24" class="input" required />
                </FormField>
                <FormField :label="t('fields.firstMonth')" name="first_month" :errors="form.errors" class="sm:col-span-2">
                    <input v-model="form.fields.first_month" type="month" :min="thisMonth()" class="input" required />
                </FormField>
            </template>

            <FormField :label="t('fields.reason')" name="reason" :errors="form.errors" class="sm:col-span-2" optional>
                <input v-model="form.fields.reason" class="input" maxlength="500" />
            </FormField>
            <FormActions class="sm:col-span-2" :saving="form.saving" :label="t('requests.send')" @cancel="emit('close')" />
        </form>
    </Modal>
</template>

<style scoped>
.kind { display: grid; place-items: center; padding: .55rem .5rem; background: var(--paper); border-block-end: 4px solid transparent; text-align: center; cursor: pointer; }
.kind:hover { border-color: var(--line); }
.kind:has(:checked) { border-color: var(--p); font-weight: 600; }
.kind:has(:focus-visible) { outline: 3px solid var(--act); }
</style>
