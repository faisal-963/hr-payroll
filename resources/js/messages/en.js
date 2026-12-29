/** English texts. ar.js has the same keys; `npm run check:i18n` compares them. {n} picks the plural form. */
export default {
    app: { name: 'HR & Payroll', about: 'People, attendance, leave and salaries in one place.' },

    nav: {
        home: 'Home', requests: 'Requests', me: 'My file', payslips: 'My payslips',
        people: 'People', employees: 'Employees', structure: 'Structure', recruitment: 'Recruitment', documents: 'Documents', equipment: 'Equipment', policies: 'Company policies',
        time: 'Time', attendance: 'Attendance', imports: 'Fingerprint files', schedule: 'Shifts and holidays', reports: 'Reports',
        pay: 'Pay', payroll: 'Payroll', adjustments: 'Adjustments', settings: 'Settings', signOut: 'Sign out',
    },
    titles: { login: 'Sign in', employee: 'Employee', vacancy: 'Vacancy', forbidden: 'No access' },
    kinds: { page: 'Page', action: 'Action', employee: 'Employee' },

    // Labels for the codes of the API; their order and colours are in labels.js.
    roles: { hr: 'HR', manager: 'Manager', employee: 'Employee' },
    requestKinds: { leave: 'Leave', permission: 'Permission', overtime: 'Overtime', advance: 'Advance', punch: 'Missing fingerprint' },
    requestStatuses: { pending: 'Waiting', approved: 'Approved', rejected: 'Rejected', cancelled: 'Cancelled' },
    leaveTypes: { annual: 'Annual', sick: 'Sick', special: 'Special', unpaid: 'Unpaid' },
    workModes: { on_site: 'At the workplace', hybrid: 'Hybrid', remote: 'Remote' },
    adjustmentKinds: { bonus: 'Bonus', deduction: 'Deduction' },
    equipmentKinds: { computer: 'Computer', phone: 'Phone', vehicle: 'Vehicle', tool: 'Tool', key: 'Key', other: 'Other' },
    stages: { applied: 'Applied', interview: 'Interview', offer: 'Offer', hired: 'Hired', rejected: 'Rejected' },
    findings: { negative: 'Below zero', no_salary: 'No salary', never_present: 'Never present', no_bank_account: 'No bank account', changed: 'Changed a lot', first: 'First payslip', gone: 'No payslip any more' },
    monthStatuses: { open: 'Open', closed: 'Closed', paid: 'Paid' },
    dayStatuses: {
        present: 'Present', absent: 'Absent', incomplete: 'One fingerprint', leave: 'Leave', holiday: 'Holiday', rest: 'Day off', working: 'At work', upcoming: 'Not started', not_employed: 'Not employed',
    },

    common: {
        save: 'Save', saving: 'Saving…', cancel: 'Cancel', close: 'Close', edit: 'Edit', delete: 'Delete', working: 'Working…', optional: '(optional)',
        loading: 'Loading', tryAgain: 'Try again', actions: 'Actions', dismiss: 'Dismiss', areYouSure: 'Are you sure?', views: 'Views', gotIt: 'Got it', comma: ', ', choose: 'Choose…',
    },
    units: {
        minutes: '{minutes} min', hours: '{hours} h', both: '{hours} h {minutes} min',
        days: { one: '{n} day', other: '{n} days' },
    },
    months: { previous: 'Previous month', next: 'Next month' },
    fields: {
        name: 'Name', type: 'Type', email: 'Email', phone: 'Phone', notes: 'Notes', status: 'Status', password: 'Password', role: 'Access', number: 'Number', reason: 'Reason', amount: 'Amount',
        code: 'Number', position: 'Position', department: 'Department', manager: 'Manager', shift: 'Shift', employee: 'Employee', title: 'Job title', description: 'Description',
        hiredOn: 'Start date', leftOn: 'Last working day', annualLeave: 'Annual leave (days)', basic: 'Basic salary', allowances: 'Allowances', expiresOn: 'Expires on',
        day: 'Day', date: 'Date', month: 'Month', time: 'Date and time', from: 'From', to: 'To', duration: 'How long', firstDay: 'First day', lastDay: 'Last day', firstMonth: 'First month', instalments: 'Instalments', leaveType: 'Type of leave',
        source: 'Source', interview: 'Interview', expectedSalary: 'Expected salary', file: 'File', workMode: 'Works from', bankName: 'Bank', bankAccount: 'Account number',
    },
    pager: { range: '{range} of {total}', previous: 'Previous', next: 'Next', label: 'Pages' },

    errors: {
        forbidden: 'You may not do this.',
        notFound: 'Not found. It may have been deleted.',
        tooMany: 'Too many attempts. Wait a minute and try again.',
        signInAgain: 'Please sign in again.',
        server: 'Something went wrong on the server. Please try again.',
        offline: 'Cannot reach the server. Check your connection and try again.',
        failed: 'The request failed ({status}).',
        nothingHere: 'Nothing to see here',
        load: {
            page: 'Could not load this page', employees: 'Could not load the employees', employee: 'Could not load this employee', attendance: 'Could not load the attendance',
            requests: 'Could not load the requests', awaiting: 'Could not load the requests', payroll: 'Could not load the payroll',
        },
    },
    empty: { employees: 'No employees yet. Add the first one.', requests: 'No requests yet.', awaiting: 'Nothing is waiting for you.', filtered: 'Nothing matches. Try another search or filter.' },

    login: {
        hint: 'Sign in, or try the app as one of the people below.', submit: 'Sign in', submitting: 'Signing in…', demo: 'Try it as',
        roles: { hr: 'HR', manager: 'Manager', employee: 'Employee' },
        notes: { hr: 'sees and manages everything', manager: 'decides on the requests of a team', employee: 'sees only their own file' },
    },
    forbidden: { title: 'You don’t have access to this page', text: 'You are signed in as {name} ({role}). This page needs another role.', back: 'Back to the home page' },

    home: {
        morning: 'Good morning, {name}', afternoon: 'Good afternoon, {name}', evening: 'Good evening, {name}',
        hint: 'Press Ctrl K anywhere to jump to a page, an action or an employee.',
        here: 'Here today', of: 'of {count} employees', late: 'Late', missing: 'Not here', leave: 'On leave', awaiting: 'Waiting for you',
        awaitingTitle: 'Requests waiting for you', myRequests: 'My requests', away: 'Late or away today', allHere: 'Everybody is on time.', lateBy: '{time} late',
        toFix: 'Fingerprints to correct', nothingToFix: 'Nothing to correct.', onlyOne: 'only {time}', more: 'and {count} more',
        documents: 'Documents that expire soon', noDocuments: 'No document expires soon.', interviews: 'Interviews this week', noInterviews: 'No interviews this week.',
        canClose: 'The payroll of {month} is ready to be closed.',
        toCollect: { one: '{n} thing of the company is still with somebody who leaves or has left.', other: '{n} things of the company are still with people who leave or have left.' },
    },
    mine: { title: 'My part', today: 'Today', late: 'Late this month', balance: 'Annual leave left', pending: '{days} waiting', payslip: 'Net pay, {month}', noPayslip: 'Net pay' },

    employees: {
        new: 'New employee', editTitle: 'Edit {name}', subtitle: 'Everybody who works here.', subtitleLead: 'You and the people below you.',
        search: 'Name, number or position…', searchName: 'Name or number…', allDepartments: 'All departments', showLeft: 'Former employees',
        created: '{name} was added.', updated: '{name} was saved.', deleted: '{name} was deleted.', deleteTitle: 'Delete employee',
        deleteText: 'Delete {name}? This is only for somebody entered by mistake. Whoever leaves gets a last working day instead.',
        codeHint: 'The same as on the fingerprint device', leftHint: 'After this day the account is closed', noManager: 'Nobody', notHere: 'Former employee', owed: 'Advance still owed',
        workHints: { on_site: 'A day without a fingerprint is an absence', hybrid: 'Days without a fingerprint count as worked at home', remote: 'Needs no fingerprint' },
        tabs: { info: 'Information', attendance: 'Attendance', requests: 'Requests' },
    },
    balance: { title: 'Annual leave {year}', of: '{left} of {all} days left', detail: 'Entitled {entitled} · used {used} · waiting {pending}', carried: 'From last year: {n}' },
    salary: {
        title: 'Salary', change: 'Change salary', from: 'from {month}', legend: 'Basic + allowances, in {currency} a month', saved: 'The salary was saved.', fromMonth: 'From which month?', fromHint: 'Earlier months keep the old salary',
        deleteTitle: 'Delete salary', deleteText: 'Delete the salary from {month}? The one before it applies again.',
    },
    certificate: { title: 'Salary certificate', addressedTo: 'Addressed to', hint: 'A bank or an embassy, for example. Empty means “To whom it may concern”.', download: 'Download PDF' },
    documents: {
        title: 'Documents', new: 'New document', edit: 'Edit document', empty: 'No documents yet.', saved: 'The document was saved.', expired: 'Expired', today: 'Expires today',
        left: { one: '{n} day left', other: '{n} days left' }, deleteTitle: 'Delete document', deleteText: 'Delete “{type}”?',
        subtitle: 'Which papers are required, and who still has to bring them.', tabs: { checklist: 'Missing papers', types: 'Types of documents' },
        missing: 'Still missing:', scan: 'Scan', formats: 'PDF or photo, up to 5 MB', replace: 'Replaces {file}', download: 'Download',
        onlyMissing: 'Only people with missing papers', complete: 'All required papers are here.', missingTitle: 'Missing', received: 'Received', progress: 'Complete',
        newType: 'New type', editType: 'Edit type', noTypes: 'No types yet.', required: 'Required', notRequired: 'Not required', requiredLabel: 'Everybody has to hand this in',
    },
    policies: {
        subtitle: 'The rules that apply to everybody.', new: 'New policy', edit: 'Edit policy', empty: 'No policies yet.', saved: 'The policy was saved.', updated: 'Last change: {date}',
        name: 'Title', body: 'Text', deleteText: 'Delete “{title}”?',
    },
    reports: {
        subtitle: 'Leave, punctuality, costs and the team.', subtitleLead: 'The leave and punctuality of your people.', export: 'Export to Excel',
        tabs: { leave: 'Leave balances', calendar: 'Leave calendar', advances: 'Advances', punctuality: 'Lateness and absence', cost: 'Payroll cost', headcount: 'Team' },
        nobodyAway: 'Nobody is on leave in this month.', awayToday: 'On leave today: {names}', allHere: 'Nobody is on leave today.', nobody: 'Nobody worked here in this year.', noAdvances: 'No advance is paid back in this month.',
        entitled: 'Entitled', carried: 'From last year', used: 'Used', pending: 'Waiting', left: 'Left',
        total: 'Total advances', before: 'Paid back before', due: 'This month', dueIn: 'Due in {month}', after: 'Still to come',

        onTime: 'On time', lateDays: 'Late days', lateTime: 'Late in total', lateMinutes: 'Late (minutes)', earlyTime: 'Left early', earlyMinutes: 'Left early (minutes)', absentDays: 'Absent days', workDays: 'Working days',
        byWeekday: 'By day of the week', byPerson: 'By employee', punctualityHint: 'Leave and approved permissions do not count. Most absent first.', nobodyThen: 'Nobody worked here in this month.',

        costOf: 'Cost of {month}', costHint: 'What the company pays, including insurance and advances that are held back from the salary. A month that is not closed is calculated as of now.', beforePayroll: 'No payroll in this month.',
        cost: 'Cost', overtime: 'Overtime', bonuses: 'Bonuses', change: 'Change', monthBefore: 'Month before', share: 'Share', lastMonths: 'The last months',
        people: { one: '{n} person', other: '{n} people' },

        today: 'Working here today', joined: 'Joined', hasLeft: 'Left', turnover: 'Turnover', turnoverHint: 'left, of the average team', lastYear: 'The last twelve months', headcountHint: 'People at the end of each month, and who joined (+) or left (−) in it.',
        byDepartment: 'By department', years: 'Years here (average)', moves: 'Joined and left', noMoves: 'Nobody joined or left.', move: { joined: 'Joined', left: 'Left' },
    },

    equipment: {
        subtitle: 'What the company owns and who has it.', new: 'New equipment', edit: 'Edit equipment', search: 'Name, number or employee', serial: 'Serial number', serialHint: 'Tells two of the same kind apart',
        show: { all: 'All', out: 'With employees', store: 'In the store', collect: 'To collect' },
        none: { all: 'Nothing yet. Add the first piece of equipment.', out: 'Nobody has anything at the moment.', store: 'Nothing is in the store.', collect: 'Nothing to collect.' },
        with: 'With', inStore: 'In the store', since: 'since {date}', period: '{from} to {to}', leaves: 'Last day {date}', held: 'Equipment of the company', bringBack: 'To be brought back: the last working day is {date}.',
        handOver: 'Hand over', takeBack: 'Take back', giveTitle: 'Hand over {name}', returnTitle: 'Take back {name}', givenOn: 'Handed over on', returnedOn: 'Brought back on', note: 'Note', noteHint: 'For example what comes with it', returnHint: 'For example its condition',
        history: 'History', historyTitle: 'Who had {name}', saved: '{name} was saved.', given: '{name} was handed over.', returned: '{name} is back in the store.', deleteText: 'Delete {name} and its history?',
    },
    careers: {
        title: 'Open vacancies', subtitle: 'Choose a vacancy and apply in a few minutes, without an account.', empty: 'There are no open vacancies at the moment.', link: 'Looking for a job? See the open vacancies',
        apply: 'Apply', back: 'All vacancies', send: 'Send application', thanks: 'Thank you, your application has arrived.', next: 'We will contact you by phone or email.',
        you: 'About you', city: 'City', availableFrom: 'Available from', experience: 'Experience', education: 'Education', add: 'Add another', company: 'Company', fromYear: 'From (year)', toYear: 'To (year)', now: 'now',
        degree: 'Degree', school: 'School or university', year: 'Year', message: 'Why this job?', cv: 'CV', cvHint: 'PDF, up to 5 MB',
    },
    account: {
        title: 'Account', create: 'Create account', none: 'No account yet. With one, this person can send requests and see their payslips.', active: 'Active', inactive: 'Closed',
        activeLabel: 'May sign in', saved: 'The account was saved.', keepPassword: 'Leave it empty to keep the current one', passwordHint: 'At least 8 characters, with letters and numbers',
        roles: { hr: 'Sees and changes everything, including salaries', employee: 'Sees their own file, and the attendance of the people below them' },
    },

    requests: {
        new: 'New request', newKind: { leave: 'Request leave', permission: 'Request a permission', overtime: 'Request overtime', advance: 'Request an advance', punch: 'Report a missing fingerprint' },
        subtitle: 'Leave, permissions, overtime, advances and missing fingerprints.', tabs: { awaiting: 'Waiting for you', mine: 'Mine', all: 'All' }, allKinds: 'All types', allStatuses: 'All statuses',
        details: 'Details', send: 'Send', sent: 'The request was sent.', approve: 'Approve', reject: 'Reject', cancel: 'Cancel request',
        approved: 'Approved for {name}.', rejected: 'Rejected for {name}.', cancelled: 'Cancelled for {name}.', rejectTitle: 'Reject request', cancelTitle: 'Cancel request',
        balanceHint: '{days} left in {year}. Days off and holidays do not count.', owedHint: 'Still owed: {amount}', overtimeHint: 'What is paid is the time approved and really worked.',
        instalments: { one: '{n} instalment', other: '{n} instalments' }, fromMonth: 'from {month}', schedule: 'Instalments', paid: 'paid back', open: 'open',
        pay: 'Pay', paidTime: 'Paid', unpaidTime: 'Unpaid: taken off the salary', unpaid: 'unpaid', punchTime: 'Time of the fingerprint', punchHint: 'It is added to the attendance once the request is approved.',
    },

    attendance: {
        subtitle: 'The month of every employee at a glance.', hint: 'Choose a name to see that month day by day, with the times and the corrections.',
        present: 'Days worked', absent: 'Absent', late: 'Late', early: 'Left early', lateEarly: 'Late or left early', overtime: 'Overtime', leave: 'Leave', in: 'In', out: 'Out',
        extra: '{time} stayed longer', notApproved: '{time}, not approved', closed: 'Payroll closed', nothingYet: 'Nothing in this month.',
        addPunch: 'Add fingerprint', punchHint: 'When the device missed it', punchAdded: 'The fingerprint was added.', punchRemoved: 'The fingerprint at {time} was removed.', removePunch: 'Remove {time}',
        askPunch: 'Report fingerprint', cost: 'counts as {time}', short: '{time} short',
    },

    imports: {
        new: 'Add fingerprint file', subtitle: 'Take the file from the device, look at what is in it, then save it.', choose: 'Choose file', reading: 'Reading…', drop: 'or drop it here', formats: 'DAT, TXT, CSV, XLSX',
        fresh: 'New', people: 'Employees', duplicates: 'Already saved', duplicatesNote: 'are skipped', period: 'Period', added: 'Added', skipped: 'Skipped', by: 'Added by',
        dateOrder: 'How are the dates written in this file?', dayFirst: 'day / month', monthFirst: 'month / day',
        unknown: { one: '{n} fingerprint belongs to nobody', other: '{n} fingerprints belong to nobody' }, unknownText: 'No employee has these numbers:',
        unreadable: { one: '{n} line could not be read', other: '{n} lines could not be read' }, line: 'Line {line}:',
        closed: { one: '{n} fingerprint is in a closed month and is skipped.', other: '{n} fingerprints are in closed months and are skipped.' },
        future: { one: '{n} fingerprint is in the future and is skipped. Check the clock of the device.', other: '{n} fingerprints are in the future and are skipped. Check the clock of the device.' },
        save: { one: 'Save {n} fingerprint', other: 'Save {n} fingerprints' }, nothingNew: 'Nothing new to save', other: 'Another file',
        saved: { one: '{n} fingerprint was saved.', other: '{n} fingerprints were saved.' }, history: 'Saved files', empty: 'No files yet.',
        undo: 'Undo', undoTitle: 'Undo this file', undoText: 'Remove the {count} fingerprints that came from {file}?',
    },

    schedule: { subtitle: 'When people work, and when nobody does.', tabs: { shifts: 'Shifts', assignments: 'Temporary shifts', holidays: 'Holidays' } },
    shifts: {
        new: 'New shift', edit: 'Edit shift', saved: '{name} was saved.', hours: 'Hours', days: 'Working days', break: 'Break', grace: 'Grace time', breakMinutes: 'Break (minutes)', graceMinutes: 'Grace time (minutes)',
        breakHint: 'Not paid', graceHint: 'Later than this counts as late', nextDay: 'Ends on the next day', flexible: 'Flexible hours', flexibleHint: 'Anybody may come and go when they like; only the total time counts',
        steps: 'Steps for lateness', stepsHint: 'Minutes. Without steps, lateness costs exactly its own time.', step: 'over {after}: {minutes}', after: 'Later than', takesOff: 'takes off', addStep: 'Add step', deleteTitle: 'Delete shift', deleteText: 'Delete {name}?',
    },
    assignments: {
        new: 'Assign shift', empty: 'Everybody works their usual shift.', saved: 'The shift was assigned.', remove: 'Remove {name}',
        deleteTitle: 'Back to the usual shift', deleteText: 'Does {name} work the usual shift again?',
    },
    holidays: {
        name: 'Name of the holiday', add: 'Add holiday', saved: 'The holiday was added.', empty: 'No holidays in this year yet.', previousYear: 'Previous year', nextYear: 'Next year',
        deleteTitle: 'Delete holiday', deleteText: 'Delete {name}? It becomes a normal day, so whoever was not there counts as absent.',
    },

    structure: {
        subtitle: 'Departments, positions and who reports to whom.', tabs: { departments: 'Departments', people: 'Who reports to whom' }, empty: 'No departments yet.',
        newDepartment: 'New department', editDepartment: 'Edit department', newPosition: 'New position', editPosition: 'Edit position', parent: 'Part of', noParent: 'Nothing: at the top',
        headcount: 'Planned employees', headcountHint: 'What is still free is shown hatched', filled: '{filled} of {planned}', below: { one: '{n} person below', other: '{n} people below' },
        saved: '{name} was saved.', deleteText: 'Delete {name}?',
    },

    recruitment: {
        page: 'Application page', new: 'New vacancy', edit: 'Edit vacancy', subtitle: 'From the first application to the first working day.', empty: 'No vacancies yet.', saved: 'The vacancy was saved.',
        candidates: 'Candidates', hired: 'Hired', since: 'Since', open: 'Open', closed: 'Closed', isOpen: 'Still looking for somebody', openings: 'How many people?', count: { one: '{n} opening', other: '{n} openings' },
        openCount: { one: '{n} open vacancy', other: '{n} open vacancies' }, deleteText: 'Delete this vacancy?',
        newCandidate: 'New candidate', editCandidate: 'Edit candidate', candidateSaved: '{name} was saved.', deleteCandidate: 'Delete {name}?', move: 'Stage of {name}',
        hint: 'Drag a card to the next stage, or choose it on the card. “Hired” opens the form of the new employee.', hire: 'Hire', hireTitle: 'Hire {name}', openEmployee: 'Open employee',
    },

    payrollCheck: {
        title: 'Look at these before closing', fine: 'The check found nothing unusual in this month.', negative: 'The month cannot be closed like this.', neverPresent: '{days} absent and not one fingerprint. Is a file missing?',
        changed: '{change} compared with {month}: {reasons}',
        people: { one: 'The check found something for {n} employee.', other: 'The check found something for {n} employees.' },
    },
    payroll: {
        subtitle: 'Calculated from attendance, leave, advances and bonuses.', closedBy: 'Closed by', review: 'Review', details: 'Details', export: 'Export (CSV)', toAttendance: 'See the attendance',
        openText: 'Still open: the amounts follow every change.', closedText: 'Closed: the payslips are final.', order: 'Months are closed in order. The next one is',
        incomplete: { one: '{n} day has only one fingerprint. It is paid in full unless you correct it.', other: '{n} days have only one fingerprint. They are paid in full unless you correct them.' },
        toFix: { one: '{n} day to correct', other: '{n} days to correct' },
        close: 'Close month', closeTitle: 'Close {month}', closeQuestion: 'Employees will see their payslips, and nothing in this month can change after that.', closed: 'The month was closed.',
        reopen: 'Reopen', reopenTitle: 'Reopen {month}', reopenText: 'The payslips of this month are withdrawn and calculated again.',
        markPaid: 'Mark as paid', notPaid: 'Not paid yet', paidOn: 'Paid on', paidHint: 'A paid month cannot be reopened', paidText: 'Paid on {date}.', paidSaved: 'The month was marked as paid.', paidRemoved: 'The month is no longer marked as paid.',
    },
    payslip: {
        subtitle: 'One for each closed month.', earnings: 'Earnings', deductions: 'Deductions', total: 'Total', net: 'Net pay', nothing: 'None', empty: 'No payslips yet. The first one comes when a month is closed.', download: 'Download PDF',
        lines: {
            basic: 'Basic salary', allowances: 'Allowances', overtime: 'Overtime', rest_overtime: 'Work on days off', bonus: 'Bonus', absence: 'Absence', unpaid_leave: 'Unpaid leave',
            lateness: 'Lateness and leaving early', unpaid_permission: 'Unpaid permission', deduction: 'Deduction', insurance: 'Insurance', advance: 'Advance instalment',
        },
    },
    adjustments: {
        new: 'New bonus or deduction', edit: 'Edit', subtitle: 'What is added to or taken off the salary by hand.', empty: 'None in this month.', saved: 'Saved for {name}.', reasonHint: 'Shown on the payslip', by: 'Counted as', byAmount: 'An amount', byTime: 'Working hours', hours: 'Hours', hoursHint: 'Priced by the salary of that month', deleteText: 'Delete “{reason}” for {name}?',
    },

    settings: {
        subtitle: 'The rules the salaries are calculated with.', saved: 'The settings were saved.', company: 'Company', pay: 'Pay', leave: 'Annual leave', alerts: 'Reminders',
        fields: {
            company_name: 'Company name', currency: 'Currency', first_month: 'First month', days_per_month: 'Days in a month', overtime_rate: 'Overtime rate', rest_overtime_rate: 'Rate on days off',
            insurance_percent: 'Insurance (%)', advance_limit: 'Highest advance', carry_over_days: 'Days carried over', alert_days: 'Days before a document expires',
        },
        hints: {
            company_name: 'Shown on payslips', currency: 'For example USD', first_month: 'Payroll starts here. Fixed once a month is closed', days_per_month: 'A day’s pay = basic salary ÷ this', overtime_rate: '1.50 = one and a half times',
            rest_overtime_rate: 'Also on holidays', insurance_percent: 'The employee’s share of the basic salary', advance_limit: 'In basic salaries', carry_over_days: 'The most unused days that move into the next year. 0 = none', alert_days: 'From then on it is on the home page',
        },
    },
};
