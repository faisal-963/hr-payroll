<script setup>
import { ref } from 'vue';
import { api } from '../api';
import { date, dateTime, isolate } from '../format';
import { t } from '../kit/i18n';
import { isLanded, land } from '../landed';
import { toast } from '../toast';
import { useResource } from '../composables/useResource';
import ConfirmDialog from '../components/ConfirmDialog.vue';
import EmptyState from '../components/EmptyState.vue';
import ImportPreview from '../components/ImportPreview.vue';
import LoadError from '../components/LoadError.vue';
import PageHeader from '../components/PageHeader.vue';
import Panel from '../components/Panel.vue';
import Skeleton from '../components/Skeleton.vue';

/** Choose a file, look at what it holds, save it. Nothing is saved before the second step. */
const imports = useResource(() => '/punch-imports');

const file = ref(null);
const preview = ref(null);
const error = ref('');
const busy = ref(false);
const over = ref(false); // a file is being dragged over the box
const input = ref(null);
const undoing = ref(null);

async function send(path, monthFirst) {
    const data = new FormData();
    data.append('file', file.value);
    if (monthFirst != null) data.append('month_first', monthFirst ? '1' : '0');
    busy.value = true;
    error.value = '';
    try {
        return (await api.post(path, data)).data;
    } catch (e) {
        error.value = Object.values(e.errors)[0]?.[0] ?? e.message;
        return null;
    } finally {
        busy.value = false;
    }
}

async function read(chosen, monthFirst = null) {
    over.value = false;
    if (!chosen || busy.value) return;
    file.value = chosen;
    preview.value = await send('/punch-imports/preview', monthFirst);
}

async function save() {
    const saved = await send('/punch-imports', preview.value.month_first);
    if (!saved) return;
    land('imports', saved.id);
    toast.success(t('imports.saved', { n: saved.added }));
    reset();
    imports.load();
}

function reset() {
    file.value = preview.value = null;
    error.value = '';
    if (input.value) input.value.value = ''; // or choosing the same file again would do nothing
}
</script>

<template>
    <PageHeader :title="t('nav.imports')" :subtitle="t('imports.subtitle')" />

    <Panel>
        <ImportPreview v-if="preview" :preview="preview" :filename="file.name" :busy="busy" @save="save" @cancel="reset" @order="(monthFirst) => read(file, monthFirst)" />
        <label v-else class="drop hatch" :class="{ over }" @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="read($event.dataTransfer.files[0])">
            <input ref="input" type="file" accept=".dat,.txt,.csv,.xlsx" class="sr-only" :disabled="busy" @change="read($event.target.files[0])" />
            <span class="btn">{{ busy ? t('imports.reading') : t('imports.choose') }}</span>
            <span class="hatch-label">{{ t('imports.drop') }}</span>
            <span class="hatch-label text-sm">{{ t('imports.formats') }}</span>
        </label>
        <p v-if="error" class="notice notice-danger mt-3" role="alert">{{ error }}</p>
    </Panel>

    <Panel :title="t('imports.history')" class="mt-1">
        <LoadError v-if="imports.error" :error="imports.error" @retry="imports.load" />
        <Skeleton v-else-if="!imports.data" class="h-32 w-full" />
        <EmptyState v-else-if="!imports.data.length" :title="t('imports.empty')" />
        <div v-else class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('fields.file') }}</th>
                        <th>{{ t('imports.period') }}</th>
                        <th class="num">{{ t('imports.added') }}</th>
                        <th class="num">{{ t('imports.skipped') }}</th>
                        <th>{{ t('imports.by') }}</th>
                        <th><span class="sr-only">{{ t('common.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in imports.data" :key="row.id" :class="{ land: isLanded('imports', row.id) }">
                        <td class="font-semibold"><bdi>{{ row.filename }}</bdi></td>
                        <td>{{ date(row.first_day) }} – {{ date(row.last_day) }}</td>
                        <td class="num">{{ row.added }}</td>
                        <td class="num text-soft">{{ row.duplicates + row.skipped }}</td>
                        <td class="text-soft"><bdi>{{ row.by }}</bdi> · {{ dateTime(row.created_at) }}</td>
                        <td class="text-end"><button class="row-action-danger" @click="undoing = row">{{ t('imports.undo') }}</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </Panel>

    <ConfirmDialog
        :open="Boolean(undoing)"
        :title="t('imports.undoTitle')"
        :message="undoing ? t('imports.undoText', { file: isolate(undoing.filename), count: undoing.added }) : ''"
        :confirm-label="t('imports.undo')"
        :action="() => api.del(`/punch-imports/${undoing.id}`)"
        @close="undoing = null"
        @done="imports.load"
    />
</template>

<style scoped>
.drop { display: flex; flex-direction: column; align-items: center; gap: .6rem; padding: 2.5rem 1rem; text-align: center; cursor: pointer; }
.drop.over { outline: 3px solid var(--act); }
.drop:has(:focus-visible) .btn { outline: 3px solid var(--act); outline-offset: 2px; }
</style>
