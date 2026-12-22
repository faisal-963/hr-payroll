import { date as formatDate, dateTime as formatDateTime, money, number, t } from './kit/i18n';

// Display helpers on top of the kit. The API sends money as "1250.00", dates as "2026-12-31" and date-times as ISO 8601.
export { money, number };

export const date = (value) => formatDate(value) || '—';
export const dateTime = (value) => formatDateTime(value) || '—';

/** "2026-12" → "Dec 2026", or only "Dec" for chart axes. */
export const month = (value, withYear = true) => formatDate(`${value}-01`, { month: 'short', ...(withYear && { year: 'numeric' }) });

/** "2026-12" → "December 2026" */
export const longMonth = (value) => formatDate(`${value}-01`, { month: 'long', year: 'numeric' });

/** "2026-12-22" → "Tue 22" for the rows of a month, where the month itself is in the title. */
export const weekday = (value) => formatDate(value, { weekday: 'short', day: 'numeric' });

/** 95 → "1 h 35 min" */
export function duration(minutes) {
    const [hours, rest] = [Math.floor(minutes / 60), minutes % 60];
    if (!hours) return t('units.minutes', { minutes: rest });
    return rest ? t('units.both', { hours, minutes: rest }) : t('units.hours', { hours });
}

/** "2026-12" plus some months. */
export function addMonths(value, count) {
    const [year, number] = value.split('-').map(Number);
    return toDateInput(new Date(year, number - 1 + count, 1)).slice(0, 7);
}

export const thisMonth = () => toDateInput(new Date()).slice(0, 7);

/**
 * Invisible marks that keep a piece of text together inside a sentence of the other direction, like <bdi> does in HTML.
 * Without them "12.5%" in an Arabic sentence reads "%12.5", and a name's full stop jumps to the other side.
 */
export const isolate = (text) => `\u2068${text}\u2069`; // direction from its first letter: names, titles
export const leftToRight = (text) => `\u2066${text}\u2069`;

export const percent = (value) => leftToRight(`${Number(value)}%`); // "12.50" → "12.5%"

const pad = (value) => String(value).padStart(2, '0');

/** Date object → the value of an <input type="date">, in the user's own time zone. */
export const toDateInput = (day) => `${day.getFullYear()}-${pad(day.getMonth() + 1)}-${pad(day.getDate())}`;

/** Today plus some days, e.g. for the default first day of a leave. */
export function daysFromNow(days) {
    const day = new Date();
    day.setDate(day.getDate() + days);
    return day;
}
