<script setup>
import { computed, ref } from 'vue';
import { api, toForm } from '../api';
import BrandMark from '../kit/BrandMark.vue';
import { t } from '../kit/i18n';
import PrefsSwitch from '../kit/PrefsSwitch.vue';
import { useForm } from '../composables/useForm';
import { useResource } from '../composables/useResource';
import EmptyState from '../components/EmptyState.vue';
import FormField from '../components/FormField.vue';
import LoadError from '../components/LoadError.vue';
import Panel from '../components/Panel.vue';
import Skeleton from '../components/Skeleton.vue';

/** The page for people who do not work here yet: choose a vacancy and apply, without an account. */
const vacancies = useResource(() => '/careers');
const chosen = ref(null);
const sent = ref(false);
const website = ref(''); // hidden from people; only programs fill it in

const blank = () => ({
    name: '', phone: '', email: '', city: '', expected_salary: '', available_from: '', message: '', cv: null,
    experience: [{ title: '', company: '', from: '', to: '' }], education: [{ degree: '', school: '', year: '' }],
});
const form = useForm(blank());
const vacancy = computed(() => vacancies.data?.find(({ id }) => id === chosen.value));

function choose(id) {
    chosen.value = id;
    sent.value = false;
    window.scrollTo({ top: 0 });
}

async function apply() {
    const filled = (rows) => rows.filter((row) => Object.values(row).some(Boolean)); // an untouched row is not an answer
    form.fields.experience = filled(form.fields.experience);
    form.fields.education = filled(form.fields.education);
    if (!(await form.submit((fields) => api.post(`/careers/${chosen.value}`, toForm({ ...fields, website: website.value }))))) return;
    form.reset(blank());
    sent.value = true;
    window.scrollTo({ top: 0 });
}
</script>

