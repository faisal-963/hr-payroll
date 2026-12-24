<script setup>
import { computed, ref } from 'vue';
import { api, query } from '../api';
import { downloadCsv } from '../csv';
import { date, isolate, toDateInput } from '../format';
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
import PageHeader from '../components/PageHeader.vue';
import Panel from '../components/Panel.vue';
import SearchInput from '../components/SearchInput.vue';
import Skeleton from '../components/Skeleton.vue';
import Tabs from '../components/Tabs.vue';

/** What the company owns and who has it: hand it over, take it back, and see everybody who had it. */
const props = defineProps({ show: String });
const list = useResource(() => '/equipment');
const today = () => toDateInput(new Date());

// The open handover says who has it now; without one it is in the store.
const holder = (item) => item.handovers.find((handover) => !handover.returned_on);
const FILTERS = {
    all: () => true,
    out: (item) => holder(item),
    store: (item) => !holder(item),
    collect: (item) => holder(item)?.employee_left_on, // still with somebody who leaves or has left
};
const tabs = computed(() =>
    Object.entries(FILTERS).map(([key, matches]) => ({
        key, label: t(`equipment.show.${key}`), to: `/equipment${query({ show: key === 'all' ? '' : key })}`, count: list.data?.filter(matches).length, urgent: key === 'collect',
    })),
);

const search = ref('');
const rows = computed(() => {
    const term = search.value.toLowerCase();
    const text = (item) => [item.name, item.serial, label('equipmentKinds', item.kind), holder(item)?.employee.name].join(' ').toLowerCase();
    return list.data.filter((item) => FILTERS[props.show](item) && text(item).includes(term));
});

const editing = ref(null);
const editOpen = useNewForm();
const editForm = useForm({ name: '', kind: 'computer', serial: '', notes: '' });
const giving = ref(null);
const giveForm = useForm({ employee_id: '', given_on: '', note: '' });
const returning = ref(null);
const returnForm = useForm({ returned_on: '', note: '' });
const reading = ref(null); // whose history is open
const deleting = ref(null);

function edit(item = null) {
    editing.value = item;
    editForm.reset(item ? { name: item.name, kind: item.kind, serial: item.serial ?? '', notes: item.notes ?? '' } : {});
    editOpen.value = true;
}

function give(item) {
    giveForm.reset({ given_on: today() });
    giving.value = item;
}

function takeBack(item) {
    returnForm.reset({ returned_on: today() });
    returning.value = item;
}

/** Sends one of the three forms, and on success marks the row, says so and loads the list again. */
async function send(form, request, message) {
    let saved;
    if (!(await form.submit(async (data) => (saved = (await request(data)).data)))) return;
    land('equipment', saved.id);
    toast.success(t(message, { name: isolate(saved.name) }));
    editOpen.value = false;
    giving.value = returning.value = null;
    list.load();
}

const save = () => send(editForm, (data) => (editing.value ? api.put(`/equipment/${editing.value.id}`, data) : api.post('/equipment', data)), 'equipment.saved');
const saveGiven = () => send(giveForm, (data) => api.post(`/equipment/${giving.value.id}/hand-over`, data), 'equipment.given');
const saveReturned = () => send(returnForm, (data) => api.post(`/equipment/${returning.value.id}/take-back`, data), 'equipment.returned');

const exportRows = () =>
    downloadCsv(
        t('nav.equipment'),
        [t('fields.name'), t('fields.type'), t('equipment.serial'), t('equipment.with'), t('equipment.givenOn')],
        rows.value.map((item) => [item.name, label('equipmentKinds', item.kind), item.serial, holder(item)?.employee.name, holder(item)?.given_on]),
    );
</script>

