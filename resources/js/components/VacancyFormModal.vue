<script setup>
import { watch } from 'vue';
import { api } from '../api';
import { t } from '../kit/i18n';
import { toast } from '../toast';
import { useForm } from '../composables/useForm';
import { useResource } from '../composables/useResource';
import FormActions from './FormActions.vue';
import FormField from './FormField.vue';
import Modal from './Modal.vue';

const props = defineProps({ open: Boolean, vacancy: Object });
const emit = defineEmits(['close', 'saved']);

const structure = useResource(() => '/structure');
const form = useForm({ position_id: '', openings: 1, is_open: true, description: '' });

watch(
    () => props.open,
    (open) => open && form.reset(props.vacancy ? { ...props.vacancy, position_id: props.vacancy.position.id, description: props.vacancy.description ?? '' } : {}),
    { immediate: true },
);

async function save() {
    let saved;
    const ok = await form.submit(async ({ position_id, openings, is_open, description }) => {
        const data = { position_id, openings, is_open, description: description || null };
        saved = (await (props.vacancy ? api.put(`/vacancies/${props.vacancy.id}`, data) : api.post('/vacancies', data))).data;
    });
    if (!ok) return;
    toast.success(t('recruitment.saved'));
    emit('saved', saved);
    emit('close');
}
</script>

<template>
    <Modal :open="open" :title="vacancy ? t('recruitment.edit') : t('recruitment.new')" @close="emit('close')">
        <form class="space-y-4" @submit.prevent="save">
            <FormField :label="t('fields.position')" name="position_id" :errors="form.errors">
                <select v-model="form.fields.position_id" class="input" required>
                    <option value="" disabled>{{ t('common.choose') }}</option>
                    <optgroup v-for="department in structure.data?.departments.filter(({ positions }) => positions.length)" :key="department.id" :label="department.name">
                        <option v-for="position in department.positions" :key="position.id" :value="position.id">{{ position.title }} ({{ t('structure.filled', { filled: position.filled, planned: position.headcount }) }})</option>
                    </optgroup>
                </select>
            </FormField>
            <FormField :label="t('recruitment.openings')" name="openings" :errors="form.errors">
                <input v-model="form.fields.openings" type="number" min="1" max="999" class="input" required />
            </FormField>
            <FormField :label="t('fields.description')" name="description" :errors="form.errors" optional>
                <textarea v-model="form.fields.description" rows="3" class="input"></textarea>
            </FormField>
            <label v-if="vacancy" class="flex items-center gap-2"><input v-model="form.fields.is_open" type="checkbox" class="size-4 accent-act" /> {{ t('recruitment.isOpen') }}</label>
            <FormActions :saving="form.saving" @cancel="emit('close')" />
        </form>
    </Modal>
</template>
