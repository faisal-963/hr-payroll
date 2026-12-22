<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, query } from '../../api';
import { auth } from '../../auth';
import { duration, leftToRight, thisMonth, weekday } from '../../format';
import { t } from '../../kit/i18n';
import PieceStats from '../../kit/PieceStats.vue';
import { label } from '../../labels';
import { toast } from '../../toast';
import { useForm } from '../../composables/useForm';
import { useResource } from '../../composables/useResource';
import Badge from '../Badge.vue';
import FormActions from '../FormActions.vue';
import FormField from '../FormField.vue';
import LoadError from '../LoadError.vue';
import Modal from '../Modal.vue';
import MonthNav from '../MonthNav.vue';
import Panel from '../Panel.vue';
import Skeleton from '../Skeleton.vue';
import StatusBadge from '../StatusBadge.vue';

/** One person's month, day by day. HR corrects missed and wrong fingerprints right in the row. */
const props = defineProps({ id: { type: Number, required: true }, month: String });

const route = useRoute();
const router = useRouter();
const month = ref(props.month ?? thisMonth());
watch(month, (value) => router.replace({ query: { ...route.query, month: value } })); // so that a refresh stays here

const sheet = useResource(() => `/employees/${props.id}/attendance?month=${month.value}`);
const canEdit = computed(() => auth.isHr && sheet.data && !sheet.data.is_closed);
// Everybody else asks for the missing fingerprint, with the day and the time already filled in.
const canAsk = computed(() => !auth.isHr && props.id === auth.employeeId && sheet.data && !sheet.data.is_closed);
// The days to come say nothing yet, except a leave or a holiday.
const days = computed(() => sheet.data?.days.filter((day) => !['upcoming', 'not_employed'].includes(day.status)) ?? []);

const stats = computed(() => {
    const totals = sheet.data?.totals;
    return [
        { label: t('attendance.present'), value: totals && totals.present + totals.incomplete },
        { label: t('attendance.absent'), value: totals?.absent, danger: totals?.absent > 0 },
        { label: t('attendance.lateEarly'), value: totals && duration(totals.late_minutes + totals.early_minutes) },
        { label: t('attendance.overtime'), value: totals && duration(totals.overtime_minutes + totals.rest_overtime_minutes), note: totals?.extra_minutes ? t('attendance.extra', { time: duration(totals.extra_minutes) }) : undefined },
        { label: t('attendance.leave'), value: totals && totals.leave + totals.unpaid_leave },
    ];
});

const adding = ref(null); // the day that gets a fingerprint
const form = useForm({ punched_at: '' });

// With one fingerprint the other end of the shift is missing, so offer that one.
const missingTime = (day) => (day.in && day.in < '12:00' ? day.shift.ends_at : day.shift.starts_at);
const ask = (day) => router.push(`/requests${query({ new: 1, kind: 'punch', day: day.date, time: missingTime(day) })}`);

/** What a day costs, when that is not simply the time shown: the shift has steps, or a permission was unpaid. */
const cost = (day) => (day.unpaid || day.charged !== day.late + day.early ? duration(day.charged + day.unpaid) : '');

function add(day) {
    form.reset({ punched_at: `${day.date}T${missingTime(day)}` });
    adding.value = day;
}

async function save() {
    if (!(await form.submit((data) => api.post('/punches', { employee_id: props.id, ...data })))) return;
    toast.success(t('attendance.punchAdded'));
    adding.value = null;
    sheet.load();
}

async function remove(punch) {
    try {
        await api.del(`/punches/${punch.id}`);
        toast.success(t('attendance.punchRemoved', { time: leftToRight(punch.at.slice(11)) }));
        sheet.load();
    } catch (e) {
        toast.error(e.message);
    }
}
</script>

<template>
    <div class="mb-3 flex flex-wrap items-center gap-3">
        <MonthNav v-model="month" />
        <Badge v-if="sheet.data?.is_closed">{{ t('attendance.closed') }}</Badge>
    </div>

    <LoadError v-if="sheet.error" :error="sheet.error" what="attendance" @retry="sheet.load" />
    <template v-else>
        <PieceStats :stats="stats" class="figures" />
        <Panel class="mt-1">
            <Skeleton v-if="!sheet.data" class="h-96 w-full" />
            <p v-else-if="!days.length" class="hatch p-8 text-center"><span class="hatch-label">{{ t('attendance.nothingYet') }}</span></p>
            <div v-else class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ t('fields.day') }}</th>
                            <th>{{ t('fields.status') }}</th>
                            <th>{{ t('attendance.in') }}</th>
                            <th>{{ t('attendance.out') }}</th>
                            <th>{{ t('attendance.late') }}</th>
                            <th>{{ t('attendance.early') }}</th>
                            <th>{{ t('attendance.overtime') }}</th>
                            <th>{{ t('fields.shift') }}</th>
                            <th v-if="canEdit || canAsk"><span class="sr-only">{{ t('common.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="day in days" :key="day.date" :class="['rest', 'holiday'].includes(day.status) && !day.in ? 'text-soft' : ''">
                            <td class="font-semibold">{{ weekday(day.date) }}</td>
                            <td><StatusBadge of="dayStatuses" :value="day.status" /> <span class="text-sm text-soft"><bdi>{{ day.holiday ?? (day.leave_type ? label('leaveTypes', day.leave_type) : '') }}</bdi></span></td>
                            <td class="tabular-nums">{{ day.in ?? '—' }}</td>
                            <td class="tabular-nums">{{ day.out ?? '—' }}</td>
                            <td :class="day.late ? 'text-warn' : 'text-soft'">{{ day.late ? duration(day.late) : '—' }}<span v-if="cost(day)" class="block text-sm text-soft">{{ t('attendance.cost', { time: cost(day) }) }}</span></td>
                            <td :class="day.early ? 'text-warn' : 'text-soft'">{{ !day.early ? '—' : day.shift.is_flexible ? t('attendance.short', { time: duration(day.early) }) : duration(day.early) }}</td>
                            <td>
                                <template v-if="day.overtime">{{ duration(day.overtime) }}</template>
                                <span v-else-if="day.extra >= 15" class="text-sm text-soft">{{ t('attendance.notApproved', { time: duration(day.extra) }) }}</span>
                                <span v-else class="text-soft">—</span>
                            </td>
                            <td class="text-soft"><bdi>{{ day.shift?.name }}</bdi></td>
                            <td v-if="canAsk" class="text-end"><button v-if="['incomplete', 'absent'].includes(day.status)" class="row-action" @click="ask(day)">{{ t('attendance.askPunch') }}</button></td>
                            <td v-if="canEdit" class="text-end">
                                <button v-for="punch in day.punches.filter((punch) => punch.manual)" :key="punch.id" class="row-action-danger" @click="remove(punch)">
                                    {{ t('attendance.removePunch', { time: leftToRight(punch.at.slice(11)) }) }}
                                </button>
                                <button v-if="['incomplete', 'absent'].includes(day.status)" class="row-action" @click="add(day)">{{ t('attendance.addPunch') }}</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Panel>
    </template>

    <Modal :open="Boolean(adding)" :title="t('attendance.addPunch')" @close="adding = null">
        <form class="space-y-4" @submit.prevent="save">
            <FormField :label="t('fields.time')" name="punched_at" :errors="form.errors" :hint="t('attendance.punchHint')">
                <input v-model="form.fields.punched_at" type="datetime-local" class="input" required />
            </FormField>
            <FormActions :saving="form.saving" @cancel="adding = null" />
        </form>
    </Modal>
</template>
