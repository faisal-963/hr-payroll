<script setup>
import { computed } from 'vue';
import { date, number } from '../format';
import { t } from '../kit/i18n';
import PieceStats from '../kit/PieceStats.vue';

/** What a fingerprint file holds: what will be saved, and what will be left out and why. */
const props = defineProps({ preview: { type: Object, required: true }, filename: String, busy: Boolean });
defineEmits(['save', 'cancel', 'order']);

const stats = computed(() => {
    const p = props.preview;
    return [
        { label: t('imports.fresh'), value: number(p.added), note: p.first_day ? `${date(p.first_day)} – ${date(p.last_day)}` : undefined },
        { label: t('imports.people'), value: p.employees },
        { label: t('imports.duplicates'), value: number(p.duplicates), note: t('imports.duplicatesNote') },
    ];
});
</script>

<template>
    <h2 class="mb-3 text-lg font-semibold"><bdi>{{ filename }}</bdi></h2>
    <PieceStats :stats="stats" class="preview" />

    <!-- 03/04 could be March or April, and nothing in the file tells. A wrong guess would put everything on the wrong days. -->
    <fieldset v-if="preview.ambiguous_dates" class="notice mt-3">
        <legend class="contents font-semibold">{{ t('imports.dateOrder') }}</legend>
        <div class="mt-1 flex flex-wrap gap-4">
            <label class="flex items-center gap-2"><input type="radio" name="order" :checked="!preview.month_first" :disabled="busy" @change="$emit('order', false)" /> {{ t('imports.dayFirst') }}</label>
            <label class="flex items-center gap-2"><input type="radio" name="order" :checked="preview.month_first" :disabled="busy" @change="$emit('order', true)" /> {{ t('imports.monthFirst') }}</label>
        </div>
    </fieldset>

    <div v-if="preview.unknown_count" class="notice mt-3">
        <p class="font-semibold">{{ t('imports.unknown', { n: preview.unknown_count }) }}</p>
        <p>{{ t('imports.unknownText') }} <span v-for="(row, i) in preview.unknown" :key="row.code"><bdi class="font-semibold">{{ row.code }}</bdi> ({{ row.count }}){{ i < preview.unknown.length - 1 ? t('common.comma') : '' }}</span></p>
    </div>
    <div v-if="preview.unreadable_count" class="notice mt-3">
        <p class="font-semibold">{{ t('imports.unreadable', { n: preview.unreadable_count }) }}</p>
        <ul class="text-sm">
            <li v-for="row in preview.unreadable.slice(0, 5)" :key="row.line">{{ t('imports.line', { line: row.line }) }} <bdi class="text-soft">{{ row.text }}</bdi></li>
        </ul>
    </div>
    <p v-if="preview.closed" class="notice mt-3">{{ t('imports.closed', { n: preview.closed }) }}</p>
    <p v-if="preview.future" class="notice mt-3">{{ t('imports.future', { n: preview.future }) }}</p>

    <div class="mt-5 flex flex-wrap justify-end gap-2">
        <button type="button" class="btn-secondary" @click="$emit('cancel')">{{ t('imports.other') }}</button>
        <button type="button" class="btn" :disabled="busy || !preview.added" @click="$emit('save')">{{ preview.added ? t('imports.save', { n: preview.added }) : t('imports.nothingNew') }}</button>
    </div>
</template>

<style scoped>
.preview :deep(.bg-panel) { background: var(--paper); }
</style>
