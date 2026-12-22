<script setup>
import { t } from '../kit/i18n';

/** ‹ 2026 › */
const year = defineModel({ type: Number, required: true });
</script>

<template>
    <div class="pieces items-stretch">
        <button class="btn-secondary btn-small" :aria-label="t('holidays.previousYear')" @click="year--"><span class="rtl:rotate-180">‹</span></button>
        <strong class="bg-paper px-4 py-1 tabular-nums">{{ year }}</strong>
        <button class="btn-secondary btn-small" :aria-label="t('holidays.nextYear')" @click="year++"><span class="rtl:rotate-180">›</span></button>
    </div>
</template>
