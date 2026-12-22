<script setup>
import { computed } from 'vue';
import { query } from '../api';
import { t } from '../kit/i18n';
import AssignmentsPanel from '../components/schedule/AssignmentsPanel.vue';
import HolidaysPanel from '../components/schedule/HolidaysPanel.vue';
import ShiftsPanel from '../components/schedule/ShiftsPanel.vue';
import PageHeader from '../components/PageHeader.vue';
import Tabs from '../components/Tabs.vue';

defineProps({ tab: String });

const panels = { shifts: ShiftsPanel, assignments: AssignmentsPanel, holidays: HolidaysPanel };
const tabs = computed(() => Object.keys(panels).map((key) => ({ key, label: t(`schedule.tabs.${key}`), to: `/schedule${query({ tab: key })}` })));
</script>

<template>
    <PageHeader :title="t('nav.schedule')" :subtitle="t('schedule.subtitle')" />
    <Tabs :tabs="tabs" :current="tab" />
    <component :is="panels[tab]" />
</template>
