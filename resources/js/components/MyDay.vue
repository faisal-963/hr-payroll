<script setup>
import { computed } from 'vue';
import { auth } from '../auth';
import { duration, leftToRight, longMonth, money } from '../format';
import { t } from '../kit/i18n';
import PieceStats from '../kit/PieceStats.vue';
import { label } from '../labels';

/** The user's own part of the home page: today, this month, leave and the last payslip. `first`: it is all there is, so it leads. */
const props = defineProps({ mine: { type: Object, required: true }, first: Boolean });

const stats = computed(() => {
    const { today, month, balance, payslip, employee_id: id } = props.mine;
    const attendance = `/employees/${id}?tab=attendance`;
    return [
        { label: t('mine.today'), value: label('dayStatuses', today.status), note: today.in ? leftToRight(`${today.in} – ${today.out ?? '…'}`) : today.shift ? leftToRight(`${today.shift.starts_at} – ${today.shift.ends_at}`) : undefined, to: attendance },
        { label: t('mine.late'), value: duration(month.late_minutes + month.early_minutes), to: attendance },
        { label: t('mine.balance'), value: t('units.days', { n: balance.left }), note: balance.pending ? t('mine.pending', { days: t('units.days', { n: balance.pending }) }) : undefined, to: `/employees/${id}` },
        { label: payslip ? t('mine.payslip', { month: longMonth(payslip.month) }) : t('mine.noPayslip'), value: payslip ? money(payslip.net) : '—', note: payslip ? auth.user.currency : undefined, to: '/payslips' },
    ];
});
</script>

<template>
    <section :class="first ? '' : 'mt-1 bg-panel p-4 sm:p-5'">
        <h2 v-if="!first" class="mb-3 text-lg font-semibold">{{ t('mine.title') }}</h2>
        <PieceStats :stats="stats" class="figures" :class="{ quiet: !first }" />
    </section>
</template>

<style scoped>
/* Under the team's figures it steps back: nothing in the project colour, and a tone darker than the panel. */
.quiet :deep(> *) { background: var(--paper); color: var(--ink); }
.quiet :deep(strong) { font-size: 1.25rem; }
</style>
