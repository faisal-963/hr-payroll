<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { api } from '../api';
import { isolate } from '../format';
import { t } from '../kit/i18n';
import { codes, label } from '../labels';
import { land } from '../landed';
import { toast } from '../toast';
import { useResource } from '../composables/useResource';
import Badge from '../components/Badge.vue';
import CandidateCard from '../components/CandidateCard.vue';
import CandidateFormModal from '../components/CandidateFormModal.vue';
import ConfirmDialog from '../components/ConfirmDialog.vue';
import DetailSkeleton from '../components/DetailSkeleton.vue';
import EmployeeFormModal from '../components/EmployeeFormModal.vue';
import Hint from '../components/Hint.vue';
import LoadError from '../components/LoadError.vue';
import PageHeader from '../components/PageHeader.vue';

/** The candidates of one vacancy, by stage. Cards are dragged, or moved with the list on each card. */
const props = defineProps({ id: { type: [String, Number], required: true } });
const router = useRouter();

const vacancy = useResource(() => `/vacancies/${props.id}`);
const byStage = computed(() => Object.fromEntries(codes('stages').map((stage) => [stage, vacancy.data.candidates.filter((candidate) => candidate.stage === stage)])));

const adding = ref(false);
const editing = ref(null);
const hiring = ref(null);
const deleting = ref(null);
const dragged = ref(null);
const over = ref('');

async function move(candidate, stage) {
    if (!candidate || candidate.stage === stage) return;
    if (stage === 'hired') return (hiring.value = candidate); // hiring needs the data of the new employee
    const before = candidate.stage;
    candidate.stage = stage; // at once, and back again if the API refuses
    try {
        await api.patch(`/candidates/${candidate.id}/stage`, { stage });
        land('candidates', candidate.id);
    } catch (e) {
        candidate.stage = before;
        toast.error(e.message);
    }
}

function drop(stage) {
    over.value = '';
    move(dragged.value, stage);
    dragged.value = null;
}
</script>

<template>
    <LoadError v-if="vacancy.error" :error="vacancy.error" @retry="vacancy.load" />
    <DetailSkeleton v-else-if="!vacancy.data" />
    <template v-else>
        <PageHeader :title="vacancy.data.position.title" :subtitle="`${vacancy.data.department} · ${t('recruitment.count', { n: vacancy.data.openings })}`">
            <div class="flex flex-wrap items-center gap-2">
                <Badge v-if="!vacancy.data.is_open">{{ t('recruitment.closed') }}</Badge>
                <button class="btn" @click="adding = true">{{ t('recruitment.newCandidate') }}</button>
            </div>
        </PageHeader>
        <p v-if="vacancy.data.description" class="own-direction mb-4 max-w-3xl whitespace-pre-line text-soft">{{ vacancy.data.description }}</p>
        <Hint id="candidates">{{ t('recruitment.hint') }}</Hint>

        <div class="flex snap-x gap-1 overflow-x-auto pb-2">
            <section
                v-for="stage in codes('stages')"
                :key="stage"
                class="flex min-h-72 w-60 shrink-0 snap-start flex-col bg-panel p-2 lg:w-auto lg:min-w-44 lg:flex-1"
                :class="{ 'outline-3 -outline-offset-3 outline-act': over === stage }"
                :aria-label="label('stages', stage)"
                @dragover="dragged && ($event.preventDefault(), (over = stage))"
                @dragleave="$event.currentTarget.contains($event.relatedTarget) || (over = '')"
                @drop.prevent="drop(stage)"
            >
                <h2 class="flex justify-between px-1 pb-2 font-semibold">{{ label('stages', stage) }} <span class="font-normal text-soft tabular-nums">{{ byStage[stage].length }}</span></h2>
                <div class="flex flex-1 flex-col gap-2">
                    <CandidateCard
                        v-for="candidate in byStage[stage]"
                        :key="candidate.id"
                        :candidate="candidate"
                        @dragstart="dragged = candidate"
                        @dragend="((dragged = null), (over = ''))"
                        @move="(to) => move(candidate, to)"
                        @edit="editing = candidate"
                        @remove="deleting = candidate"
                    />
                    <div v-if="!byStage[stage].length" class="hatch min-h-16 flex-1"></div>
                </div>
            </section>
        </div>

        <CandidateFormModal :open="adding || Boolean(editing)" :vacancy-id="vacancy.data.id" :candidate="editing" @close="((adding = false), (editing = null))" @saved="vacancy.load" />
        <EmployeeFormModal :open="Boolean(hiring)" :candidate="hiring" :position-id="vacancy.data.position.id" @close="hiring = null" @saved="(employee) => router.push(`/employees/${employee.id}`)" />
        <ConfirmDialog
            :open="Boolean(deleting)"
            :message="deleting ? t('recruitment.deleteCandidate', { name: isolate(deleting.name) }) : ''"
            :action="() => api.del(`/candidates/${deleting.id}`)"
            @close="deleting = null"
            @done="vacancy.load"
        />
    </template>
</template>
