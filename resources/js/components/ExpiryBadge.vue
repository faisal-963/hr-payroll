<script setup>
import { computed } from 'vue';
import { t } from '../kit/i18n';
import Badge from './Badge.vue';

/** "Expired" or "12 days left". Nothing while there is still plenty of time. */
const props = defineProps({ days: Number });
const SOON = 60;

const text = computed(() => (props.days < 0 ? t('documents.expired') : props.days === 0 ? t('documents.today') : t('documents.left', { n: props.days })));
</script>

<template>
    <Badge v-if="days != null && days <= SOON" :tone="days < 0 ? 'danger' : 'warn'">{{ text }}</Badge>
</template>
