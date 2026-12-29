<script setup>
import { computed, watch } from 'vue';
import { api } from '../api';
import { auth } from '../auth';
import { t } from '../kit/i18n';
import { toast } from '../toast';
import { useForm } from '../composables/useForm';
import { useResource } from '../composables/useResource';
import FormField from '../components/FormField.vue';
import LoadError from '../components/LoadError.vue';
import PageHeader from '../components/PageHeader.vue';
import Panel from '../components/Panel.vue';
import Skeleton from '../components/Skeleton.vue';

const settings = useResource(() => '/settings');
const form = useForm({});
watch(() => settings.data, (data) => data && form.reset(data), { immediate: true });

const decimal = { inputmode: 'decimal', dir: 'ltr' };
// How each value is typed. The words are in the messages under settings.fields and settings.hints.
const groups = computed(() => [
    { title: t('settings.company'), fields: { company_name: {}, currency: { maxlength: 10 }, first_month: { type: 'month', disabled: Boolean(settings.meta?.last_closed) } } },
    { title: t('settings.pay'), fields: { days_per_month: { type: 'number', min: 20, max: 31 }, overtime_rate: decimal, rest_overtime_rate: decimal, insurance_percent: decimal, advance_limit: decimal } },
    { title: t('settings.leave'), fields: { carry_over_days: { type: 'number', min: 0, max: 60 } } },
    { title: t('settings.alerts'), fields: { alert_days: { type: 'number', min: 1, max: 365 } } },
]);

async function save() {
    if (!(await form.submit((data) => api.put('/settings', data)))) return;
    auth.user.currency = form.fields.currency;
    toast.success(t('settings.saved'));
}
</script>

<template>
    <PageHeader :title="t('nav.settings')" :subtitle="t('settings.subtitle')" />
    <LoadError v-if="settings.error" :error="settings.error" @retry="settings.load" />
    <Skeleton v-else-if="!settings.data" class="h-96 w-full" />
    <form v-else class="max-w-3xl space-y-1" @submit.prevent="save">
        <Panel v-for="group in groups" :key="group.title" :title="group.title">
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField v-for="(attributes, name) in group.fields" :key="name" :label="t(`settings.fields.${name}`)" :name="name" :errors="form.errors" :hint="t(`settings.hints.${name}`)">
                    <input v-model="form.fields[name]" class="input" required v-bind="attributes" />
                </FormField>
            </div>
        </Panel>
        <div class="pt-3 text-end"><button class="btn" :disabled="form.saving">{{ form.saving ? t('common.saving') : t('common.save') }}</button></div>
    </form>
</template>
