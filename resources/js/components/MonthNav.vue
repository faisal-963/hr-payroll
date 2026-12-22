<script setup>
import { computed } from 'vue';
import { addMonths, longMonth } from '../format';
import { t } from '../kit/i18n';

/** Previous month, the month itself (a native picker, for a big jump), next month. `max` stops it, e.g. at the current month. */
const props = defineProps({ max: String });
const month = defineModel({ type: String, required: true });

const atEnd = computed(() => Boolean(props.max) && month.value >= props.max);
const pick = (value) => /^\d{4}-\d{2}$/.test(value) && (month.value = props.max && value > props.max ? props.max : value);
</script>

<template>
    <div class="pieces items-stretch" role="group" :aria-label="t('fields.month')">
        <button type="button" class="btn-secondary px-3!" :aria-label="t('months.previous')" @click="month = addMonths(month, -1)"><span class="rtl:rotate-180">‹</span></button>
        <label class="relative grid min-w-40 place-items-center bg-panel px-4 font-semibold focus-within:outline-3 focus-within:outline-act">
            {{ longMonth(month) }}
            <input type="month" :value="month" :max="max" class="absolute inset-0 cursor-pointer opacity-0" :aria-label="t('fields.month')" @change="pick($event.target.value)" @click="$event.target.showPicker?.()" />
        </label>
        <button type="button" class="btn-secondary px-3!" :disabled="atEnd" :aria-label="t('months.next')" @click="month = addMonths(month, 1)"><span class="rtl:rotate-180">›</span></button>
    </div>
</template>
