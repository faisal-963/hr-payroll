<script setup>
import { dateTime, money } from '../format';
import { t } from '../kit/i18n';
import { codes, label } from '../labels';
import { isLanded } from '../landed';

/** One candidate on the board. Once hired, the card only leads to the employee. */
defineProps({ candidate: { type: Object, required: true } });
defineEmits(['move', 'edit', 'remove']);
</script>

<template>
    <article class="border-s-4 border-piece bg-paper p-2.5" :class="[candidate.stage === 'hired' ? '' : 'cursor-grab', { land: isLanded('candidates', candidate.id) }]" :draggable="candidate.stage !== 'hired'">
        <h3 class="font-semibold"><bdi>{{ candidate.name }}</bdi></h3>
        <p v-if="candidate.interview_at && candidate.stage !== 'hired'" class="text-sm">{{ dateTime(candidate.interview_at) }}</p>
        <p class="text-sm text-soft">
            <bdi>{{ candidate.source }}</bdi><template v-if="candidate.source && candidate.expected_salary"> · </template><bdi v-if="candidate.expected_salary" class="tabular-nums">{{ money(candidate.expected_salary) }}</bdi>
        </p>
        <p v-if="candidate.notes" class="clip text-sm text-soft" :title="candidate.notes"><bdi>{{ candidate.notes }}</bdi></p>

        <RouterLink v-if="candidate.employee_id" :to="`/employees/${candidate.employee_id}`" class="link text-sm">{{ t('recruitment.openEmployee') }}</RouterLink>
        <template v-else-if="candidate.stage !== 'hired'">
            <select class="input mt-2 py-1! text-sm!" :value="candidate.stage" :aria-label="t('recruitment.move', { name: candidate.name })" @change="($emit('move', $event.target.value), ($event.target.value = candidate.stage))">
                <option v-for="stage in codes('stages')" :key="stage" :value="stage">{{ label('stages', stage) }}</option>
            </select>
            <p class="-mx-1 mt-1 flex justify-between">
                <button class="row-action" @click="$emit('edit')">{{ t('common.edit') }}</button>
                <button class="row-action-danger" @click="$emit('remove')">{{ t('common.delete') }}</button>
            </p>
        </template>
    </article>
</template>
