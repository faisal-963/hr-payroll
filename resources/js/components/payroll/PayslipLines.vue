<script setup>
import { computed } from 'vue';
import { auth } from '../../auth';
import { duration, money, percent } from '../../format';
import { t } from '../../kit/i18n';

/** A payslip as it is read: what was earned, what was taken off and why, and what is left. */
const props = defineProps({ payslip: { type: Object, required: true } });

const sides = computed(() => [
    { title: t('payslip.earnings'), lines: props.payslip.lines.filter((line) => Number(line.amount) >= 0), total: props.payslip.gross },
    { title: t('payslip.deductions'), lines: props.payslip.lines.filter((line) => Number(line.amount) < 0), total: props.payslip.deductions },
]);

function quantity({ unit, quantity: amount }) {
    if (unit === 'days') return t('units.days', { n: amount });
    if (unit === 'minutes') return duration(amount);
    return unit === 'percent' ? percent(amount / 100) : '';
}
</script>

<template>
    <div class="grid gap-x-1 gap-y-4 sm:grid-cols-2">
        <section v-for="side in sides" :key="side.title" class="flex flex-col bg-paper p-3">
            <h3 class="mb-1 font-semibold">{{ side.title }}</h3>
            <ul class="flex-1">
                <li v-for="(line, i) in side.lines" :key="i" class="flex items-baseline justify-between gap-3 border-b border-line py-1.5">
                    <span>
                        {{ t(`payslip.lines.${line.code}`) }}
                        <span class="block text-sm text-soft"><bdi>{{ [line.note, quantity(line)].filter(Boolean).join(' · ') }}</bdi></span>
                    </span>
                    <span class="tabular-nums">{{ money(Math.abs(line.amount)) }}</span>
                </li>
                <li v-if="!side.lines.length" class="py-1.5 text-soft">{{ t('payslip.nothing') }}</li>
            </ul>
            <p class="flex justify-between gap-3 pt-2 font-semibold"><span>{{ t('payslip.total') }}</span><span class="tabular-nums">{{ money(side.total) }}</span></p>
        </section>
    </div>
    <p class="mt-1 flex flex-wrap items-baseline justify-between gap-3 bg-piece px-4 py-3 text-on-piece">
        <span class="font-semibold">{{ t('payslip.net') }}</span>
        <strong class="text-2xl tabular-nums" dir="ltr">{{ money(payslip.net) }} {{ auth.user.currency }}</strong>
    </p>
</template>