<template>
    <PageHeader :title="t('nav.equipment')" :subtitle="t('equipment.subtitle')">
        <button class="btn" @click="edit()">{{ t('equipment.new') }}</button>
    </PageHeader>
    <Tabs :tabs="tabs" :current="show" />
    <Panel>
        <LoadError v-if="list.error" :error="list.error" @retry="list.load" />
        <Skeleton v-else-if="!list.data" class="h-64 w-full" />
        <template v-else>
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <SearchInput v-model="search" :placeholder="t('equipment.search')" :aria-label="t('equipment.search')" class="max-w-xs" />
                <button v-if="rows.length" class="btn-secondary" @click="exportRows">{{ t('reports.export') }}</button>
            </div>
            <EmptyState v-if="!rows.length" :title="search ? t('empty.filtered') : t(`equipment.none.${show}`)" />
            <div v-else class="table-scroll cards">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ t('fields.name') }}</th>
                            <th>{{ t('fields.type') }}</th>
                            <th>{{ t('equipment.with') }}</th>
                            <th><span class="sr-only">{{ t('common.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in rows" :key="item.id" :class="{ land: isLanded('equipment', item.id) }">
                            <td><strong class="font-semibold"><bdi>{{ item.name }}</bdi></strong><span class="block text-sm text-soft"><bdi>{{ item.serial }}</bdi></span></td>
                            <td class="text-soft">{{ label('equipmentKinds', item.kind) }}</td>
                            <td>
                                <template v-if="holder(item)">
                                    <RouterLink :to="`/employees/${holder(item).employee.id}`" class="link"><bdi>{{ holder(item).employee.name }}</bdi></RouterLink>
                                    <span class="block text-sm text-soft">{{ t('equipment.since', { date: date(holder(item).given_on) }) }}</span>
                                    <Badge v-if="holder(item).employee_left_on" tone="danger">{{ t('equipment.leaves', { date: date(holder(item).employee_left_on) }) }}</Badge>
                                </template>
                                <Badge v-else tone="act">{{ t('equipment.inStore') }}</Badge>
                            </td>
                            <td class="text-end">
                                <button v-if="holder(item)" class="row-action" @click="takeBack(item)">{{ t('equipment.takeBack') }}</button>
                                <button v-else class="row-action" @click="give(item)">{{ t('equipment.handOver') }}</button>
                                <button v-if="item.handovers.length" class="row-action" @click="reading = item">{{ t('equipment.history') }}</button>
                                <button class="row-action" @click="edit(item)">{{ t('common.edit') }}</button>
                                <button class="row-action-danger" @click="deleting = item">{{ t('common.delete') }}</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </Panel>

    <Modal :open="editOpen" :title="editing ? t('equipment.edit') : t('equipment.new')" @close="editOpen = false">
        <form class="space-y-4" @submit.prevent="save">
            <FormField :label="t('fields.name')" name="name" :errors="editForm.errors"><input v-model="editForm.fields.name" class="input" maxlength="255" required /></FormField>
            <FormField :label="t('fields.type')" name="kind" :errors="editForm.errors">
                <select v-model="editForm.fields.kind" class="input">
                    <option v-for="code in codes('equipmentKinds')" :key="code" :value="code">{{ label('equipmentKinds', code) }}</option>
                </select>
            </FormField>
            <FormField :label="t('equipment.serial')" name="serial" :errors="editForm.errors" :hint="t('equipment.serialHint')" optional><input v-model="editForm.fields.serial" class="input" maxlength="100" /></FormField>
            <FormField :label="t('fields.notes')" name="notes" :errors="editForm.errors" optional><textarea v-model="editForm.fields.notes" rows="2" class="input"></textarea></FormField>
            <FormActions :saving="editForm.saving" @cancel="editOpen = false" />
        </form>
    </Modal>

    <Modal :open="Boolean(giving)" :title="t('equipment.giveTitle', { name: isolate(giving?.name ?? '') })" @close="giving = null">
        <form class="space-y-4" @submit.prevent="saveGiven">
            <FormField :label="t('fields.employee')" name="employee_id" :errors="giveForm.errors"><EmployeePicker v-model="giveForm.fields.employee_id" required /></FormField>
            <FormField :label="t('equipment.givenOn')" name="given_on" :errors="giveForm.errors"><input v-model="giveForm.fields.given_on" type="date" :max="today()" class="input" required /></FormField>
            <FormField :label="t('equipment.note')" name="note" :errors="giveForm.errors" :hint="t('equipment.noteHint')" optional><input v-model="giveForm.fields.note" class="input" maxlength="255" /></FormField>
            <FormActions :saving="giveForm.saving" :label="t('equipment.handOver')" @cancel="giving = null" />
        </form>
    </Modal>

    <Modal :open="Boolean(returning)" :title="t('equipment.returnTitle', { name: isolate(returning?.name ?? '') })" @close="returning = null">
        <form class="space-y-4" @submit.prevent="saveReturned">
            <FormField :label="t('equipment.returnedOn')" name="returned_on" :errors="returnForm.errors"><input v-model="returnForm.fields.returned_on" type="date" :max="today()" class="input" required /></FormField>
            <FormField :label="t('equipment.note')" name="note" :errors="returnForm.errors" :hint="t('equipment.returnHint')" optional><input v-model="returnForm.fields.note" class="input" maxlength="255" /></FormField>
            <FormActions :saving="returnForm.saving" :label="t('equipment.takeBack')" @cancel="returning = null" />
        </form>
    </Modal>

    <Modal :open="Boolean(reading)" :title="t('equipment.historyTitle', { name: isolate(reading?.name ?? '') })" @close="reading = null">
        <ol>
            <li v-for="handover in reading?.handovers" :key="handover.id" class="border-b border-line py-3 last:border-0">
                <RouterLink :to="`/employees/${handover.employee.id}`" class="link"><bdi>{{ handover.employee.name }}</bdi></RouterLink>
                <span class="block text-soft">{{ handover.returned_on ? t('equipment.period', { from: date(handover.given_on), to: date(handover.returned_on) }) : t('equipment.since', { date: date(handover.given_on) }) }}</span>
                <span v-for="note in [handover.note, handover.return_note].filter(Boolean)" :key="note" class="block text-sm"><bdi>{{ note }}</bdi></span>
            </li>
        </ol>
    </Modal>

    <ConfirmDialog
        :open="Boolean(deleting)"
        :message="deleting ? t('equipment.deleteText', { name: isolate(deleting.name) }) : ''"
        :action="() => api.del(`/equipment/${deleting.id}`)"
        @close="deleting = null"
        @done="list.load"
    />
</template>
