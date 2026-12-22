<script setup>
import { computed, ref } from 'vue';
import { api, toForm } from '../../api';
import { auth } from '../../auth';
import { date, isolate } from '../../format';
import { t } from '../../kit/i18n';
import { isLanded, land } from '../../landed';
import { toast } from '../../toast';
import { useForm } from '../../composables/useForm';
import { useResource } from '../../composables/useResource';
import ConfirmDialog from '../ConfirmDialog.vue';
import EmptyState from '../EmptyState.vue';
import ExpiryBadge from '../ExpiryBadge.vue';
import FormActions from '../FormActions.vue';
import FormField from '../FormField.vue';
import Modal from '../Modal.vue';
import Panel from '../Panel.vue';

/** Contracts and papers with their scans and the date they run out, which is what the home page warns about. */
const props = defineProps({ employee: { type: Object, required: true } });
const emit = defineEmits(['changed']);

const open = ref(false);
const editing = ref(null);
const deleting = ref(null);
const form = useForm({ document_type_id: '', number: '', expires_on: '', file: null });

const types = auth.isHr ? useResource(() => '/document-types') : null;
// Required papers that nobody brought yet, so one click opens the form for exactly that one.
const missing = computed(() => types?.data?.filter((type) => type.is_required && !props.employee.documents.some((document) => document.type.id === type.id)) ?? []);

function edit(document = null, type = types.data?.[0]?.id) {
    editing.value = document;
    form.reset(document ? { document_type_id: document.type.id, number: document.number ?? '', expires_on: document.expires_on ?? '' } : { document_type_id: type ?? '' });
    open.value = true;
}

async function save() {
    let saved;
    const ok = await form.submit(async (fields) => {
        const url = editing.value ? `/documents/${editing.value.id}` : `/employees/${props.employee.id}/documents`;
        saved = (await api.post(url, toForm(fields))).data;
    });
    if (!ok) return;
    land('documents', saved.id);
    toast.success(t('documents.saved'));
    open.value = false;
    emit('changed');
}

async function download(document) {
    try {
        await api.download(`/documents/${document.id}/file`, document.file_name);
    } catch (e) {
        toast.error(e.message);
    }
}
</script>

<template>
    <Panel :title="t('documents.title')">
        <template v-if="auth.isHr" #actions><button class="btn-secondary btn-small" @click="edit()">{{ t('documents.new') }}</button></template>

        <p v-if="missing.length" class="notice mb-3 flex flex-wrap items-center gap-x-3 gap-y-1">
            {{ t('documents.missing') }}
            <button v-for="type in missing" :key="type.id" class="link" @click="edit(null, type.id)">+ <bdi>{{ type.name }}</bdi></button>
        </p>
        <EmptyState v-if="!employee.documents.length" :title="t('documents.empty')" />
        <div v-else class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('fields.type') }}</th>
                        <th>{{ t('fields.number') }}</th>
                        <th>{{ t('fields.expiresOn') }}</th>
                        <th>{{ t('fields.file') }}</th>
                        <th v-if="auth.isHr"><span class="sr-only">{{ t('common.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="document in employee.documents" :key="document.id" :class="{ land: isLanded('documents', document.id) }">
                        <td class="font-semibold"><bdi>{{ document.type.name }}</bdi></td>
                        <td class="text-soft"><bdi>{{ document.number ?? '—' }}</bdi></td>
                        <td>{{ date(document.expires_on) }} <ExpiryBadge :days="document.days_left" /></td>
                        <td><button v-if="document.file_name" class="link" :title="document.file_name" @click="download(document)">{{ t('documents.download') }}</button><span v-else class="text-soft">—</span></td>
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
                <FormField :label="t('fields.type')" name="document_type_id" :errors="form.errors">
                    <select v-model="form.fields.document_type_id" class="input" required>
                        <option v-for="type in types?.data" :key="type.id" :value="type.id">{{ type.name }}</option>
                    </select>
                </FormField>
                <FormField :label="t('fields.number')" name="number" :errors="form.errors" optional>
                    <input v-model="form.fields.number" class="input" maxlength="100" />
                </FormField>
                <FormField :label="t('fields.expiresOn')" name="expires_on" :errors="form.errors" optional>
                    <input v-model="form.fields.expires_on" type="date" class="input" />
                </FormField>
                <FormField :label="t('documents.scan')" name="file" :errors="form.errors" :hint="editing?.file_name ? t('documents.replace', { file: isolate(editing.file_name) }) : t('documents.formats')" optional>
                    <input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="input" @change="form.fields.file = $event.target.files[0] ?? null" />
                </FormField>
                <FormActions :saving="form.saving" @cancel="open = false" />
            </form>
        </Modal>
        <ConfirmDialog
            :open="Boolean(deleting)"
            :title="t('documents.deleteTitle')"
            :message="deleting ? t('documents.deleteText', { type: isolate(deleting.type.name) }) : ''"
            :action="() => api.del(`/documents/${deleting.id}`)"
            @close="deleting = null"
            @done="emit('changed')"
        />
    </Panel>
</template>
