/** النصوص العربية، بنفس مفاتيح en.js. Arabic counts have up to six forms: zero, one, two, few (3–10), many (11–99), other. */
export default {
    app: { name: 'الموارد البشرية والرواتب', about: 'الموظفون والدوام والإجازات والرواتب في مكان واحد.' },

    nav: {
        home: 'الرئيسية', requests: 'الطلبات', me: 'ملفي', payslips: 'قسائم راتبي',
        people: 'شؤون الموظفين', employees: 'الموظفون', structure: 'الهيكل التنظيمي', recruitment: 'التوظيف', documents: 'الوثائق', equipment: 'العُهَد', policies: 'سياسات الشركة',
        time: 'الدوام', attendance: 'سجل الدوام', imports: 'ملفات البصمة', schedule: 'الورديات والعطل', reports: 'التقارير',
        pay: 'الرواتب', payroll: 'مسير الرواتب', adjustments: 'المكافآت والحسومات', settings: 'الإعدادات', signOut: 'تسجيل الخروج',
    },
    titles: { login: 'تسجيل الدخول', employee: 'موظف', vacancy: 'شاغر', forbidden: 'لا تملك صلاحية' },
    kinds: { page: 'صفحة', action: 'إجراء', employee: 'موظف' },

    roles: { hr: 'الموارد البشرية', manager: 'مدير', employee: 'موظف' },
    requestKinds: { leave: 'إجازة', permission: 'إذن', overtime: 'عمل إضافي', advance: 'سلفة', punch: 'بصمة ناقصة' },
    requestStatuses: { pending: 'قيد الانتظار', approved: 'مقبول', rejected: 'مرفوض', cancelled: 'ملغى' },
    leaveTypes: { annual: 'سنوية', sick: 'مرضية', special: 'خاصة', unpaid: 'غير مدفوعة' },
    workModes: { on_site: 'من مقر العمل', hybrid: 'من المقر والمنزل', remote: 'عن بُعد' },
    adjustmentKinds: { bonus: 'مكافأة', deduction: 'حسم' },
    equipmentKinds: { computer: 'حاسوب', phone: 'هاتف', vehicle: 'مركبة', tool: 'أداة', key: 'مفتاح', other: 'أخرى' },
    stages: { applied: 'متقدّم', interview: 'مقابلة', offer: 'عرض عمل', hired: 'تم التوظيف', rejected: 'مرفوض' },
    findings: { negative: 'تحت الصفر', no_salary: 'بلا راتب', never_present: 'لم يداوم', no_bank_account: 'بلا حساب بنكي', changed: 'تغيّر كبير', first: 'أول قسيمة', gone: 'لا قسيمة هذا الشهر' },
    monthStatuses: { open: 'مفتوح', closed: 'مغلق', paid: 'مدفوع' },
    dayStatuses: {
        present: 'حاضر', absent: 'غائب', incomplete: 'بصمة واحدة', leave: 'إجازة', holiday: 'عطلة رسمية', rest: 'يوم راحة', working: 'على رأس العمل', upcoming: 'لم يبدأ بعد', not_employed: 'خارج مدة العمل',
    },

    common: {
        save: 'حفظ', saving: 'جارٍ الحفظ…', cancel: 'إلغاء', close: 'إغلاق', edit: 'تعديل', delete: 'حذف', working: 'جارٍ التنفيذ…', optional: '(اختياري)',
        loading: 'جارٍ التحميل', tryAgain: 'إعادة المحاولة', actions: 'الإجراءات', dismiss: 'إخفاء', areYouSure: 'هل أنت متأكد؟', views: 'طرق العرض', gotIt: 'فهمت', comma: '، ', choose: 'اختر…',
    },
    units: {
        minutes: '{minutes} د', hours: '{hours} س', both: '{hours} س {minutes} د',
        days: { zero: '0 يوم', one: 'يوم واحد', two: 'يومان', few: '{n} أيام', many: '{n} يوماً', other: '{n} يوم' },
    },
    months: { previous: 'الشهر السابق', next: 'الشهر التالي' },
    fields: {
        name: 'الاسم', type: 'النوع', email: 'البريد الإلكتروني', phone: 'رقم الهاتف', notes: 'ملاحظات', status: 'الحالة', password: 'كلمة المرور', role: 'الصلاحية', number: 'الرقم', reason: 'السبب', amount: 'المبلغ',
        code: 'الرقم الوظيفي', position: 'الوظيفة', department: 'القسم', manager: 'المدير', shift: 'الوردية', employee: 'الموظف', title: 'المسمى الوظيفي', description: 'الوصف',
        hiredOn: 'تاريخ المباشرة', leftOn: 'آخر يوم عمل', annualLeave: 'الإجازة السنوية (أيام)', basic: 'الراتب الأساسي', allowances: 'البدلات', expiresOn: 'تاريخ الانتهاء',
        day: 'اليوم', date: 'التاريخ', month: 'الشهر', time: 'التاريخ والوقت', from: 'من', to: 'إلى', duration: 'المدة', firstDay: 'أول يوم', lastDay: 'آخر يوم', firstMonth: 'أول شهر', instalments: 'عدد الأقساط', leaveType: 'نوع الإجازة',
        source: 'المصدر', interview: 'موعد المقابلة', expectedSalary: 'الراتب المتوقع', file: 'الملف', workMode: 'مكان العمل', bankName: 'المصرف', bankAccount: 'رقم الحساب',
    },
    pager: { range: '{range} من {total}', previous: 'السابق', next: 'التالي', label: 'الصفحات' },

    errors: {
        forbidden: 'لا تملك صلاحية هذا الإجراء.',
        notFound: 'غير موجود. ربما تم حذفه.',
        tooMany: 'محاولات كثيرة. انتظر دقيقة ثم أعد المحاولة.',
        signInAgain: 'يرجى تسجيل الدخول من جديد.',
        server: 'حدث خطأ في الخادم. يرجى إعادة المحاولة.',
        offline: 'تعذّر الاتصال بالخادم. تحقق من اتصالك ثم أعد المحاولة.',
        failed: 'فشل الطلب ({status}).',
        nothingHere: 'لا يوجد شيء هنا',
        load: {
            page: 'تعذّر تحميل الصفحة', employees: 'تعذّر تحميل الموظفين', employee: 'تعذّر تحميل بيانات الموظف', attendance: 'تعذّر تحميل سجل الدوام',
            requests: 'تعذّر تحميل الطلبات', awaiting: 'تعذّر تحميل الطلبات', payroll: 'تعذّر تحميل الرواتب',
        },
    },
    empty: { employees: 'لا يوجد موظفون بعد. أضف أول موظف.', requests: 'لا توجد طلبات بعد.', awaiting: 'لا يوجد طلب بانتظارك.', filtered: 'لا توجد نتائج. جرّب بحثاً أو تصفية أخرى.' },

    login: {
        hint: 'سجّل الدخول، أو جرّب التطبيق بأحد الأدوار أدناه.', submit: 'تسجيل الدخول', submitting: 'جارٍ الدخول…', demo: 'جرّبه بدور',
        roles: { hr: 'الموارد البشرية', manager: 'مدير', employee: 'موظف' },
        notes: { hr: 'يرى كل شيء ويديره', manager: 'يبتّ في طلبات فريقه', employee: 'يرى ملفه فقط' },
    },
    forbidden: { title: 'لا تملك صلاحية فتح هذه الصفحة', text: 'أنت مسجّل باسم {name} ({role}). هذه الصفحة تتطلب دوراً آخر.', back: 'العودة إلى الرئيسية' },

    home: {
        morning: 'صباح الخير، {name}', afternoon: 'مساء الخير، {name}', evening: 'مساء الخير، {name}',
        hint: 'اضغط Ctrl K في أي مكان للانتقال إلى صفحة أو إجراء أو موظف.',
        here: 'الحاضرون اليوم', of: 'من أصل {count}', late: 'متأخرون', missing: 'لم يحضر', leave: 'في إجازة', awaiting: 'بانتظارك',
        awaitingTitle: 'طلبات بانتظارك', myRequests: 'طلباتي', away: 'المتأخرون والغائبون اليوم', allHere: 'الجميع في الموعد.', lateBy: 'تأخر {time}',
        toFix: 'بصمات تحتاج إلى تصحيح', nothingToFix: 'لا يوجد ما يحتاج إلى تصحيح.', onlyOne: 'بصمة واحدة {time}', more: 'و{count} غيرها',
        documents: 'وثائق تنتهي قريباً', noDocuments: 'لا توجد وثائق تنتهي قريباً.', interviews: 'مقابلات هذا الأسبوع', noInterviews: 'لا توجد مقابلات هذا الأسبوع.',
        canClose: 'رواتب {month} جاهزة للإغلاق.',
        toCollect: {
            zero: 'لا توجد عُهَد بانتظار الاستلام.', one: 'عهدة واحدة ما زالت لدى موظف غادر أو سيغادر.', two: 'عهدتان ما زالتا لدى موظفين غادروا أو سيغادرون.',
            few: '{n} عُهَد ما زالت لدى موظفين غادروا أو سيغادرون.', many: '{n} عهدة ما زالت لدى موظفين غادروا أو سيغادرون.', other: '{n} عهدة ما زالت لدى موظفين غادروا أو سيغادرون.',
        },
    },
    mine: { title: 'ملخّصي', today: 'اليوم', late: 'التأخير هذا الشهر', balance: 'رصيد الإجازة السنوية', pending: '{days} قيد الانتظار', payslip: 'صافي راتب {month}', noPayslip: 'صافي الراتب' },

    employees: {
        new: 'موظف جديد', editTitle: 'تعديل {name}', subtitle: 'كل العاملين في الشركة.', subtitleLead: 'أنت وفريقك.',
        search: 'الاسم أو الرقم أو الوظيفة…', searchName: 'الاسم أو الرقم…', allDepartments: 'كل الأقسام', showLeft: 'الموظفون السابقون',
        created: 'تمت إضافة {name}.', updated: 'تم حفظ بيانات {name}.', deleted: 'تم حذف {name}.', deleteTitle: 'حذف موظف',
        deleteText: 'هل تريد حذف {name}؟ الحذف لمن أُدخل بالخطأ فقط. أما من يترك العمل فأدخل له آخر يوم عمل.',
        codeHint: 'نفس الرقم على جهاز البصمة', leftHint: 'يُغلق الحساب بعد هذا اليوم', noManager: 'بلا مدير', notHere: 'موظف سابق', owed: 'المتبقي من السلف',
        workHints: { on_site: 'اليوم بلا بصمة يُحسب غياباً', hybrid: 'الأيام بلا بصمة تُحسب عملاً من المنزل', remote: 'لا يحتاج إلى بصمة' },
        tabs: { info: 'البيانات', attendance: 'الدوام', requests: 'الطلبات' },
    },
    balance: { title: 'الإجازة السنوية {year}', of: 'بقي {left} من أصل {all}', detail: 'المستحق {entitled} · المستخدم {used} · قيد الانتظار {pending}', carried: 'من السنة الماضية: {n}' },
    salary: {
        title: 'الراتب', change: 'تعديل الراتب', from: 'من {month}', legend: 'الأساسي + البدلات، شهرياً بعملة {currency}', saved: 'تم حفظ الراتب.', fromMonth: 'اعتباراً من شهر', fromHint: 'الأشهر السابقة تحتفظ بالراتب القديم',
        deleteTitle: 'حذف راتب', deleteText: 'هل تريد حذف الراتب المعتمد من {month}؟ سيعود الراتب السابق.',
    },
    certificate: { title: 'شهادة راتب', addressedTo: 'موجّهة إلى', hint: 'مصرف أو سفارة مثلاً. إذا بقي فارغاً يُكتب «إلى من يهمه الأمر».', download: 'تنزيل PDF' },
    documents: {
        title: 'الوثائق', new: 'وثيقة جديدة', edit: 'تعديل الوثيقة', empty: 'لا توجد وثائق بعد.', saved: 'تم حفظ الوثيقة.', expired: 'منتهية', today: 'تنتهي اليوم',
        left: { zero: 'تنتهي اليوم', one: 'بقي يوم واحد', two: 'بقي يومان', few: 'بقي {n} أيام', many: 'بقي {n} يوماً', other: 'بقي {n} يوم' }, deleteTitle: 'حذف وثيقة', deleteText: 'هل تريد حذف «{type}»؟',
        subtitle: 'الوثائق المطلوبة، ومن لم يسلّمها بعد.', tabs: { checklist: 'الوثائق الناقصة', types: 'أنواع الوثائق' },
        missing: 'ينقصه:', scan: 'نسخة الوثيقة', formats: 'PDF أو صورة، حتى 5 ميغابايت', replace: 'يحل محل {file}', download: 'تنزيل',
        onlyMissing: 'من لديهم وثائق ناقصة فقط', complete: 'كل الوثائق المطلوبة مكتملة.', missingTitle: 'الناقصة', received: 'المستلمة', progress: 'الاكتمال',
        newType: 'نوع جديد', editType: 'تعديل النوع', noTypes: 'لا توجد أنواع بعد.', required: 'مطلوبة', notRequired: 'غير مطلوبة', requiredLabel: 'مطلوبة من كل موظف',
    },
    policies: {
        subtitle: 'القواعد التي تسري على الجميع.', new: 'سياسة جديدة', edit: 'تعديل السياسة', empty: 'لا توجد سياسات بعد.', saved: 'تم حفظ السياسة.', updated: 'آخر تعديل: {date}',
        name: 'العنوان', body: 'النص', deleteText: 'هل تريد حذف «{title}»؟',
    },
    reports: {
        subtitle: 'الإجازات والالتزام بالدوام والكلفة وحركة الموظفين.', subtitleLead: 'إجازات فريقك والتزامه بالدوام.', export: 'تصدير إلى Excel',
        tabs: { leave: 'أرصدة الإجازات', calendar: 'تقويم الإجازات', advances: 'السلف', punctuality: 'التأخير والغياب', cost: 'كلفة الرواتب', headcount: 'حركة الموظفين' },
        nobodyAway: 'لا أحد في إجازة هذا الشهر.', awayToday: 'في إجازة اليوم: {names}', allHere: 'لا أحد في إجازة اليوم.', nobody: 'لا يوجد موظفون في هذه السنة.', noAdvances: 'لا توجد أقساط سلف في هذا الشهر.',
        entitled: 'المستحق', carried: 'من السنة الماضية', used: 'المستخدم', pending: 'قيد الانتظار', left: 'المتبقي',
        total: 'مجموع السلف', before: 'المسدّد سابقاً', due: 'قسط هذا الشهر', dueIn: 'أقساط {month}', after: 'المتبقي بعده',

        onTime: 'الالتزام بالوقت', lateDays: 'أيام التأخير', lateTime: 'مجموع التأخير', lateMinutes: 'التأخير (دقيقة)', earlyTime: 'خروج مبكر', earlyMinutes: 'خروج مبكر (دقيقة)', absentDays: 'أيام الغياب', workDays: 'أيام الدوام',
        byWeekday: 'حسب أيام الأسبوع', byPerson: 'حسب الموظف', punctualityHint: 'لا تُحسب الإجازات والأذونات الموافق عليها. الأكثر غياباً أولاً.', nobodyThen: 'لا يوجد موظفون في هذا الشهر.',

        costOf: 'كلفة {month}', costHint: 'ما تدفعه الشركة، بما فيه التأمينات وأقساط السلف المقتطعة من الراتب. الشهر غير المغلق محسوب حتى الآن.', beforePayroll: 'لا توجد رواتب في هذا الشهر.',
        cost: 'الكلفة', overtime: 'العمل الإضافي', bonuses: 'المكافآت', change: 'الفرق', monthBefore: 'الشهر السابق', share: 'الحصة', lastMonths: 'الأشهر الأخيرة',
        people: { zero: 'لا أحد', one: 'موظف واحد', two: 'موظفان', few: '{n} موظفين', many: '{n} موظفاً', other: '{n} موظف' },

        today: 'على رأس عملهم اليوم', joined: 'انضمّوا', hasLeft: 'غادروا', turnover: 'معدل الدوران', turnoverHint: 'المغادرون من متوسط الفريق', lastYear: 'آخر اثني عشر شهراً', headcountHint: 'عدد الموظفين في نهاية كل شهر، ومن انضم (+) أو غادر (−) خلاله.',
        byDepartment: 'حسب القسم', years: 'متوسط سنوات الخدمة', moves: 'المنضمون والمغادرون', noMoves: 'لم ينضم أحد ولم يغادر أحد.', move: { joined: 'انضمام', left: 'مغادرة' },
    },

    equipment: {
        subtitle: 'ما تملكه الشركة ومَن يستخدمه.', new: 'عهدة جديدة', edit: 'تعديل العهدة', search: 'الاسم أو الرقم أو الموظف', serial: 'الرقم التسلسلي', serialHint: 'يميّز بين غرضين من النوع نفسه',
        show: { all: 'الكل', out: 'لدى الموظفين', store: 'في المستودع', collect: 'بانتظار الاستلام' },
        none: { all: 'لا توجد عُهَد بعد. أضف أول عهدة.', out: 'لا توجد عُهَد لدى الموظفين حالياً.', store: 'لا شيء في المستودع.', collect: 'لا توجد عُهَد بانتظار الاستلام.' },
        with: 'لدى', inStore: 'في المستودع', since: 'منذ {date}', period: 'من {from} إلى {to}', leaves: 'آخر يوم عمل {date}', held: 'العُهَد المستلمة', bringBack: 'يجب إعادتها: آخر يوم عمل هو {date}.',
        handOver: 'تسليم', takeBack: 'استلام', giveTitle: 'تسليم {name}', returnTitle: 'استلام {name}', givenOn: 'تاريخ التسليم', returnedOn: 'تاريخ الاستلام', note: 'ملاحظة', noteHint: 'مثل الملحقات المسلّمة معها', returnHint: 'مثل حالتها عند الاستلام',
        history: 'السجل', historyTitle: 'سجل {name}', saved: 'تم حفظ {name}.', given: 'تم تسليم {name}.', returned: 'أُعيدت العهدة {name} إلى المستودع.', deleteText: 'هل تريد حذف {name} مع سجلها؟',
    },
    careers: {
        title: 'الشواغر المتاحة', subtitle: 'اختر شاغراً وقدّم طلبك خلال دقائق، دون إنشاء حساب.', empty: 'لا توجد شواغر متاحة حالياً.', link: 'تبحث عن عمل؟ اطّلع على الشواغر المتاحة',
        apply: 'تقديم طلب', back: 'كل الشواغر', send: 'إرسال الطلب', thanks: 'شكراً لك، وصل طلبك.', next: 'سنتواصل معك عبر الهاتف أو البريد الإلكتروني.',
        you: 'بياناتك', city: 'المدينة', availableFrom: 'يمكنني المباشرة من', experience: 'الخبرات', education: 'التعليم', add: 'إضافة سطر', company: 'الشركة', fromYear: 'من سنة', toYear: 'إلى سنة', now: 'حتى الآن',
        degree: 'الشهادة', school: 'المدرسة أو الجامعة', year: 'السنة', message: 'لماذا هذه الوظيفة؟', cv: 'السيرة الذاتية', cvHint: 'ملف PDF، حتى 5 ميغابايت',
    },
    account: {
        title: 'الحساب', create: 'إنشاء حساب', none: 'لا يوجد حساب بعد. بالحساب يستطيع الموظف تقديم الطلبات والاطلاع على قسائم راتبه.', active: 'فعّال', inactive: 'مغلق',
        activeLabel: 'يمكنه تسجيل الدخول', saved: 'تم حفظ الحساب.', keepPassword: 'اتركها فارغة للإبقاء على الحالية', passwordHint: '8 أحرف على الأقل، تتضمن حروفاً وأرقاماً',
        roles: { hr: 'يرى كل شيء ويعدّله، بما في ذلك الرواتب', employee: 'يرى ملفه ودوام من هم تحت إدارته' },
    },

    requests: {
        new: 'طلب جديد', newKind: { leave: 'طلب إجازة', permission: 'طلب إذن', overtime: 'طلب عمل إضافي', advance: 'طلب سلفة', punch: 'الإبلاغ عن بصمة ناقصة' },
        subtitle: 'الإجازات والأذونات والعمل الإضافي والسلف والبصمات الناقصة.', tabs: { awaiting: 'بانتظارك', mine: 'طلباتي', all: 'الكل' }, allKinds: 'كل الأنواع', allStatuses: 'كل الحالات',
        details: 'التفاصيل', send: 'إرسال', sent: 'تم إرسال الطلب.', approve: 'قبول', reject: 'رفض', cancel: 'إلغاء الطلب',
        approved: 'تم قبول طلب {name}.', rejected: 'تم رفض طلب {name}.', cancelled: 'تم إلغاء طلب {name}.', rejectTitle: 'رفض الطلب', cancelTitle: 'إلغاء الطلب',
        balanceHint: 'الرصيد في {year}: {days}. لا تُحسب أيام الراحة والعطل.', owedHint: 'المتبقي من السلف السابقة: {amount}', overtimeHint: 'يُدفع الوقت الذي تمت الموافقة عليه والعمل فيه فعلاً.',
        instalments: { zero: 'بلا أقساط', one: 'قسط واحد', two: 'قسطان', few: '{n} أقساط', many: '{n} قسطاً', other: '{n} قسط' }, fromMonth: 'من {month}', schedule: 'الأقساط', paid: 'مسدّد', open: 'غير مسدّد',
        pay: 'الأجر', paidTime: 'مدفوع', unpaidTime: 'غير مدفوع: يُحسم من الراتب', unpaid: 'غير مدفوع', punchTime: 'وقت البصمة', punchHint: 'تُضاف إلى سجل الدوام بعد قبول الطلب.',
    },

    attendance: {
        subtitle: 'شهر كل موظف في نظرة واحدة.', hint: 'اختر اسماً لرؤية الشهر يوماً بيوم مع الأوقات والتصحيحات.',
        present: 'أيام العمل', absent: 'غياب', late: 'تأخير', early: 'خروج مبكر', lateEarly: 'تأخير وخروج مبكر', overtime: 'إضافي', leave: 'إجازات', in: 'الدخول', out: 'الخروج',
        extra: 'بقي بعد الدوام {time}', notApproved: '{time} دون موافقة', closed: 'الرواتب مغلقة', nothingYet: 'لا يوجد دوام في هذا الشهر.',
        addPunch: 'إضافة بصمة', punchHint: 'عندما لا يسجّلها الجهاز', punchAdded: 'تمت إضافة البصمة.', punchRemoved: 'تم حذف بصمة {time}.', removePunch: 'حذف {time}',
        askPunch: 'الإبلاغ عن بصمة', cost: 'يُحسب {time}', short: 'ينقص {time}',
    },

    imports: {
        new: 'إضافة ملف بصمة', subtitle: 'خذ الملف من الجهاز، راجع محتواه، ثم احفظه.', choose: 'اختيار ملف', reading: 'جارٍ القراءة…', drop: 'أو أفلته هنا', formats: 'DAT, TXT, CSV, XLSX',
        fresh: 'بصمات جديدة', people: 'الموظفون', duplicates: 'محفوظة مسبقاً', duplicatesNote: 'لن تتكرر', period: 'الفترة', added: 'المضافة', skipped: 'المستبعدة', by: 'أضافه',
        dateOrder: 'كيف كُتبت التواريخ في هذا الملف؟', dayFirst: 'يوم / شهر', monthFirst: 'شهر / يوم',
        unknown: { zero: 'لا توجد بصمات مجهولة', one: 'بصمة واحدة لا تخص أحداً', two: 'بصمتان لا تخصان أحداً', few: '{n} بصمات لا تخص أحداً', many: '{n} بصمة لا تخص أحداً', other: '{n} بصمة لا تخص أحداً' }, unknownText: 'لا يوجد موظف بهذه الأرقام:',
        unreadable: { zero: 'كل الأسطر مقروءة', one: 'تعذّرت قراءة سطر واحد', two: 'تعذّرت قراءة سطرين', few: 'تعذّرت قراءة {n} أسطر', many: 'تعذّرت قراءة {n} سطراً', other: 'تعذّرت قراءة {n} سطر' }, line: 'السطر {line}:',
        closed: { zero: 'لا توجد بصمات في أشهر مغلقة.', one: 'بصمة واحدة في شهر مغلق، ولن تُحفظ.', two: 'بصمتان في أشهر مغلقة، ولن تُحفظا.', few: '{n} بصمات في أشهر مغلقة، ولن تُحفظ.', many: '{n} بصمة في أشهر مغلقة، ولن تُحفظ.', other: '{n} بصمة في أشهر مغلقة، ولن تُحفظ.' },
        future: { zero: 'لا توجد بصمات بتاريخ قادم.', one: 'بصمة واحدة بتاريخ قادم، ولن تُحفظ. تحقق من ساعة الجهاز.', two: 'بصمتان بتاريخ قادم، ولن تُحفظا. تحقق من ساعة الجهاز.', few: '{n} بصمات بتاريخ قادم، ولن تُحفظ. تحقق من ساعة الجهاز.', many: '{n} بصمة بتاريخ قادم، ولن تُحفظ. تحقق من ساعة الجهاز.', other: '{n} بصمة بتاريخ قادم، ولن تُحفظ. تحقق من ساعة الجهاز.' },
        save: { zero: 'لا شيء للحفظ', one: 'حفظ بصمة واحدة', two: 'حفظ بصمتين', few: 'حفظ {n} بصمات', many: 'حفظ {n} بصمة', other: 'حفظ {n} بصمة' }, nothingNew: 'لا يوجد جديد للحفظ', other: 'ملف آخر',
        saved: { zero: 'لم تُحفظ أي بصمة.', one: 'تم حفظ بصمة واحدة.', two: 'تم حفظ بصمتين.', few: 'تم حفظ {n} بصمات.', many: 'تم حفظ {n} بصمة.', other: 'تم حفظ {n} بصمة.' }, history: 'الملفات المحفوظة', empty: 'لا توجد ملفات بعد.',
        undo: 'تراجع', undoTitle: 'التراجع عن الملف', undoText: 'هل تريد حذف البصمات التي أضافها الملف {file}؟ عددها {count}.',
    },

    schedule: { subtitle: 'متى يعمل الموظفون ومتى يرتاحون.', tabs: { shifts: 'الورديات', assignments: 'الورديات المؤقتة', holidays: 'العطل الرسمية' } },
    shifts: {
        new: 'وردية جديدة', edit: 'تعديل الوردية', saved: 'تم حفظ {name}.', hours: 'الوقت', days: 'أيام العمل', break: 'الاستراحة', grace: 'مدة السماح', breakMinutes: 'الاستراحة (دقائق)', graceMinutes: 'مدة السماح (دقائق)',
        breakHint: 'غير مدفوعة', graceHint: 'ما بعدها يُحسب تأخيراً', nextDay: 'تنتهي في اليوم التالي', flexible: 'دوام مرن', flexibleHint: 'يحضر الموظف ويغادر متى يشاء، ويُحسب مجموع الوقت فقط',
        steps: 'شرائح التأخير', stepsHint: 'بالدقائق. دون شرائح يُحسم وقت التأخير نفسه.', step: 'أكثر من {after}: {minutes}', after: 'تأخير أكثر من', takesOff: 'يُحسم', addStep: 'إضافة شريحة', deleteTitle: 'حذف وردية', deleteText: 'هل تريد حذف {name}؟',
    },
    assignments: {
        new: 'إسناد وردية', empty: 'الجميع في ورديته المعتادة.', saved: 'تم إسناد الوردية.', remove: 'إزالة {name}',
        deleteTitle: 'العودة إلى الوردية المعتادة', deleteText: 'هل تريد إعادة {name} إلى ورديته المعتادة؟',
    },
    holidays: {
        name: 'اسم العطلة', add: 'إضافة عطلة', saved: 'تمت إضافة العطلة.', empty: 'لا توجد عطل في هذه السنة بعد.', previousYear: 'السنة السابقة', nextYear: 'السنة التالية',
        deleteTitle: 'حذف عطلة', deleteText: 'هل تريد حذف {name}؟ سيصبح يوماً عادياً، ويُحسب من لم يحضر فيه غائباً.',
    },

    structure: {
        subtitle: 'الأقسام والوظائف والتسلسل الإداري.', tabs: { departments: 'الأقسام والوظائف', people: 'التسلسل الإداري' }, empty: 'لا توجد أقسام بعد.',
        newDepartment: 'قسم جديد', editDepartment: 'تعديل القسم', newPosition: 'وظيفة جديدة', editPosition: 'تعديل الوظيفة', parent: 'يتبع إلى', noParent: 'لا يتبع إلى قسم آخر',
        headcount: 'العدد المخطط', headcountHint: 'الأماكن الشاغرة تظهر مخططة', filled: '{filled} من {planned}',
        below: { zero: 'لا أحد تحت إدارته', one: 'موظف واحد', two: 'موظفان', few: '{n} موظفين', many: '{n} موظفاً', other: '{n} موظف' },
        saved: 'تم حفظ {name}.', deleteText: 'هل تريد حذف {name}؟',
    },

    recruitment: {
        page: 'صفحة التقديم', new: 'شاغر جديد', edit: 'تعديل الشاغر', subtitle: 'من أول طلب توظيف إلى أول يوم عمل.', empty: 'لا توجد شواغر بعد.', saved: 'تم حفظ الشاغر.',
        candidates: 'المتقدمون', hired: 'تم توظيفهم', since: 'منذ', open: 'مفتوح', closed: 'مغلق', isOpen: 'ما زال البحث جارياً', openings: 'العدد المطلوب',
        count: { zero: 'لا شواغر', one: 'شاغر واحد', two: 'شاغران', few: '{n} شواغر', many: '{n} شاغراً', other: '{n} شاغر' },
        openCount: { zero: 'لا شواغر مفتوحة', one: 'شاغر مفتوح', two: 'شاغران مفتوحان', few: '{n} شواغر مفتوحة', many: '{n} شاغراً مفتوحاً', other: '{n} شاغر مفتوح' }, deleteText: 'هل تريد حذف هذا الشاغر؟',
        newCandidate: 'متقدّم جديد', editCandidate: 'تعديل بيانات المتقدّم', candidateSaved: 'تم حفظ {name}.', deleteCandidate: 'هل تريد حذف {name}؟', move: 'مرحلة {name}',
        hint: 'اسحب البطاقة إلى المرحلة التالية، أو اخترها من البطاقة. «تم التوظيف» تفتح نموذج الموظف الجديد.', hire: 'توظيف', hireTitle: 'توظيف {name}', openEmployee: 'فتح ملف الموظف',
    },

    payrollCheck: {
        title: 'راجع هؤلاء قبل الإغلاق', fine: 'لم يجد الفحص شيئاً غير معتاد في هذا الشهر.', negative: 'لا يمكن إغلاق الشهر بهذا الشكل.', neverPresent: 'غياب {days} دون أي بصمة. هل ينقص ملف؟',
        changed: '{change} مقارنة بـ {month}: {reasons}',
        people: { zero: 'لم يجد الفحص شيئاً.', one: 'وجد الفحص ملاحظة على موظف واحد.', two: 'وجد الفحص ملاحظات على موظفَين.', few: 'وجد الفحص ملاحظات على {n} موظفين.', many: 'وجد الفحص ملاحظات على {n} موظفاً.', other: 'وجد الفحص ملاحظات على {n} موظف.' },
    },
    payroll: {
        subtitle: 'تُحسب من الدوام والإجازات والسلف والمكافآت.', closedBy: 'أغلقه', review: 'مراجعة', details: 'التفاصيل', export: 'تصدير (CSV)', toAttendance: 'عرض الدوام',
        openText: 'ما زال مفتوحاً: تتغير المبالغ مع كل تعديل.', closedText: 'مغلق: القسائم نهائية.', order: 'تُغلق الأشهر بالترتيب. التالي هو',
        incomplete: { zero: 'لا توجد أيام ناقصة.', one: 'يوم واحد فيه بصمة واحدة فقط. يُدفع كاملاً ما لم تصحّحه.', two: 'يومان فيهما بصمة واحدة فقط. يُدفعان كاملين ما لم تصحّحهما.', few: '{n} أيام فيها بصمة واحدة فقط. تُدفع كاملة ما لم تصحّحها.', many: '{n} يوماً فيها بصمة واحدة فقط. تُدفع كاملة ما لم تصحّحها.', other: '{n} يوم فيها بصمة واحدة فقط. تُدفع كاملة ما لم تصحّحها.' },
        toFix: { zero: 'لا شيء للتصحيح', one: 'يوم للتصحيح', two: 'يومان للتصحيح', few: '{n} أيام للتصحيح', many: '{n} يوماً للتصحيح', other: '{n} يوم للتصحيح' },
        close: 'إغلاق الشهر', closeTitle: 'إغلاق {month}', closeQuestion: 'سيتمكن الموظفون من رؤية قسائمهم، ولن يمكن تغيير أي شيء في هذا الشهر بعد ذلك.', closed: 'تم إغلاق الشهر.',
        reopen: 'إعادة الفتح', reopenTitle: 'إعادة فتح {month}', reopenText: 'ستُسحب قسائم هذا الشهر وتُحسب من جديد.',
        markPaid: 'تم الدفع', notPaid: 'لم يُدفع بعد', paidOn: 'تاريخ الدفع', paidHint: 'لا يمكن إعادة فتح شهر مدفوع', paidText: 'دُفعت الرواتب في {date}.', paidSaved: 'تم تسجيل دفع رواتب الشهر.', paidRemoved: 'أُلغي تسجيل الدفع.',
    },
    payslip: {
        subtitle: 'قسيمة لكل شهر مغلق.', earnings: 'المستحقات', deductions: 'الحسومات', total: 'المجموع', net: 'صافي الراتب', nothing: 'لا يوجد', empty: 'لا توجد قسائم بعد. تظهر الأولى عند إغلاق الشهر.', download: 'تنزيل PDF',
        lines: {
            basic: 'الراتب الأساسي', allowances: 'البدلات', overtime: 'عمل إضافي', rest_overtime: 'عمل في أيام العطلة', bonus: 'مكافأة', absence: 'غياب', unpaid_leave: 'إجازة غير مدفوعة',
            lateness: 'تأخير وخروج مبكر', unpaid_permission: 'إذن غير مدفوع', deduction: 'حسم', insurance: 'التأمينات', advance: 'قسط سلفة',
        },
    },
    adjustments: {
        new: 'مكافأة أو حسم جديد', edit: 'تعديل', subtitle: 'ما يُضاف إلى الراتب أو يُحسم منه يدوياً.', empty: 'لا يوجد في هذا الشهر.', saved: 'تم الحفظ لـ {name}.', reasonHint: 'يظهر في قسيمة الراتب', by: 'طريقة الحساب', byAmount: 'مبلغ', byTime: 'ساعات عمل', hours: 'عدد الساعات', hoursHint: 'تُحسب من راتب ذلك الشهر', deleteText: 'هل تريد حذف «{reason}» للموظف {name}؟',
    },

    settings: {
        subtitle: 'القواعد التي تُحسب بها الرواتب.', saved: 'تم حفظ الإعدادات.', company: 'الشركة', pay: 'الرواتب', leave: 'الإجازة السنوية', alerts: 'التنبيهات',
        fields: {
            company_name: 'اسم الشركة', currency: 'العملة', first_month: 'أول شهر', days_per_month: 'أيام الشهر', overtime_rate: 'معامل العمل الإضافي', rest_overtime_rate: 'المعامل في أيام العطلة',
            insurance_percent: 'التأمينات (%)', advance_limit: 'أعلى سلفة', carry_over_days: 'الأيام المرحّلة', alert_days: 'التنبيه قبل انتهاء الوثيقة (أيام)',
        },
        hints: {
            company_name: 'يظهر في قسائم الراتب', currency: 'مثل USD', first_month: 'تبدأ الرواتب منه، ويثبت بعد إغلاق أول شهر', days_per_month: 'أجر اليوم = الراتب الأساسي ÷ هذا الرقم', overtime_rate: '1.50 تعني مرة ونصفاً',
            rest_overtime_rate: 'يشمل العطل الرسمية', insurance_percent: 'حصة الموظف من الراتب الأساسي', advance_limit: 'بعدد الرواتب الأساسية', carry_over_days: 'أقصى عدد من الأيام غير المستخدمة ينتقل إلى السنة التالية. 0 = لا شيء', alert_days: 'يظهر بعدها في الصفحة الرئيسية',
        },
    },
};
