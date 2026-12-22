<script setup>
import { computed } from 'vue';
import { query } from '../api';
import { t } from '../kit/i18n';
import ChecklistPanel from '../components/documents/ChecklistPanel.vue';
import TypesPanel from '../components/documents/TypesPanel.vue';
import PageHeader from '../components/PageHeader.vue';
import Tabs from '../components/Tabs.vue';

defineProps({ tab: String });

const panels = { checklist: ChecklistPanel, types: TypesPanel };
const tabs = computed(() => Object.keys(panels).map((key) => ({ key, label: t(`documents.tabs.${key}`), to: `/documents${query({ tab: key })}` })));
</script>

<template>
    <PageHeader :title="t('nav.documents')" :subtitle="t('documents.subtitle')" />
    <Tabs :tabs="tabs" :current="tab" />
    <component :is="panels[tab]" />
</template>
