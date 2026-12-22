<script setup>
import { computed, watch } from 'vue';
import { api } from '../api';
import { date, isolate } from '../format';
import { t } from '../kit/i18n';
import { land } from '../landed';
import { toast } from '../toast';
import { useForm } from '../composables/useForm';
import Fact from './Fact.vue';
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

const c = computed(() => props.candidate);
const applied = computed(() => c.value && (c.value.city || c.value.available_from || c.value.message || c.value.cv_name || c.value.education.length || c.value.experience.length));
const line = (...parts) => parts.filter(Boolean).join(' · ');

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

async function download() {
    try {
        await api.download(`/candidates/${c.value.id}/cv`, c.value.cv_name);
    } catch (e) {
        toast.error(e.message);
    }
}
</script>

<template>
    <Modal :open="open" :title="candidate ? t('recruitment.editCandidate') : t('recruitment.newCandidate')" @close="emit('close')">
        <!-- What the person wrote in the application form. HR reads it, but does not change it. -->
        <dl v-if="applied" class="mb-5 grid gap-3 bg-paper p-3 sm:grid-cols-2">
            <Fact v-if="c.city" :label="t('careers.city')" :value="c.city" />
            <Fact v-if="c.available_from" :label="t('careers.availableFrom')" :value="date(c.available_from)" />
            <Fact v-if="c.experience.length" :label="t('careers.experience')" class="sm:col-span-2">
                <span v-for="(job, i) in c.experience" :key="i" class="block"><bdi>{{ line(job.title, job.company) }}</bdi> <span v-if="job.from" class="text-soft">{{ job.from }} – {{ job.to ?? t('careers.now') }}</span></span>
            </Fact>
            <Fact v-if="c.education.length" :label="t('careers.education')" class="sm:col-span-2">
                <span v-for="(study, i) in c.education" :key="i" class="block"><bdi>{{ line(study.degree, study.school) }}</bdi> <span v-if="study.year" class="text-soft">{{ study.year }}</span></span>
            </Fact>
            <Fact v-if="c.message" :label="t('careers.message')" class="sm:col-span-2"><span class="own-direction block whitespace-pre-line">{{ c.message }}</span></Fact>
            <Fact v-if="c.cv_name" :label="t('careers.cv')" class="sm:col-span-2"><button type="button" class="link" @click="download"><bdi>{{ c.cv_name }}</bdi></button></Fact>
        </dl>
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
