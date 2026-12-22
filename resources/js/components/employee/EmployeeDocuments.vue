<script setup>
import { ref } from 'vue';
import { api } from '../../api';
import { auth } from '../../auth';
import { date } from '../../format';
import { t } from '../../kit/i18n';
import { codes, label } from '../../labels';
import { isLanded, land } from '../../landed';
import { toast } from '../../toast';
import { useForm } from '../../composables/useForm';
import ConfirmDialog from '../ConfirmDialog.vue';
import EmptyState from '../EmptyState.vue';
import ExpiryBadge from '../ExpiryBadge.vue';
import FormActions from '../FormActions.vue';
import FormField from '../FormField.vue';
import Modal from '../Modal.vue';
import Panel from '../Panel.vue';

/** Contracts and papers with the date they run out, which is what the home page warns about. */
const props = defineProps({ employee: { type: Object, required: true } });
const emit = defineEmits(['changed']);

const open = ref(false);
const editing = ref(null);
const deleting = ref(null);
const form = useForm({ type: 'contract', number: '', expires_on: '' });

function edit(document = null) {
    editing.value = document;
    form.reset(document ? { type: document.type, number: document.number ?? '', expires_on: document.expires_on ?? '' } : {});
    open.value = true;
}

async function save() {
    let saved;
    const ok = await form.submit(async (fields) => {
        const data = { ...fields, number: fields.number || null, expires_on: fields.expires_on || null };
        saved = (await (editing.value ? api.put(`/documents/${editing.value.id}`, data) : api.post(`/employees/${props.employee.id}/documents`, data))).data;
    });
    if (!ok) return;
    land('documents', saved.id);
    toast.success(t('documents.saved'));
    open.value = false;
    emit('changed');
}
</script>

<template>
    <Panel :title="t('documents.title')">
        <template v-if="auth.isHr" #actions><button class="btn-secondary btn-small" @click="edit()">{{ t('documents.new') }}</button></template>

        <EmptyState v-if="!employee.documents.length" :title="t('documents.empty')" />
        <div v-else class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('fields.type') }}</th>
                        <th>{{ t('fields.number') }}</th>
                        <th>{{ t('fields.expiresOn') }}</th>
                        <th v-if="auth.isHr"><span class="sr-only">{{ t('common.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="document in employee.documents" :key="document.id" :class="{ land: isLanded('documents', document.id) }">
                        <td class="font-semibold">{{ label('documentTypes', document.type) }}</td>
                        <td class="text-soft"><bdi>{{ document.number ?? '—' }}</bdi></td>
                        <td>{{ date(document.expires_on) }} <ExpiryBadge :days="document.days_left" /></td>
                        <td v-if="auth.isHr" class="text-end">
                            <button class="row-action" @click="edit(document)">{{ t('common.edit') }}</button>
                            <button class="row-action-danger" @click="deleting = document">{{ t('common.delete') }}</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Modal :open="open" :title="editing ? t('documents.edit') : t('documents.new')" @close="open = false">
            <form class="space-y-4" @submit.prevent="save">
                <FormField :label="t('fields.type')" name="type" :errors="form.errors">
                    <select v-model="form.fields.type" class="input">
                        <option v-for="code in codes('documentTypes')" :key="code" :value="code">{{ label('documentTypes', code) }}</option>
                    </select>
                </FormField>
                <FormField :label="t('fields.number')" name="number" :errors="form.errors" optional>
                    <input v-model="form.fields.number" class="input" maxlength="100" />
                </FormField>
                <FormField :label="t('fields.expiresOn')" name="expires_on" :errors="form.errors" optional>
                    <input v-model="form.fields.expires_on" type="date" class="input" />
                </FormField>
                <FormActions :saving="form.saving" @cancel="open = false" />
            </form>
        </Modal>
        <ConfirmDialog
            :open="Boolean(deleting)"
            :title="t('documents.deleteTitle')"
            :message="deleting ? t('documents.deleteText', { type: label('documentTypes', deleting.type) }) : ''"
            :action="() => api.del(`/documents/${deleting.id}`)"
            @close="deleting = null"
            @done="emit('changed')"
        />
    </Panel>
</template>
