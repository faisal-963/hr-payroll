import { auth } from './auth';
import { date, duration, leftToRight, longMonth, money } from './format';
import { t } from './kit/i18n';
import { label } from './labels';

/** What a request asks for, as one line of text: "Annual, 3 days · 4 Jan 2027 – 6 Jan 2027". Call it while rendering. */
export function summary(request) {
    const day = date(request.starts_on);

    switch (request.kind) {
        case 'leave': {
            const range = request.starts_on === request.ends_on ? day : `${day} – ${date(request.ends_on)}`;
            return `${label('leaveTypes', request.leave_type)}${t('common.comma')}${t('units.days', { n: request.days })} · ${range}`;
        }
        case 'permission':
            return `${day} · ${leftToRight(`${request.from_time}–${request.to_time}`)}${request.is_paid ? '' : ` · ${t('requests.unpaid')}`}`;
        case 'punch':
            return `${day} · ${leftToRight(request.from_time)}`;
        case 'overtime':
            return `${day} · ${duration(request.minutes)}`;
        default:
            return `${leftToRight(`${money(request.amount)} ${auth.user?.currency ?? ''}`)} · ${t('requests.instalments', { n: request.instalments })}${t('common.comma')}${t('requests.fromMonth', { month: longMonth(request.starts_on.slice(0, 7)) })}`;
    }
}
