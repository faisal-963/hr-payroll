<script setup>
import { computed } from 'vue';
import { auth } from '../../auth';
import { date, leftToRight, money } from '../../format';
import { t } from '../../kit/i18n';
import { label } from '../../labels';
import PieceBar from '../../kit/PieceBar.vue';
import Fact from '../Fact.vue';
import Panel from '../Panel.vue';
import EmployeeAccount from './EmployeeAccount.vue';
import EmployeeDocuments from './EmployeeDocuments.vue';
import EmployeeEquipment from './EmployeeEquipment.vue';
import EmployeeSalary from './EmployeeSalary.vue';

/** Who this is. Salary, documents and equipment only arrive for HR and the person themself; the account only for HR. */
const props = defineProps({ employee: { type: Object, required: true }, meta: Object });
defineEmits(['changed']);

const balance = computed(() => props.meta?.balance);
const allDays = computed(() => balance.value.entitled + balance.value.carried);
const percentLeft = computed(() => (allDays.value ? (balance.value.left / allDays.value) * 100 : 0));
</script>

<template>
    <div class="grid items-start gap-1 lg:grid-cols-3">
        <div class="grid gap-1 lg:col-span-2">
            <Panel :title="t('employees.tabs.info')">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <Fact :label="t('fields.code')" :value="employee.code" />
                    <Fact :label="t('fields.hiredOn')" :value="date(employee.hired_on)" />
                    <Fact v-if="employee.left_on" :label="t('fields.leftOn')" :value="date(employee.left_on)" />
                    <Fact :label="t('fields.manager')">
                        <RouterLink v-if="employee.manager && auth.leadsTeam" :to="`/employees/${employee.manager.id}`" class="link"><bdi>{{ employee.manager.name }}</bdi></RouterLink>
                        <bdi v-else>{{ employee.manager?.name ?? '—' }}</bdi>
                    </Fact>
                    <Fact :label="t('fields.shift')" :value="employee.shift.name" />
                    <Fact :label="t('fields.workMode')" :value="label('workModes', employee.work_mode)" />
                    <Fact v-if="employee.bank_account" :label="t('fields.bankAccount')"><bdi>{{ employee.bank_name }}</bdi> <span dir="ltr" class="tabular-nums">{{ employee.bank_account }}</span></Fact>
                    <Fact :label="t('fields.phone')"><a v-if="employee.phone" :href="`tel:${employee.phone}`" class="link" dir="ltr">{{ employee.phone }}</a><span v-else>—</span></Fact>
                    <Fact :label="t('fields.email')"><a v-if="employee.email" :href="`mailto:${employee.email}`" class="link">{{ employee.email }}</a><span v-else>—</span></Fact>
                    <Fact v-if="employee.notes" :label="t('fields.notes')" class="sm:col-span-2"><span class="own-direction whitespace-pre-line">{{ employee.notes }}</span></Fact>
                </dl>
            </Panel>
            <EmployeeEquipment v-if="employee.equipment?.length" :employee="employee" />
            <EmployeeDocuments v-if="employee.documents" :employee="employee" @changed="$emit('changed')" />
        </div>

        <div class="grid gap-1">
            <Panel v-if="balance" :title="t('balance.title', { year: String(balance.year) })">
                <p class="mb-2 text-2xl font-bold tabular-nums">{{ t('units.days', { n: balance.left }) }}</p>
                <PieceBar :percent="percentLeft" :label="t('balance.of', { left: balance.left, all: allDays })" />
                <p class="mt-2 text-sm text-soft">{{ t('balance.detail', { entitled: balance.entitled, used: balance.used, pending: balance.pending }) }}<template v-if="balance.carried"> · {{ t('balance.carried', { n: balance.carried }) }}</template></p>
            </Panel>
            <EmployeeSalary v-if="employee.salaries" :employee="employee" @changed="$emit('changed')" />
            <Panel v-if="Number(meta?.owed)" :title="t('employees.owed')">
                <p class="text-2xl font-bold tabular-nums">{{ leftToRight(money(meta.owed)) }}</p>
            </Panel>
            <EmployeeAccount v-if="auth.isHr" :employee="employee" @changed="$emit('changed')" />
        </div>
    </div>
</template>
