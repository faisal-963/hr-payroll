<script setup>
import { leftToRight, longMonth, money } from '../../format';
import { t } from '../../kit/i18n';
import { label, tone } from '../../labels';
import Badge from '../Badge.vue';
import Panel from '../Panel.vue';

/** What to look at before a month is closed: what cannot be right, and who gets much more or less than last month, and why. */
const props = defineProps({ check: { type: Object, required: true } });
defineEmits(['open']); // the employee whose payslip should be shown

const signed = (value, text) => leftToRight(`${Number(value) > 0 ? '+' : ''}${text}`);

function detail(finding) {
    if (finding.code === 'negative') return t('payrollCheck.negative');
    if (finding.code === 'never_present') return t('payrollCheck.neverPresent', { days: t('units.days', { n: finding.days }) });
    if (finding.code !== 'changed') return '';
    const change = finding.percent === null ? signed(finding.difference, money(finding.difference)) : signed(finding.percent, `${finding.percent}%`);
    const reasons = finding.reasons.map(({ code, difference }) => `${t(`payslip.lines.${code}`)} ${signed(difference, money(difference))}`);
    return t('payrollCheck.changed', { change, month: longMonth(props.check.compared_with), reasons: reasons.join(t('common.comma')) });
}
</script>

<template>
    <p v-if="!check.people.length" class="notice notice-act mb-1">{{ t('payrollCheck.fine') }}</p>
    <Panel v-else :title="t('payrollCheck.title')" class="mb-1">
        <ul>
            <li v-for="person in check.people" :key="person.employee_id" class="grid gap-x-4 gap-y-1 border-t border-line py-2 sm:grid-cols-[12rem_1fr]">
                <p>
                    <RouterLink v-if="person.findings[0].code === 'gone'" :to="`/employees/${person.employee_id}`" class="link"><bdi>{{ person.name }}</bdi></RouterLink>
                    <button v-else class="link" @click="$emit('open', person.employee_id)"><bdi>{{ person.name }}</bdi></button>
                </p>
                <div class="space-y-1">
                    <p v-for="finding in person.findings" :key="finding.code">
                        <Badge :tone="tone('findings', finding.code)">{{ label('findings', finding.code) }}</Badge>
                        <span v-if="detail(finding)" class="ms-2 text-soft">{{ detail(finding) }}</span>
                    </p>
                </div>
            </li>
        </ul>
    </Panel>
</template>
