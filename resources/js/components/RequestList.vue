<script setup>
import { computed, ref } from 'vue';
import { api } from '../api';
import { refreshAwaiting } from '../awaiting';
import { dateTime, isolate, longMonth, money } from '../format';
import { t } from '../kit/i18n';
import { label } from '../labels';
import { isLanded, land } from '../landed';
import { summary } from '../requests';
import { toast } from '../toast';
import { useList } from '../composables/useList';
import ConfirmDialog from './ConfirmDialog.vue';
import ListTable from './ListTable.vue';
import StatusBadge from './StatusBadge.vue';
import TextPromptModal from './TextPromptModal.vue';

/**
 * Requests with the buttons to decide on them. The API says for each one what this user may do (request.can).
 * `filters` narrows the list; `filtered` says that the user chose them, which changes the text of an empty list.
 */
const props = defineProps({ filters: { type: Object, default: () => ({}) }, filtered: Boolean, showEmployee: Boolean, what: { type: String, default: 'requests' } });
const emit = defineEmits(['changed']);

const list = useList('/requests', () => ({ ...props.filters }));
defineExpose({ load: () => list.load() });

const rejecting = ref(null);
const cancelling = ref(null);
const approvingId = ref(null);
// Among the waiting ones, the status says nothing.
const showStatus = computed(() => !props.filters.awaiting);
const columns = computed(() => 3 + props.showEmployee + showStatus.value);

function changed(request, text) {
    land('requests', request.id);
    toast.success(t(text, { name: isolate(request.employee.name) }));
    list.load();
    refreshAwaiting();
    emit('changed');
}

async function approve(request) {
    approvingId.value = request.id; // no second click while the first is on its way
    try {
        await api.post(`/requests/${request.id}/approve`);
        changed(request, 'requests.approved');
    } catch (e) {
        toast.error(e.message);
        list.load(); // somebody else may have been faster
    } finally {
        approvingId.value = null;
    }
}
</script>

<template>
    <ListTable class="cards" :list="list" :columns="columns" :what="what" :filtered="filtered">
        <template #head>
            <th v-if="showEmployee">{{ t('fields.employee') }}</th>
            <th>{{ t('fields.type') }}</th>
            <th>{{ t('requests.details') }}</th>
            <th v-if="showStatus">{{ t('fields.status') }}</th>
            <th><span class="sr-only">{{ t('common.actions') }}</span></th>
        </template>
        <template #empty><slot name="empty" /></template>

        <tr v-for="request in list.rows" :key="request.id" :class="{ land: isLanded('requests', request.id) }">
            <td v-if="showEmployee"><RouterLink :to="`/employees/${request.employee.id}`" class="link"><bdi>{{ request.employee.name }}</bdi></RouterLink></td>
            <td class="font-semibold">{{ label('requestKinds', request.kind) }}</td>
            <td>
                {{ summary(request) }}
                <span v-if="request.reason" class="block max-w-md text-sm whitespace-normal text-soft"><bdi>{{ request.reason }}</bdi></span>
                <details v-if="request.schedule?.length" class="text-sm">
                    <summary class="link cursor-pointer">{{ t('requests.schedule') }}</summary>
                    <ul>
                        <li v-for="part in request.schedule" :key="part.month" class="flex max-w-xs justify-between gap-4">
                            <span>{{ longMonth(part.month) }}</span>
                            <span class="tabular-nums">{{ money(part.amount) }}</span>
                            <span class="text-soft">{{ part.paid ? t('requests.paid') : t('requests.open') }}</span>
                        </li>
                    </ul>
                </details>
            </td>
            <td v-if="showStatus">
                <StatusBadge of="requestStatuses" :value="request.status" />
                <span v-if="request.decided_by" class="block text-sm text-soft" :title="dateTime(request.decided_at)"><bdi>{{ request.decided_by }}</bdi></span>
                <span v-if="request.decision_note" class="block max-w-xs text-sm whitespace-normal text-soft"><bdi>{{ request.decision_note }}</bdi></span>
            </td>
            <td class="text-end">
                <template v-if="request.can.decide">
                    <button class="btn btn-small" :disabled="approvingId === request.id" @click="approve(request)">{{ t('requests.approve') }}</button>
                    <button class="row-action-danger ms-1" @click="rejecting = request">{{ t('requests.reject') }}</button>
                </template>
                <button v-if="request.can.cancel && !request.can.decide" class="row-action-danger" @click="cancelling = request">{{ t('requests.cancel') }}</button>
            </td>
        </tr>
    </ListTable>

    <TextPromptModal
        :open="Boolean(rejecting)"
        :title="t('requests.rejectTitle')"
        :message="rejecting ? `${isolate(rejecting.employee.name)}: ${summary(rejecting)}` : ''"
        :label="t('fields.reason')"
        name="note"
        :confirm-label="t('requests.reject')"
        optional
        :action="(note) => api.post(`/requests/${rejecting.id}/reject`, { note: note || null })"
        @close="rejecting = null"
        @done="changed(rejecting, 'requests.rejected')"
    />
    <ConfirmDialog
        :open="Boolean(cancelling)"
        :title="t('requests.cancelTitle')"
        :message="cancelling ? summary(cancelling) : ''"
        :confirm-label="t('requests.cancel')"
        :action="() => api.post(`/requests/${cancelling.id}/cancel`)"
        @close="cancelling = null"
        @done="changed(cancelling, 'requests.cancelled')"
    />
</template>
