<script setup>
import { ref } from 'vue';
import { api } from '../api';
import { auth } from '../auth';
import { date, isolate } from '../format';
import { t } from '../kit/i18n';
import { isLanded, land } from '../landed';
import { toast } from '../toast';
import { useForm } from '../composables/useForm';
import { useResource } from '../composables/useResource';
import ConfirmDialog from '../components/ConfirmDialog.vue';
import EmptyState from '../components/EmptyState.vue';
import FormActions from '../components/FormActions.vue';
import FormField from '../components/FormField.vue';
import LoadError from '../components/LoadError.vue';
import Modal from '../components/Modal.vue';
import PageHeader from '../components/PageHeader.vue';
import Panel from '../components/Panel.vue';
import Skeleton from '../components/Skeleton.vue';

/** The rules of the company. Everybody reads them; only HR sees the buttons. */
const policies = useResource(() => '/policies');
const open = ref(false);
const editing = ref(null);
const deleting = ref(null);
const form = useForm({ title: '', body: '' });

function edit(policy = null) {
    editing.value = policy;
    form.reset(policy ? { title: policy.title, body: policy.body } : {});
    open.value = true;
}

async function save() {
    let saved;
    const ok = await form.submit(async (data) => {
        saved = (await (editing.value ? api.put(`/policies/${editing.value.id}`, data) : api.post('/policies', data))).data;
    });
    if (!ok) return;
    land('policies', saved.id);
    toast.success(t('policies.saved'));
    open.value = false;
    policies.load();
}
</script>

<template>
    <PageHeader :title="t('nav.policies')" :subtitle="t('policies.subtitle')">
        <button v-if="auth.isHr" class="btn" @click="edit()">{{ t('policies.new') }}</button>
    </PageHeader>

    <LoadError v-if="policies.error" :error="policies.error" @retry="policies.load" />
    <Skeleton v-else-if="!policies.data" class="h-64 w-full" />
    <EmptyState v-else-if="!policies.data.length" :title="t('policies.empty')" />
    <div v-else class="grid items-start gap-1 lg:grid-cols-2">
        <Panel v-for="policy in policies.data" :key="policy.id" :title="policy.title" :class="{ land: isLanded('policies', policy.id) }">
            <template v-if="auth.isHr" #actions>
                <span>
                    <button class="row-action" @click="edit(policy)">{{ t('common.edit') }}</button>
                    <button class="row-action-danger" @click="deleting = policy">{{ t('common.delete') }}</button>
                </span>
            </template>
            <p class="own-direction whitespace-pre-line">{{ policy.body }}</p>
            <p class="mt-3 text-sm text-soft">{{ t('policies.updated', { date: date(policy.updated_at) }) }}</p>
        </Panel>
    </div>

    <Modal :open="open" :title="editing ? t('policies.edit') : t('policies.new')" wide @close="open = false">
        <form class="space-y-4" @submit.prevent="save">
            <FormField :label="t('policies.name')" name="title" :errors="form.errors"><input v-model="form.fields.title" class="input" maxlength="255" required /></FormField>
            <FormField :label="t('policies.body')" name="body" :errors="form.errors"><textarea v-model="form.fields.body" rows="10" class="input" required></textarea></FormField>
            <FormActions :saving="form.saving" @cancel="open = false" />
        </form>
    </Modal>
    <ConfirmDialog
        :open="Boolean(deleting)"
        :message="deleting ? t('policies.deleteText', { title: isolate(deleting.title) }) : ''"
        :action="() => api.del(`/policies/${deleting.id}`)"
        @close="deleting = null"
        @done="policies.load"
    />
</template>
