<script setup>
import { computed, ref } from 'vue';
import { t } from '../../kit/i18n';
import PieceBar from '../../kit/PieceBar.vue';
import { useResource } from '../../composables/useResource';
import EmptyState from '../EmptyState.vue';
import LoadError from '../LoadError.vue';
import Panel from '../Panel.vue';
import Skeleton from '../Skeleton.vue';

/** Who still has to hand in which of the required papers. An expired one counts as missing. */
const list = useResource(() => '/documents/checklist');
const onlyMissing = ref(true);

const rows = computed(() => list.data?.filter((row) => !onlyMissing.value || row.missing.length) ?? []);
const all = (row) => row.received.length + row.missing.length;
</script>

<template>
    <Panel>
        <label class="mb-4 flex items-center gap-2"><input v-model="onlyMissing" type="checkbox" class="size-4 accent-act" /> {{ t('documents.onlyMissing') }}</label>
        <LoadError v-if="list.error" :error="list.error" @retry="list.load" />
        <Skeleton v-else-if="!list.data" class="h-64 w-full" />
        <EmptyState v-else-if="!rows.length" :title="t('documents.complete')" />
        <div v-else class="table-scroll cards">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('fields.employee') }}</th>
                        <th>{{ t('documents.missingTitle') }}</th>
                        <th>{{ t('documents.received') }}</th>
                        <th class="w-48">{{ t('documents.progress') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in rows" :key="row.employee.id">
                        <td><RouterLink :to="`/employees/${row.employee.id}`" class="link"><bdi>{{ row.employee.name }}</bdi></RouterLink></td>
                        <!-- On a phone the rows are cards without the header, so each line says what it is. -->
                        <td class="whitespace-normal!"><span class="text-soft sm:hidden">{{ t('documents.missingTitle') }}: </span><bdi>{{ row.missing.join(t('common.comma')) || '—' }}</bdi></td>
                        <td class="whitespace-normal! text-soft"><span class="sm:hidden">{{ t('documents.received') }}: </span><bdi>{{ row.received.join(t('common.comma')) || '—' }}</bdi></td>
                        <td><PieceBar :percent="all(row) ? (row.received.length / all(row)) * 100 : 100" :label="t('structure.filled', { filled: row.received.length, planned: all(row) })" /></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </Panel>
</template>
