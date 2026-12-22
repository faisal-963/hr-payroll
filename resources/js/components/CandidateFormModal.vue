<script setup>
import { watch } from 'vue';
import { api } from '../api';
import { isolate } from '../format';
import { t } from '../kit/i18n';
import { land } from '../landed';
import { toast } from '../toast';
import { useForm } from '../composables/useForm';
import FormActions from './FormActions.vue';
import FormField from './FormField.vue';
import Modal from './Modal.vue';

const props = defineProps({ open: Boolean, vacancyId: Number, candidate: Object });
const emit = defineEmits(['close', 'saved']);

const NAMES = ['name', 'email', 'phone', 'source', 'interview_at', 'expected_salary', 'notes'];
const form = useForm(Object.fromEntries(NAMES.map((name) => [name, ''])));

watch(
    () => props.open,
    (open) => open && form.reset(Object.fromEntries(NAMES.map((name) => [name, props.candidate?.[name] ?? '']))),
);

async function save() {
    let saved;
    const ok = await form.submit(async (fields) => {
        const data = Object.fromEntries(Object.entries(fields).map(([key, value]) => [key, value || null]));
        saved = (await (props.candidate ? api.put(`/candidates/${props.candidate.id}`, data) : api.post(`/vacancies/${props.vacancyId}/candidates`, data))).data;
    });
    if (!ok) return;
    land('candidates', saved.id);
    toast.success(t('recruitment.candidateSaved', { name: isolate(saved.name) }));
    emit('saved');
    emit('close');
}
</script>

<template>
    <Modal :open="open" :title="candidate ? t('recruitment.editCandidate') : t('recruitment.newCandidate')" @close="emit('close')">
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
            <FormField :label="t('fields.name')" name="name" :errors="form.errors" class="sm:col-span-2">
                <input v-model="form.fields.name" class="input" maxlength="255" required />
            </FormField>
            <FormField :label="t('fields.phone')" name="phone" :errors="form.errors" optional><input v-model="form.fields.phone" type="tel" class="input" /></FormField>
            <FormField :label="t('fields.email')" name="email" :errors="form.errors" optional><input v-model="form.fields.email" type="email" class="input" /></FormField>
            <FormField :label="t('fields.source')" name="source" :errors="form.errors" optional><input v-model="form.fields.source" class="input" maxlength="100" /></FormField>
            <FormField :label="t('fields.expectedSalary')" name="expected_salary" :errors="form.errors" optional><input v-model="form.fields.expected_salary" class="input" inputmode="decimal" dir="ltr" /></FormField>
            <FormField :label="t('fields.interview')" name="interview_at" :errors="form.errors" class="sm:col-span-2" optional><input v-model="form.fields.interview_at" type="datetime-local" class="input" /></FormField>
            <FormField :label="t('fields.notes')" name="notes" :errors="form.errors" class="sm:col-span-2" optional><textarea v-model="form.fields.notes" rows="3" class="input"></textarea></FormField>
            <FormActions class="sm:col-span-2" :saving="form.saving" @cancel="emit('close')" />
        </form>
    </Modal>
</template>
