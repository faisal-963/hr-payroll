<script setup>
import { ref } from 'vue';
import { api } from '../../api';
import { date as formatDate, t } from '../../kit/i18n';
import { isolate } from '../../format';
import { isLanded, land } from '../../landed';
import { toast } from '../../toast';
import { useForm } from '../../composables/useForm';
import { useResource } from '../../composables/useResource';
import ConfirmDialog from '../ConfirmDialog.vue';
import EmptyState from '../EmptyState.vue';
import FormField from '../FormField.vue';
import LoadError from '../LoadError.vue';
import Panel from '../Panel.vue';
import Skeleton from '../Skeleton.vue';

/** Days on which nobody is expected. They are not an absence and are not taken off a leave. */
const year = ref(new Date().getFullYear());
const holidays = useResource(() => `/holidays?year=${year.value}`);
const deleting = ref(null);
const form = useForm({ date: '', name: '' });

async function add() {
    let saved;
    const ok = await form.submit(async (data) => {
        saved = (await api.post('/holidays', data)).data;
    });
    if (!ok) return;
    land('holidays', saved.id);
    toast.success(t('holidays.saved'));
    form.reset(); // the next one can be typed right away
    if (Number(saved.date.slice(0, 4)) === year.value) holidays.load();
    else year.value = Number(saved.date.slice(0, 4));
}
</script>

<template>
    <Panel :title="t('schedule.tabs.holidays')">
        <template #actions>
            <div class="pieces items-stretch">
                <button class="btn-secondary btn-small" :aria-label="t('holidays.previousYear')" @click="year--"><span class="rtl:rotate-180">‹</span></button>
                <strong class="bg-paper px-4 py-1 tabular-nums">{{ year }}</strong>
                <button class="btn-secondary btn-small" :aria-label="t('holidays.nextYear')" @click="year++"><span class="rtl:rotate-180">›</span></button>
            </div>
        </template>

        <form class="mb-4 flex flex-wrap items-start gap-2" @submit.prevent="add">
            <FormField name="date" :errors="form.errors"><input v-model="form.fields.date" type="date" class="input" required :aria-label="t('fields.date')" /></FormField>
            <FormField name="name" :errors="form.errors" class="min-w-52 flex-1 sm:max-w-xs"><input v-model="form.fields.name" class="input" maxlength="255" required :placeholder="t('holidays.name')" :aria-label="t('holidays.name')" /></FormField>
            <button class="btn" :disabled="form.saving">{{ t('holidays.add') }}</button>
        </form>

        <LoadError v-if="holidays.error" :error="holidays.error" @retry="holidays.load" />
        <Skeleton v-else-if="!holidays.data" class="h-32 w-full" />
        <EmptyState v-else-if="!holidays.data.length" :title="t('holidays.empty')" />
        <ul v-else>
            <li v-for="holiday in holidays.data" :key="holiday.id" class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-2 last:border-0" :class="{ land: isLanded('holidays', holiday.id) }">
                <span><strong class="font-semibold"><bdi>{{ holiday.name }}</bdi></strong> <span class="text-soft">{{ formatDate(holiday.date, { weekday: 'long', day: 'numeric', month: 'long' }) }}</span></span>
                <button class="row-action-danger" @click="deleting = holiday">{{ t('common.delete') }}</button>
            </li>
        </ul>
    </Panel>

    <ConfirmDialog
        :open="Boolean(deleting)"
        :title="t('holidays.deleteTitle')"
        :message="deleting ? t('holidays.deleteText', { name: isolate(deleting.name) }) : ''"
        :action="() => api.del(`/holidays/${deleting.id}`)"
        @close="deleting = null"
        @done="holidays.load"
    />
</template>
