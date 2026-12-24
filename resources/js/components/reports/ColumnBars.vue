<script setup>
import { computed } from 'vue';

/**
 * Upright bars next to each other, for months or weekdays.
 * `columns` = [{ key, label, text, note?, parts: [{ value, color }] }]: the parts are stacked, `text` stands above them.
 */
const props = defineProps({ columns: { type: Array, required: true } });

const total = (column) => column.parts.reduce((sum, part) => sum + part.value, 0);
const largest = computed(() => Math.max(...props.columns.map(total), 1)); // never 0: it divides
const percent = (value) => (value / largest.value) * 100;
</script>

<template>
    <div class="flex gap-1.5 sm:gap-4">
        <div v-for="column in columns" :key="column.key" class="min-w-0 flex-1 text-center">
            <p class="truncate font-semibold tabular-nums">{{ column.text }}</p>
            <div class="mt-1 flex h-36 flex-col gap-0.5" aria-hidden="true">
                <span v-if="percent(total(column)) < 100" class="hatch flex-1"></span>
                <template v-for="part in column.parts" :key="part.color">
                    <span v-if="part.value > 0" class="cut-up min-h-1" :style="{ height: `${percent(part.value)}%`, background: part.color }"></span>
                </template>
            </div>
            <p class="mt-1 truncate text-sm">{{ column.label }}</p>
            <p v-if="column.note" class="truncate text-sm text-soft">{{ column.note }}</p>
        </div>
    </div>
</template>
