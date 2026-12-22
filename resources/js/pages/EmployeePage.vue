<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { query } from '../api';
import { auth } from '../auth';
import { t } from '../kit/i18n';
import { useResource } from '../composables/useResource';
import Badge from '../components/Badge.vue';
import DetailSkeleton from '../components/DetailSkeleton.vue';
import EmployeeAttendance from '../components/employee/EmployeeAttendance.vue';
import EmployeeFormModal from '../components/EmployeeFormModal.vue';
import EmployeeInfo from '../components/employee/EmployeeInfo.vue';
import LoadError from '../components/LoadError.vue';
import PageHeader from '../components/PageHeader.vue';
import Panel from '../components/Panel.vue';
import RequestList from '../components/RequestList.vue';
import Tabs from '../components/Tabs.vue';

const props = defineProps({ id: { type: Number, required: true }, tab: String, month: String });
const router = useRouter();

const employee = useResource(() => `/employees/${props.id}`);
const editing = ref(false);

const tabs = computed(() =>
    ['info', 'attendance', 'requests'].map((key) => ({ key, label: t(`employees.tabs.${key}`), to: `/employees/${props.id}${query({ tab: key === 'info' ? '' : key })}` })),
);
</script>

<template>
    <LoadError v-if="employee.error" :error="employee.error" what="employee" @retry="employee.load" />
    <DetailSkeleton v-else-if="!employee.data" />
    <template v-else>
        <PageHeader :title="employee.data.name" :subtitle="`${employee.data.position.title} · ${employee.data.department.name}`">
            <div class="flex flex-wrap items-center gap-2">
                <Badge v-if="!employee.data.is_current">{{ t('employees.notHere') }}</Badge>
                <button v-if="id === auth.employeeId" class="btn" @click="router.push('/requests?new=1')">{{ t('requests.new') }}</button>
                <button v-if="auth.isHr" :class="id === auth.employeeId ? 'btn-secondary' : 'btn'" @click="editing = true">{{ t('common.edit') }}</button>
            </div>
        </PageHeader>
        <Tabs :tabs="tabs" :current="tab" />

        <EmployeeInfo v-if="tab === 'info'" :employee="employee.data" :meta="employee.meta" @changed="employee.load" />
        <EmployeeAttendance v-else-if="tab === 'attendance'" :id="id" :month="month" />
        <Panel v-else><RequestList :filters="{ employee_id: id }" /></Panel>

        <EmployeeFormModal v-if="auth.isHr" :open="editing" :employee="employee.data" @close="editing = false" @saved="employee.load" />
    </template>
</template>
