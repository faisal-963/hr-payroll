<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { query } from '../api';
import { auth } from '../auth';
import { awaiting } from '../awaiting';
import { t } from '../kit/i18n';
import { codes, label } from '../labels';
import { useNewForm } from '../composables/useNewForm';
import PageHeader from '../components/PageHeader.vue';
import Panel from '../components/Panel.vue';
import RequestFormModal from '../components/RequestFormModal.vue';
import RequestList from '../components/RequestList.vue';
import SearchInput from '../components/SearchInput.vue';
import Tabs from '../components/Tabs.vue';

const props = defineProps({ tab: String, kind: String, day: String, time: String });
const router = useRouter();

// Whoever decides on requests starts with those that wait for them; everybody else with their own.
const keys = computed(() => (auth.leadsTeam ? ['awaiting', 'mine', 'all'].filter((key) => key !== 'mine' || auth.employeeId) : ['mine']));
const current = computed(() => (keys.value.includes(props.tab) ? props.tab : keys.value[0]));
const tabs = computed(() => keys.value.map((key) => ({ key, label: t(`requests.tabs.${key}`), to: `/requests${query({ tab: key })}`, count: key === 'awaiting' ? awaiting.count : null })));

const search = ref('');
const kind = ref('');
const status = ref('');
const filters = computed(() => ({
    kind: kind.value,
    ...(current.value === 'awaiting' ? { awaiting: true } : { status: status.value }),
    ...(current.value === 'mine' ? { employee_id: auth.employeeId } : { search: search.value }),
}));

const creating = useNewForm();
const list = ref(null);

function sent() {
    // Show the new request, which is in "mine" or, when HR sent it for somebody, in "all".
    if (current.value === 'awaiting') router.push(`/requests${query({ tab: 'all' })}`);
    else list.value.load();
}
</script>

<template>
    <PageHeader :title="t('nav.requests')" :subtitle="t('requests.subtitle')">
        <button class="btn" @click="creating = true">{{ t('requests.new') }}</button>
    </PageHeader>
    <Tabs v-if="tabs.length > 1" :tabs="tabs" :current="current" />

    <Panel>
        <div class="mb-4 flex flex-wrap gap-2">
            <SearchInput v-if="current !== 'mine'" v-model="search" :placeholder="t('employees.searchName')" :aria-label="t('employees.searchName')" class="max-w-xs" />
            <select v-model="kind" class="input max-w-44" :aria-label="t('fields.type')">
                <option value="">{{ t('requests.allKinds') }}</option>
                <option v-for="code in codes('requestKinds')" :key="code" :value="code">{{ label('requestKinds', code) }}</option>
            </select>
            <select v-if="current !== 'awaiting'" v-model="status" class="input max-w-44" :aria-label="t('fields.status')">
                <option value="">{{ t('requests.allStatuses') }}</option>
                <option v-for="code in codes('requestStatuses')" :key="code" :value="code">{{ label('requestStatuses', code) }}</option>
            </select>
        </div>
        <RequestList ref="list" :key="current" :filters="filters" :filtered="Boolean(search || kind || status)" :show-employee="current !== 'mine'" :what="current === 'awaiting' ? 'awaiting' : 'requests'">
            <template #empty><button v-if="current !== 'awaiting'" class="btn" @click="creating = true">{{ t('requests.new') }}</button></template>
        </RequestList>
    </Panel>

    <RequestFormModal :open="creating" :kind="props.kind" :day="day" :time="time" @close="creating = false" @saved="sent" />
</template>
