<script setup>
import { ref } from 'vue';
import { api } from '../../api';
import { duration, isolate, leftToRight } from '../../format';
import { date as formatDate, t } from '../../kit/i18n';
import { isLanded, land } from '../../landed';
import { toast } from '../../toast';
import { useForm } from '../../composables/useForm';
import { useResource } from '../../composables/useResource';
import ConfirmDialog from '../ConfirmDialog.vue';
import FormActions from '../FormActions.vue';
import FormField from '../FormField.vue';
import LoadError from '../LoadError.vue';
import Modal from '../Modal.vue';
import Panel from '../Panel.vue';
import Skeleton from '../Skeleton.vue';

const shifts = useResource(() => '/shifts');
const open = ref(false);
const editing = ref(null);
const deleting = ref(null);
const form = useForm({ name: '', starts_at: '08:00', ends_at: '16:00', break_minutes: 30, grace_minutes: 10, work_days: [0, 1, 2, 3, 4] });

const DAYS = [0, 1, 2, 3, 4, 5, 6];
/** 0 → "Sun". 1 March 2026 was a Sunday. */
const dayName = (day, weekday = 'short') => formatDate(`2026-03-0${day + 1}`, { weekday });

function edit(shift = null) {
    editing.value = shift;
    form.reset(shift ? { ...shift, work_days: [...shift.work_days] } : { work_days: [0, 1, 2, 3, 4] });
    open.value = true;
}

async function save() {
    let saved;
    const ok = await form.submit(async (data) => {
        saved = (await (editing.value ? api.put(`/shifts/${editing.value.id}`, data) : api.post('/shifts', data))).data;
    });
    if (!ok) return;
    land('shifts', saved.id);
    toast.success(t('shifts.saved', { name: isolate(saved.name) }));
    open.value = false;
    shifts.load();
}
</script>

<template>
    <Panel :title="t('schedule.tabs.shifts')">
        <template #actions><button class="btn" @click="edit()">{{ t('shifts.new') }}</button></template>
        <LoadError v-if="shifts.error" :error="shifts.error" @retry="shifts.load" />
        <Skeleton v-else-if="!shifts.data" class="h-40 w-full" />
        <div v-else class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('fields.name') }}</th>
                        <th>{{ t('shifts.hours') }}</th>
                        <th>{{ t('shifts.days') }}</th>
                        <th>{{ t('shifts.break') }}</th>
                        <th>{{ t('shifts.grace') }}</th>
                        <th class="num">{{ t('nav.employees') }}</th>
                        <th><span class="sr-only">{{ t('common.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="shift in shifts.data" :key="shift.id" :class="{ land: isLanded('shifts', shift.id) }">
                        <td class="font-semibold"><bdi>{{ shift.name }}</bdi></td>
                        <td>{{ leftToRight(`${shift.starts_at}–${shift.ends_at}`) }} <span class="text-soft">{{ duration(shift.net_minutes) }}</span></td>
                        <td>
                            <span class="pieces" :aria-label="shift.work_days.map((day) => dayName(day, 'long')).join(t('common.comma'))" role="img">
                                <span v-for="day in DAYS" :key="day" class="px-1.5 text-sm" :class="shift.work_days.includes(day) ? 'bg-piece text-on-piece' : 'hatch text-soft'">{{ dayName(day) }}</span>
                            </span>
                        </td>
                        <td class="text-soft">{{ duration(shift.break_minutes) }}</td>
                        <td class="text-soft">{{ duration(shift.grace_minutes) }}</td>
                        <td class="num">{{ shift.employees }}</td>
                        <td class="text-end">
                            <button class="row-action" @click="edit(shift)">{{ t('common.edit') }}</button>
                            <button class="row-action-danger" @click="deleting = shift">{{ t('common.delete') }}</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </Panel>

    <Modal :open="open" :title="editing ? t('shifts.edit') : t('shifts.new')" @close="open = false">
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
            <FormField :label="t('fields.name')" name="name" :errors="form.errors" class="sm:col-span-2">
                <input v-model="form.fields.name" class="input" maxlength="255" required />
            </FormField>
            <FormField :label="t('fields.from')" name="starts_at" :errors="form.errors">
                <input v-model="form.fields.starts_at" type="time" class="input" required />
            </FormField>
            <FormField :label="t('fields.to')" name="ends_at" :errors="form.errors" :hint="form.fields.ends_at <= form.fields.starts_at ? t('shifts.nextDay') : ''">
                <input v-model="form.fields.ends_at" type="time" class="input" required />
            </FormField>
            <FormField :label="t('shifts.breakMinutes')" name="break_minutes" :errors="form.errors" :hint="t('shifts.breakHint')">
                <input v-model="form.fields.break_minutes" type="number" min="0" max="240" class="input" required />
            </FormField>
            <FormField :label="t('shifts.graceMinutes')" name="grace_minutes" :errors="form.errors" :hint="t('shifts.graceHint')">
                <input v-model="form.fields.grace_minutes" type="number" min="0" max="120" class="input" required />
            </FormField>
            <fieldset class="sm:col-span-2">
                <legend class="mb-1 font-semibold">{{ t('shifts.days') }}</legend>
                <div class="flex flex-wrap gap-1">
                    <label v-for="day in DAYS" :key="day" class="flex items-center gap-1.5 bg-paper px-2.5 py-1.5"><input v-model="form.fields.work_days" type="checkbox" :value="day" class="size-4 accent-act" /> {{ dayName(day) }}</label>
                </div>
                <p v-if="form.errors.work_days" class="mt-1 text-sm text-danger" role="alert">{{ form.errors.work_days[0] }}</p>
            </fieldset>
            <FormActions class="sm:col-span-2" :saving="form.saving" @cancel="open = false" />
        </form>
    </Modal>
    <ConfirmDialog
        :open="Boolean(deleting)"
        :title="t('shifts.deleteTitle')"
        :message="deleting ? t('shifts.deleteText', { name: isolate(deleting.name) }) : ''"
        :action="() => api.del(`/shifts/${deleting.id}`)"
        @close="deleting = null"
        @done="shifts.load"
    />
</template>
