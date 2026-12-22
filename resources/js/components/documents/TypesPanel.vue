<script setup>
import { ref } from 'vue';
import { api } from '../../api';
import { isolate } from '../../format';
import { t } from '../../kit/i18n';
import { isLanded, land } from '../../landed';
import { toast } from '../../toast';
import { useForm } from '../../composables/useForm';
import { useResource } from '../../composables/useResource';
import Badge from '../Badge.vue';
import ConfirmDialog from '../ConfirmDialog.vue';
import EmptyState from '../EmptyState.vue';
import FormActions from '../FormActions.vue';
import FormField from '../FormField.vue';
import LoadError from '../LoadError.vue';
import Modal from '../Modal.vue';
import Panel from '../Panel.vue';
import Skeleton from '../Skeleton.vue';

/** Which kinds of papers there are, and which of them everybody has to hand in. */
const types = useResource(() => '/document-types');
const open = ref(false);
const editing = ref(null);
const deleting = ref(null);
const form = useForm({ name: '', is_required: false });

function edit(type = null) {
    editing.value = type;
    form.reset(type ? { name: type.name, is_required: type.is_required } : {});
    open.value = true;
}

async function save() {
    let saved;
    const ok = await form.submit(async (data) => {
        saved = (await (editing.value ? api.put(`/document-types/${editing.value.id}`, data) : api.post('/document-types', data))).data;
    });
    if (!ok) return;
    land('documentTypes', saved.id);
    toast.success(t('structure.saved', { name: isolate(saved.name) }));
    open.value = false;
    types.load();
}
</script>

<template>
    <Panel :title="t('documents.tabs.types')">
        <template #actions><button class="btn" @click="edit()">{{ t('documents.newType') }}</button></template>
        <LoadError v-if="types.error" :error="types.error" @retry="types.load" />
        <Skeleton v-else-if="!types.data" class="h-40 w-full" />
        <EmptyState v-else-if="!types.data.length" :title="t('documents.noTypes')" />
        <div v-else class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('fields.name') }}</th>
                        <th>{{ t('fields.status') }}</th>
                        <th class="num">{{ t('documents.title') }}</th>
                        <th><span class="sr-only">{{ t('common.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="type in types.data" :key="type.id" :class="{ land: isLanded('documentTypes', type.id) }">
                        <td class="font-semibold"><bdi>{{ type.name }}</bdi></td>
                        <td><Badge :tone="type.is_required ? 'act' : 'soft'">{{ type.is_required ? t('documents.required') : t('documents.notRequired') }}</Badge></td>
                        <td class="num">{{ type.documents }}</td>
                        <td class="text-end">
                            <button class="row-action" @click="edit(type)">{{ t('common.edit') }}</button>
                            <button class="row-action-danger" @click="deleting = type">{{ t('common.delete') }}</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </Panel>

    <Modal :open="open" :title="editing ? t('documents.editType') : t('documents.newType')" @close="open = false">
        <form class="space-y-4" @submit.prevent="save">
            <FormField :label="t('fields.name')" name="name" :errors="form.errors"><input v-model="form.fields.name" class="input" maxlength="255" required /></FormField>
            <label class="flex items-center gap-2"><input v-model="form.fields.is_required" type="checkbox" class="size-4 accent-act" /> {{ t('documents.requiredLabel') }}</label>
            <FormActions :saving="form.saving" @cancel="open = false" />
        </form>
    </Modal>
    <ConfirmDialog
        :open="Boolean(deleting)"
        :message="deleting ? t('structure.deleteText', { name: isolate(deleting.name) }) : ''"
        :action="() => api.del(`/document-types/${deleting.id}`)"
        @close="deleting = null"
        @done="types.load"
    />
</template>
