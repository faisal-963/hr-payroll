<script setup>
import { auth } from '../../auth';
import { date } from '../../format';
import { t } from '../../kit/i18n';
import Panel from '../Panel.vue';

/** What this person has from the company. Whoever leaves has to bring it back, so then it is a warning. */
defineProps({ employee: { type: Object, required: true } });
</script>

<template>
    <Panel :title="t('equipment.held')">
        <template v-if="auth.isHr" #actions><RouterLink to="/equipment" class="link">{{ t('nav.equipment') }}</RouterLink></template>
        <p v-if="employee.left_on" class="notice mb-3">{{ t('equipment.bringBack', { date: date(employee.left_on) }) }}</p>
        <ul>
            <li v-for="item in employee.equipment" :key="item.id" class="border-b border-line py-2 last:border-0">
                <p class="font-semibold"><bdi>{{ item.name }}</bdi></p>
                <p class="text-sm text-soft"><bdi v-if="item.serial">{{ item.serial }}</bdi><template v-if="item.serial"> · </template>{{ t('equipment.since', { date: date(item.given_on) }) }}</p>
            </li>
        </ul>
    </Panel>
</template>