<template>
    <div class="mx-auto min-h-screen max-w-4xl p-4 sm:p-8">
        <header class="mb-6 flex flex-wrap items-center justify-between gap-4 bg-panel p-4">
            <div class="flex items-center gap-3">
                <BrandMark class="h-10" />
                <p class="text-lg font-semibold"><bdi>{{ vacancies.meta?.company }}</bdi></p>
            </div>
            <div class="w-44"><PrefsSwitch /></div>
        </header>

        <main>
            <LoadError v-if="vacancies.error" :error="vacancies.error" @retry="vacancies.load" />
            <Skeleton v-else-if="!vacancies.data" class="h-64 w-full" />

            <template v-else-if="!vacancy">
                <h1 class="text-3xl font-bold">{{ t('careers.title') }}</h1>
                <p class="mb-5 text-soft">{{ t('careers.subtitle') }}</p>
                <EmptyState v-if="!vacancies.data.length" :title="t('careers.empty')" />
                <div class="grid gap-1">
                    <Panel v-for="row in vacancies.data" :key="row.id">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <h2 class="text-lg font-semibold"><bdi>{{ row.title }}</bdi></h2>
                                <p class="text-soft"><bdi>{{ row.department }}</bdi></p>
                                <p v-if="row.description" class="own-direction mt-1 whitespace-pre-line">{{ row.description }}</p>
                            </div>
                            <button class="btn" @click="choose(row.id)">{{ t('careers.apply') }}</button>
                        </div>
                    </Panel>
                </div>
            </template>

            <template v-else>
                <button class="link mb-2" @click="choose(null)">{{ t('careers.back') }}</button>
                <h1 class="mb-4 text-3xl font-bold"><bdi>{{ vacancy.title }}</bdi></h1>
                <p v-if="sent" class="notice notice-act" role="status"><strong class="block">{{ t('careers.thanks') }}</strong> {{ t('careers.next') }}</p>
                <form v-else class="grid gap-1" @submit.prevent="apply">
                    <Panel :title="t('careers.you')">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <FormField :label="t('fields.name')" name="name" :errors="form.errors"><input v-model="form.fields.name" class="input" maxlength="255" autocomplete="name" required /></FormField>
                            <FormField :label="t('fields.phone')" name="phone" :errors="form.errors"><input v-model="form.fields.phone" type="tel" class="input" maxlength="50" autocomplete="tel" required /></FormField>
                            <FormField :label="t('fields.email')" name="email" :errors="form.errors" optional><input v-model="form.fields.email" type="email" class="input" autocomplete="email" /></FormField>
                            <FormField :label="t('careers.city')" name="city" :errors="form.errors" optional><input v-model="form.fields.city" class="input" maxlength="100" /></FormField>
                            <FormField :label="t('careers.availableFrom')" name="available_from" :errors="form.errors" optional><input v-model="form.fields.available_from" type="date" class="input" /></FormField>
                            <FormField :label="`${t('fields.expectedSalary')} (${vacancies.meta.currency})`" name="expected_salary" :errors="form.errors" optional><input v-model="form.fields.expected_salary" class="input" inputmode="decimal" dir="ltr" /></FormField>
                            <label class="sr-only" aria-hidden="true">Website <input v-model="website" tabindex="-1" autocomplete="off" /></label>
                        </div>
                    </Panel>

                    <Panel :title="t('careers.experience')">
                        <template #actions><button v-if="form.fields.experience.length < 8" type="button" class="btn-secondary btn-small" @click="form.fields.experience.push({ title: '', company: '', from: '', to: '' })">{{ t('careers.add') }}</button></template>
                        <div v-for="(row, i) in form.fields.experience" :key="i" class="mb-3 grid grid-cols-2 gap-3 last:mb-0 sm:grid-cols-[2fr_2fr_1fr_1fr]">
                            <FormField :label="t('fields.title')" :name="`experience.${i}.title`" :errors="form.errors" class="col-span-2 sm:col-span-1"><input v-model="row.title" class="input" maxlength="150" /></FormField>
                            <FormField :label="t('careers.company')" :name="`experience.${i}.company`" :errors="form.errors" class="col-span-2 sm:col-span-1"><input v-model="row.company" class="input" maxlength="150" /></FormField>
                            <FormField :label="t('careers.fromYear')" :name="`experience.${i}.from`" :errors="form.errors"><input v-model="row.from" type="number" min="1950" max="2100" class="input" /></FormField>
                            <FormField :label="t('careers.toYear')" :name="`experience.${i}.to`" :errors="form.errors"><input v-model="row.to" type="number" min="1950" max="2100" class="input" :placeholder="t('careers.now')" /></FormField>
                        </div>
                    </Panel>

                    <Panel :title="t('careers.education')">
                        <template #actions><button v-if="form.fields.education.length < 5" type="button" class="btn-secondary btn-small" @click="form.fields.education.push({ degree: '', school: '', year: '' })">{{ t('careers.add') }}</button></template>
                        <div v-for="(row, i) in form.fields.education" :key="i" class="mb-3 grid gap-3 last:mb-0 sm:grid-cols-[2fr_2fr_1fr]">
                            <FormField :label="t('careers.degree')" :name="`education.${i}.degree`" :errors="form.errors"><input v-model="row.degree" class="input" maxlength="150" /></FormField>
                            <FormField :label="t('careers.school')" :name="`education.${i}.school`" :errors="form.errors"><input v-model="row.school" class="input" maxlength="150" /></FormField>
                            <FormField :label="t('careers.year')" :name="`education.${i}.year`" :errors="form.errors"><input v-model="row.year" type="number" min="1950" max="2100" class="input" /></FormField>
                        </div>
                    </Panel>

                    <Panel>
                        <div class="grid gap-4">
                            <FormField :label="t('careers.message')" name="message" :errors="form.errors" optional><textarea v-model="form.fields.message" rows="4" class="input" maxlength="2000"></textarea></FormField>
                            <FormField :label="t('careers.cv')" name="cv" :errors="form.errors" :hint="t('careers.cvHint')" optional><input type="file" accept=".pdf" class="input" @change="form.fields.cv = $event.target.files[0] ?? null" /></FormField>
                            <button class="btn justify-self-end" :disabled="form.saving">{{ form.saving ? t('common.saving') : t('careers.send') }}</button>
                        </div>
                    </Panel>
                </form>
            </template>
        </main>
    </div>
</template>
