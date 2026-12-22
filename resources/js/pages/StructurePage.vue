<script setup>
import { computed, ref } from 'vue';
import { api, query } from '../api';
import { isolate } from '../format';
import { t } from '../kit/i18n';
import { land } from '../landed';
import { toast } from '../toast';
import { useForm } from '../composables/useForm';
import { useResource } from '../composables/useResource';
import ConfirmDialog from '../components/ConfirmDialog.vue';
import DepartmentNode from '../components/structure/DepartmentNode.vue';
import EmptyState from '../components/EmptyState.vue';
import FormActions from '../components/FormActions.vue';
import FormField from '../components/FormField.vue';
import LoadError from '../components/LoadError.vue';
import Modal from '../components/Modal.vue';
import PageHeader from '../components/PageHeader.vue';
import Panel from '../components/Panel.vue';
import PersonNode from '../components/structure/PersonNode.vue';
import Skeleton from '../components/Skeleton.vue';
import Tabs from '../components/Tabs.vue';

/** Departments with their positions, and who reports to whom. The API sends flat lists; the trees are built here. */
defineProps({ tab: String });

const structure = useResource(() => '/structure');
const tabs = computed(() => ['departments', 'people'].map((key) => ({ key, label: t(`structure.tabs.${key}`), to: `/structure${query({ tab: key })}` })));

/** [{ id, <parent> }] → the same items, each with its `children`. */
function tree(items, parent) {
    const nodes = new Map(items.map((item) => [item.id, { ...item, children: [] }]));
    const roots = [];
    for (const node of nodes.values()) (nodes.get(node[parent])?.children ?? roots).push(node);
    return roots;
}
const departments = computed(() => tree(structure.data?.departments ?? [], 'parent_id'));
const people = computed(() => tree(structure.data?.people ?? [], 'manager_id'));

// One dialog for both: what = 'department' | 'position', item = null for a new one.
const dialog = ref(null);
const deleting = ref(null);
const form = useForm({ name: '', parent_id: '', department_id: '', title: '', headcount: 1 });

function edit(what, item, defaults = {}) {
    form.reset({ ...defaults, ...(item && (what === 'department' ? { name: item.name, parent_id: item.parent_id ?? '' } : { ...item })) });
    dialog.value = { what, item };
}

async function save() {
    const { what, item } = dialog.value;
    const path = `/${what}s`;
    let saved;
    const ok = await form.submit(async (f) => {
        const data = what === 'department' ? { name: f.name, parent_id: f.parent_id || null } : { department_id: f.department_id, title: f.title, headcount: f.headcount };
        saved = (await (item ? api.put(`${path}/${item.id}`, data) : api.post(path, data))).data;
    });
    if (!ok) return;
    land(path, saved.id);
    toast.success(t('structure.saved', { name: isolate(saved.name ?? saved.title) }));
    dialog.value = null;
    structure.load();
}
</script>

<template>
    <PageHeader :title="t('nav.structure')" :subtitle="t('structure.subtitle')">
        <button v-if="tab === 'departments'" class="btn" @click="edit('department')">{{ t('structure.newDepartment') }}</button>
    </PageHeader>
    <Tabs :tabs="tabs" :current="tab" />

    <Panel>
        <LoadError v-if="structure.error" :error="structure.error" @retry="structure.load" />
        <div v-else-if="!structure.data" class="space-y-2"><Skeleton v-for="row in 6" :key="row" class="h-10 w-full" /></div>
        <template v-else-if="tab === 'departments'">
            <EmptyState v-if="!departments.length" :title="t('structure.empty')"><button class="btn" @click="edit('department')">{{ t('structure.newDepartment') }}</button></EmptyState>
            <ul v-else class="space-y-4">
                <DepartmentNode
                    v-for="department in departments"
                    :key="department.id"
                    :department="department"
                    @edit="edit"
                    @remove="(what, item) => (deleting = { what, item })"
                />
            </ul>
        </template>
        <ul v-else class="table-scroll space-y-1">
            <PersonNode v-for="person in people" :key="person.id" :person="person" />
        </ul>
    </Panel>

    <Modal :open="Boolean(dialog)" :title="dialog ? t(`structure.${dialog.item ? 'edit' : 'new'}${dialog.what === 'department' ? 'Department' : 'Position'}`) : ''" @close="dialog = null">
        <form class="space-y-4" @submit.prevent="save">
            <template v-if="dialog?.what === 'department'">
                <FormField :label="t('fields.name')" name="name" :errors="form.errors">
                    <input v-model="form.fields.name" class="input" maxlength="255" required />
                </FormField>
                <FormField :label="t('structure.parent')" name="parent_id" :errors="form.errors" optional>
                    <select v-model="form.fields.parent_id" class="input">
                        <option value="">{{ t('structure.noParent') }}</option>
                        <option v-for="department in structure.data?.departments.filter(({ id }) => id !== dialog.item?.id)" :key="department.id" :value="department.id">{{ department.name }}</option>
                    </select>
                </FormField>
            </template>
            <template v-else>
                <FormField :label="t('fields.title')" name="title" :errors="form.errors">
                    <input v-model="form.fields.title" class="input" maxlength="255" required />
                </FormField>
                <FormField :label="t('fields.department')" name="department_id" :errors="form.errors">
                    <select v-model="form.fields.department_id" class="input" required>
                        <option v-for="department in structure.data?.departments" :key="department.id" :value="department.id">{{ department.name }}</option>
                    </select>
                </FormField>
                <FormField :label="t('structure.headcount')" name="headcount" :errors="form.errors" :hint="t('structure.headcountHint')">
                    <input v-model="form.fields.headcount" type="number" min="0" max="9999" class="input" required />
                </FormField>
            </template>
            <FormActions :saving="form.saving" @cancel="dialog = null" />
        </form>
    </Modal>
    <ConfirmDialog
        :open="Boolean(deleting)"
        :message="deleting ? t('structure.deleteText', { name: isolate(deleting.item.name ?? deleting.item.title) }) : ''"
        :action="() => api.del(`/${deleting.what}s/${deleting.item.id}`)"
        @close="deleting = null"
        @done="structure.load"
    />
</template>
