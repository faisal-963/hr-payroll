<script setup>
import { onMounted, ref } from 'vue';
import { api } from '../api';
import { t } from '../kit/i18n';

/** Filter by department. If the list cannot be loaded, only "all" is offered; the table itself reports the problem. */
const model = defineModel({ type: [String, Number], default: '' });
const departments = ref([]);

onMounted(async () => {
    departments.value = (await api.get('/structure').catch(() => null))?.data.departments ?? [];
});
</script>

<template>
    <select v-model="model" class="input" :aria-label="t('fields.department')">
        <option value="">{{ t('employees.allDepartments') }}</option>
        <option v-for="department in departments" :key="department.id" :value="department.id">{{ department.name }}</option>
    </select>
</template>
