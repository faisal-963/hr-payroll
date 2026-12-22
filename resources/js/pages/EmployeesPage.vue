<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { api } from '../api';
import { auth } from '../auth';
import { date, isolate } from '../format';
import { t } from '../kit/i18n';
import { isLanded } from '../landed';
import { toast } from '../toast';
import { useList } from '../composables/useList';
import { useNewForm } from '../composables/useNewForm';
import ConfirmDialog from '../components/ConfirmDialog.vue';
import DepartmentSelect from '../components/DepartmentSelect.vue';
import EmployeeFormModal from '../components/EmployeeFormModal.vue';
import ListTable from '../components/ListTable.vue';
import PageHeader from '../components/PageHeader.vue';
import Panel from '../components/Panel.vue';
import SearchInput from '../components/SearchInput.vue';

const router = useRouter();

const search = ref('');
const departmentId = ref('');
const left = ref(false);
const list = useList('/employees', () => ({ search: search.value, department_id: departmentId.value, left: left.value }));

const creating = useNewForm();
const editing = ref(null);
const deleting = ref(null);
const columns = computed(() => (auth.isHr ? 7 : 6));

function deleted() {
    toast.success(t('employees.deleted', { name: isolate(deleting.value.name) }));
    list.load();
}
</script>

<template>
    <PageHeader :title="t('nav.employees')" :subtitle="auth.isHr ? t('employees.subtitle') : t('employees.subtitleLead')">
        <button v-if="auth.isHr" class="btn" @click="creating = true">{{ t('employees.new') }}</button>
    </PageHeader>

    <Panel>
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <SearchInput v-model="search" :placeholder="t('employees.search')" :aria-label="t('employees.search')" class="max-w-xs" />
            <DepartmentSelect v-if="auth.isHr" v-model="departmentId" class="max-w-52" />
            <label class="flex items-center gap-2 px-2"><input v-model="left" type="checkbox" class="size-4 accent-act" /> {{ t('employees.showLeft') }}</label>
        </div>

        <ListTable :list="list" :columns="columns" what="employees" :filtered="Boolean(search || departmentId || left)">
            <template #head>
                <th>{{ t('fields.code') }}</th>
                <th>{{ t('fields.name') }}</th>
                <th>{{ t('fields.position') }}</th>
                <th>{{ t('fields.department') }}</th>
                <th>{{ t('fields.manager') }}</th>
                <th>{{ left ? t('fields.leftOn') : t('fields.shift') }}</th>
                <th v-if="auth.isHr"><span class="sr-only">{{ t('common.actions') }}</span></th>
            </template>
            <template #empty><button v-if="auth.isHr" class="btn" @click="creating = true">{{ t('employees.new') }}</button></template>

            <tr v-for="person in list.rows" :key="person.id" :class="{ land: isLanded('employees', person.id) }">
                <td class="text-soft tabular-nums">{{ person.code }}</td>
                <td><RouterLink :to="`/employees/${person.id}`" class="link"><bdi>{{ person.name }}</bdi></RouterLink></td>
                <td><bdi>{{ person.position.title }}</bdi></td>
                <td class="text-soft"><bdi>{{ person.department.name }}</bdi></td>
                <td class="text-soft"><bdi>{{ person.manager?.name ?? '—' }}</bdi></td>
                <td class="text-soft"><bdi>{{ left ? date(person.left_on) : person.shift.name }}</bdi></td>
                <td v-if="auth.isHr" class="text-end">
                    <button class="row-action" @click="editing = person">{{ t('common.edit') }}</button>
                    <button class="row-action-danger" @click="deleting = person">{{ t('common.delete') }}</button>
                </td>
            </tr>
        </ListTable>
    </Panel>

    <template v-if="auth.isHr">
        <!-- A new employee opens right away: next come the documents and the account. -->
        <EmployeeFormModal :open="creating" @close="creating = false" @saved="(person) => router.push(`/employees/${person.id}`)" />
        <EmployeeFormModal :open="Boolean(editing)" :employee="editing" @close="editing = null" @saved="list.load" />
        <ConfirmDialog
            :open="Boolean(deleting)"
            :title="t('employees.deleteTitle')"
            :message="deleting ? t('employees.deleteText', { name: isolate(deleting.name) }) : ''"
            :action="() => api.del(`/employees/${deleting.id}`)"
            @close="deleting = null"
            @done="deleted"
        />
    </template>
</template>
