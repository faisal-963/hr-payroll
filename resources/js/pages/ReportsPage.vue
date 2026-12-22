<script setup>
import { computed } from 'vue';
import { query } from '../api';
import { auth } from '../auth';
import { t } from '../kit/i18n';
import AdvancesReport from '../components/reports/AdvancesReport.vue';
import LeaveReport from '../components/reports/LeaveReport.vue';
import PageHeader from '../components/PageHeader.vue';
import Tabs from '../components/Tabs.vue';

/** Managers see the leave of their people. Advances are money, so they are only for HR. */
const props = defineProps({ tab: String });

const panels = computed(() => (auth.isHr ? { leave: LeaveReport, advances: AdvancesReport } : { leave: LeaveReport }));
const current = computed(() => (props.tab in panels.value ? props.tab : 'leave'));
const tabs = computed(() => Object.keys(panels.value).map((key) => ({ key, label: t(`reports.tabs.${key}`), to: `/reports${query({ tab: key })}` })));
</script>

<template>
    <PageHeader :title="t('nav.reports')" :subtitle="t('reports.subtitle')" />
    <Tabs v-if="tabs.length > 1" :tabs="tabs" :current="current" />
    <component :is="panels[current]" />
</template>
