<script setup>
import { label, tone } from '../labels';
import Badge from './Badge.vue';

/** Badge for a code of the API: <StatusBadge of="requestStatuses" :value="request.status" />. The groups are in labels.js. */
defineProps({ of: String, value: String });
</script>

<template>
    <Badge :tone="tone(of, value)">{{ label(of, value) }}</Badge>
</template>
