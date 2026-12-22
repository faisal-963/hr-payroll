<script setup>
import { ref } from 'vue';
import { api } from '../../api';
import { date, isolate, toDateInput } from '../../format';
import { t } from '../../kit/i18n';
import { toast } from '../../toast';
import { useForm } from '../../composables/useForm';
import { useResource } from '../../composables/useResource';
import ConfirmDialog from '../ConfirmDialog.vue';
import EmployeePicker from '../EmployeePicker.vue';
import EmptyState from '../EmptyState.vue';
import FormActions from '../FormActions.vue';
import FormField from '../FormField.vue';
import LoadError from '../LoadError.vue';
import Modal from '../Modal.vue';
import Panel from '../Panel.vue';
import Skeleton from '../Skeleton.vue';

/** Another shift than usual for some days: one person covering for a colleague, or a whole team in Ramadan. */
const assignments = useResource(() => '/shift-assignments');
const shifts = useResource(() => '/shifts');

const open = ref(false);
const deleting = ref(null);
const chosen = ref([]); // [{ value, label }]
const picker = ref('');
const form = useForm({ shift_id: '', starts_on: '', ends_on: '' });

function start() {
    const today = toDateInput(new Date());
    form.reset({ shift_id: shifts.data?.[0]?.id ?? '', starts_on: today, ends_on: today });
    chosen.value = [];
    open.value = true;
}

function add(person) {
    if (!chosen.value.some(({ value }) => value === person.value)) chosen.value.push(person);
    setTimeout(() => (picker.value = '')); // after the picker has written its own value: ready for the next name
}

async function save() {
    if (!(await form.submit((data) => api.post('/shift-assignments', { ...data, employee_ids: chosen.value.map(({ value }) => value) })))) return;
    toast.success(t('assignments.saved'));
    open.value = false;
    assignments.load();
}
</script>

<template>
    <Panel :title="t('schedule.tabs.assignments')">
        <template #actions><button class="btn" @click="start">{{ t('assignments.new') }}</button></template>
        <LoadError v-if="assignments.error" :error="assignments.error" @retry="assignments.load" />
        <Skeleton v-else-if="!assignments.data" class="h-40 w-full" />
        <EmptyState v-else-if="!assignments.data.length" :title="t('assignments.empty')" />
        <div v-else class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('fields.employee') }}</th>
                        <th>{{ t('fields.shift') }}</th>
                        <th>{{ t('fields.firstDay') }}</th>
                        <th>{{ t('fields.lastDay') }}</th>
                        <th><span class="sr-only">{{ t('common.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in assignments.data" :key="row.id">
                        <td><RouterLink :to="`/employees/${row.employee.id}`" class="link"><bdi>{{ row.employee.name }}</bdi></RouterLink></td>
                        <td><bdi>{{ row.shift.name }}</bdi></td>
                        <td>{{ date(row.starts_on) }}</td>
                        <td>{{ date(row.ends_on) }}</td>
                        <td class="text-end"><button class="row-action-danger" @click="deleting = row">{{ t('common.delete') }}</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </Panel>

    <Modal :open="open" :title="t('assignments.new')" @close="open = false">
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
            <FormField :label="t('nav.employees')" name="employee_ids" :errors="form.errors" class="sm:col-span-2">
                <EmployeePicker v-model="picker" @choose="add" />
            </FormField>
            <ul v-if="chosen.length" class="-mt-2 flex flex-wrap gap-1 sm:col-span-2">
                <li v-for="(person, i) in chosen" :key="person.value" class="flex items-center bg-paper ps-2.5">
                    <bdi>{{ person.label }}</bdi>
                    <button type="button" class="px-2 text-lg leading-none text-soft hover:text-danger" :aria-label="t('assignments.remove', { name: person.label })" @click="chosen.splice(i, 1)">&times;</button>
                </li>
            </ul>
            <FormField :label="t('fields.shift')" name="shift_id" :errors="form.errors" class="sm:col-span-2">
                <select v-model="form.fields.shift_id" class="input" required>
                    <option v-for="shift in shifts.data" :key="shift.id" :value="shift.id">{{ shift.name }} · {{ shift.starts_at }}–{{ shift.ends_at }}</option>
                </select>
            </FormField>
            <FormField :label="t('fields.firstDay')" name="starts_on" :errors="form.errors">
                <input v-model="form.fields.starts_on" type="date" class="input" required />
            </FormField>
            <FormField :label="t('fields.lastDay')" name="ends_on" :errors="form.errors">
                <input v-model="form.fields.ends_on" type="date" :min="form.fields.starts_on" class="input" required />
            </FormField>
            <FormActions class="sm:col-span-2" :saving="form.saving" @cancel="open = false" />
        </form>
    </Modal>
    <ConfirmDialog
        :open="Boolean(deleting)"
        :title="t('assignments.deleteTitle')"
        :message="deleting ? t('assignments.deleteText', { name: isolate(deleting.employee.name) }) : ''"
        :action="() => api.del(`/shift-assignments/${deleting.id}`)"
        @close="deleting = null"
        @done="assignments.load"
    />
</template>
