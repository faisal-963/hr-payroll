import { t } from './kit/i18n';

/**
 * Words and badge colours for the codes of the API: label('stages', 'offer') → "Offer" / "عرض عمل".
 * The words are in messages/ under the same name; the order and the colours are here.
 *
 * Tones: `act` good, `piece` in progress, `warn` needs somebody, `danger` a problem, `soft` neutral or over.
 */
const TONES = {
    roles: { employee: 'soft', hr: 'act' },
    requestKinds: { leave: 'piece', permission: 'piece', overtime: 'piece', advance: 'piece', punch: 'piece' },
    requestStatuses: { pending: 'warn', approved: 'act', rejected: 'danger', cancelled: 'soft' },
    leaveTypes: { annual: 'piece', sick: 'piece', special: 'piece', unpaid: 'piece' },
    workModes: { on_site: 'soft', hybrid: 'soft', remote: 'soft' },
    adjustmentKinds: { bonus: 'act', deduction: 'warn' },
    equipmentKinds: { computer: 'soft', phone: 'soft', vehicle: 'soft', tool: 'soft', key: 'soft', other: 'soft' },
    stages: { applied: 'soft', interview: 'piece', offer: 'piece', hired: 'act', rejected: 'soft' },
    findings: { negative: 'danger', no_salary: 'danger', never_present: 'danger', no_bank_account: 'warn', changed: 'warn', first: 'soft', gone: 'soft' },
    monthStatuses: { open: 'warn', closed: 'piece', paid: 'act' },
    dayStatuses: {
        present: 'act', absent: 'danger', incomplete: 'warn', leave: 'piece', holiday: 'soft', rest: 'soft', working: 'act', upcoming: 'soft', not_employed: 'soft',
    },
};

/** The codes to choose from, in display order. */
export const codes = (group) => Object.keys(TONES[group]);

/** Call it while rendering, so the text follows the language. An unknown code is shown as it is. */
export const label = (group, code) => (code in TONES[group] ? t(`${group}.${code}`) : code);

export const tone = (group, code) => TONES[group][code] ?? 'soft';
