<script setup>
import { computed } from 'vue';
import { query } from '../api';
import { auth } from '../auth';
import { t } from '../kit/i18n';
import AdvancesReport from '../components/reports/AdvancesReport.vue';
import LeaveCalendar from '../components/reports/LeaveCalendar.vue';
import LeaveReport from '../components/reports/LeaveReport.vue';
import HeadcountReport from '../components/reports/HeadcountReport.vue';
import PayrollCost from '../components/reports/PayrollCost.vue';
import PunctualityReport from '../components/reports/PunctualityReport.vue';
import PageHeader from '../components/PageHeader.vue';
import Tabs from '../components/Tabs.vue';

/** Managers see the leave and the punctuality of their people. What is about money or the whole company is only for HR. */
const props = defineProps({ tab: String });

const panels = computed(() => ({
    leave: LeaveReport,
    calendar: LeaveCalendar,
    punctuality: PunctualityReport,
    ...(auth.isHr && { cost: PayrollCost, headcount: HeadcountReport, advances: AdvancesReport }),
}));
const current = computed(() => (props.tab in panels.value ? props.tab : 'leave'));
const tabs = computed(() => Object.keys(panels.value).map((key) => ({ key, label: t(`reports.tabs.${key}`), to: `/reports${query({ tab: key })}` })));
</script>

<template>
    <PageHeader :title="t('nav.reports')" :subtitle="t(auth.isHr ? 'reports.subtitle' : 'reports.subtitleLead')" />
    <Tabs :tabs="tabs" :current="current" />
    <component :is="panels[current]" />
</template>
