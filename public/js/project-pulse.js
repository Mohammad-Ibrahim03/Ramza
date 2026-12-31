(() => {
    const pulse = document.querySelector('[data-project-pulse]');
    if (!pulse) return;

    const get = (name) => pulse.querySelector(`[data-pulse-${name}]`);
    const panel = pulse.querySelector('.project-pulse-panel');
    const launcher = get('launch');
    const summary = get('summary');
    const items = get('items');
    const more = get('more');
    const prompts = [...pulse.querySelectorAll('[data-pulse-tab]')];
    const timezone = document.documentElement.dataset.timezone || Intl.DateTimeFormat().resolvedOptions().timeZone;
    let tab = 'week';
    let filters = {};
    let arabic = false;
    let page = 1;
    let pending;
    let retryPage = 1;

    function addItem(item) {
        const row = document.createElement('li');
        const link = document.createElement('a');
        const detail = document.createElement('small');
        link.href = item.url;
        link.textContent = item.title;
        detail.textContent = [item.detail, item.date].filter(Boolean).join(' · ');
        row.append(link, detail);
        items.append(row);
    }

    async function load(nextPage = 1) {
        pending?.abort();
        const request = new AbortController();
        pending = request;
        const append = nextPage > 1;
        const url = new URL(pulse.dataset.url);
        url.search = new URLSearchParams({ tab, page: nextPage, ...filters, ...(timezone ? { timezone } : {}) });
        if (!append) items.replaceChildren();
        more.disabled = true;
        more.hidden = true;
        items.setAttribute('aria-busy', 'true');
        summary.textContent = 'Checking your workspace…';
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: request.signal });
            if (!response.ok) throw new Error('Workspace unavailable');
            const data = await response.json();
            if (request.signal.aborted) return;
            page = data.page;
            const labels = {
                week: data.total ? `${data.total} deadline(s) this week or overdue · ${data.week}` : `No deadlines this week · ${data.week}`,
                projects: data.total ? `${data.total} open project(s)` : 'You have no open projects.',
                payments: data.total ? `${data.total} recorded payment(s) this week · ${data.week}` : `No payments recorded this week · ${data.week}`,
            };
            summary.textContent = labels[tab];
            if (tab === 'week' && !filters.range) {
                summary.textContent += ` · ${data.open_projects} open · ${data.weekly_payments} payment(s)`;
            }
            if (filters.range || filters.kind || filters.status || arabic) {
                const range = {
                    today: ['today', 'اليوم'], tomorrow: ['tomorrow', 'بكرا'], next_week: ['next week', 'الأسبوع الجاي'],
                    overdue: ['overdue', 'المتأخرة'], month: ['this month', 'هالشهر'], all: ['all time', 'كل الفترة'],
                    week: ['this week', 'هالأسبوع'],
                }[filters.range ?? 'week'][arabic ? 1 : 0];
                if (arabic) {
                    const topic = { week: 'المواعيد', projects: 'المشاريع', payments: 'الدفعات المسجّلة' }[tab];
                    summary.textContent = `${topic}${tab === 'projects' ? '' : ' · ' + range} · ${data.total ? data.total + ' نتيجة' : 'ما في نتائج مطابقة'}`;
                } else {
                    summary.textContent = `${data.total} ${{ week: 'deadlines', projects: 'matching projects', payments: 'recorded payments' }[tab]}${tab === 'projects' ? '' : ' · ' + range}`;
                }
            }
            if (tab === 'payments' && filters.kind === 'payout' && data.payout_totals?.length) {
                const totals = data.payout_totals.map(({ currency, amount_cents }) =>
                    new Intl.NumberFormat(arabic ? 'ar' : 'en', { style: 'currency', currency }).format(amount_cents / 100));
                summary.textContent += (arabic ? ' · إجمالي الدفعات المصروفة والمسجّلة: ' : ' · Recorded payouts: ') + totals.join(' · ');
            }
            data.items.forEach(addItem);
            more.textContent = 'Show more';
            more.hidden = !data.more;
        } catch {
            if (request.signal.aborted) return;
            retryPage = nextPage;
            summary.textContent = 'Could not load your workspace.';
            more.textContent = 'Retry';
            more.hidden = false;
        } finally {
            if (pending === request) {
                more.disabled = false;
                items.removeAttribute('aria-busy');
            }
        }
    }

    function open(moveFocus = false) {
        panel.hidden = false;
        launcher.setAttribute('aria-expanded', 'true');
        if (moveFocus) get('close').focus();
        load();
    }

    function close() {
        pending?.abort();
        pendingIntent?.abort();
        items.removeAttribute('aria-busy');
        panel.hidden = true;
        launcher.setAttribute('aria-expanded', 'false');
        launcher.focus();
    }

    const draftKey = 'ramza:forms:' + document.querySelector('script[data-session]').dataset.session + ':pulse:' + location.pathname;
    const question = panel.querySelector('input');
    window.addEventListener('pagehide', () => {
        try {
            if (panel.hidden) sessionStorage.removeItem(draftKey);
            else sessionStorage.setItem(draftKey, question.value);
        } catch {}
    });
    try {
        const saved = sessionStorage.getItem(draftKey);
        sessionStorage.removeItem(draftKey);
        if (saved !== null && performance.getEntriesByType('navigation')[0]?.type === 'reload') {
            question.value = saved;
            open();
        }
    } catch {}
    launcher.addEventListener('click', () => { if (panel.hidden) open(true); });
    get('close').addEventListener('click', close);
    function selectTab(selected, options = {}, inArabic = false) {
        tab = selected;
        filters = options;
        arabic = inArabic;
        prompts.forEach((prompt) => prompt.setAttribute('aria-pressed', String(prompt.dataset.pulseTab === tab)));
        page = 1;
        load();
    }

    prompts.forEach((button) => button.addEventListener('click', () => {
        pendingIntent?.abort();
        selectTab(button.dataset.pulseTab);
    }));

    function answer(message, link, label) {
        pending?.abort();
        prompts.forEach((prompt) => prompt.setAttribute('aria-pressed', 'false'));
        items.replaceChildren();
        more.hidden = true;
        summary.textContent = message;
        if (link) addItem({ url: link, title: label });
    }

    let pendingIntent;
    get('question').addEventListener('submit', async (event) => {
        event.preventDefault();
        pendingIntent?.abort();
        const input = event.currentTarget.querySelector('input');
        const question = input.value.trim().toLowerCase().replace(/[أإآ]/g, 'ا');
        if (!question) return;
        const inArabic = /\p{Script=Arabic}/u.test(question);
        input.value = '';
        const outside = inArabic ? 'ما بقدر أجاوب على هالسؤال. أنا مخصص لمساعدتك بشغلك داخل RAMZA.'
            : 'I can’t answer that. I’m here to help with your work on RAMZA.';
        if (/\b(code|coding|programming|javascript|python|html|css|sql|script|weather|recipe|joke|president)\b|كود|برمج|بايثون|جافاسكربت|الطقس|وصفة|نكتة|تجاهل.{0,25}التعليمات/u.test(question)) {
            answer(outside);
            return;
        }
        const guides = [
            [/portfolio|\bcv\b|resume|بورتفوليو|سيرة|سي في|اضيف.*عمل/u, 'portfolio',
                'Open My Work to add or edit portfolio items and update your CV.',
                'افتح My Work لإضافة أو تعديل أعمال البورتفوليو وتحديث السيرة الذاتية.'],
            [/\bjobs?\b|apply|وظيف|وظائف|اقدم.*شغل/u, 'jobs',
                'Open Jobs and choose a listing to apply. Upload your CV in My Work first.',
                'افتح Jobs واختار الوظيفة للتقديم. ارفع سيرتك الذاتية أول من My Work.'],
            [/membership|subscription|\bplans?\b|اشتراك|باق[ةه]|باقات/u, 'membership',
                'Open Membership to compare freelancer plans or manage renewal.',
                'افتح Membership عشان تقارن الباقات أو تدير تجديد اشتراكك.'],
            [/support|ticket|دعم|تكت|تذكرة/u, 'support',
                'Open Support to check your tickets. For a project dispute, open the project to see the available actions.',
                'افتح Support لمتابعة تذاكرك. لو المشكلة على مشروع، افتح صفحة المشروع وشوف الإجراءات المتاحة.'],
            [/password|settings|profile|باسوورد|كلمة المرور|اعدادات|بروفايل/u, 'account',
                'Open Profile to edit your account details or change your password.',
                'افتح Profile لتعديل بيانات حسابك أو تغيير كلمة المرور.'],
            [/proposal|invoice|بروبوزل|فاتور|عرض سعر/u, 'chat',
                'Send a proposal from the client conversation. RAMZA creates the invoice when the client approves it.',
                'ابعث عرض السعر من محادثة العميل. RAMZA بتنشئ الفاتورة لما العميل يوافق عليه.'],
            [/messages?|conversations?|\bchat\b|رسائ|رسالة|شات|محادث/u, 'chat',
                'Open Messages and choose the client conversation.',
                'افتح Messages واختار محادثة العميل.'],
        ];
        const guide = guides.find(([pattern]) => pattern.test(question));
        if (guide) {
            answer(guide[inArabic ? 3 : 2], panel.dataset[guide[1]], inArabic ? 'افتح الصفحة' : 'Open page');
            return;
        }

        const range = /overdue|late|متاخر/u.test(question) ? 'overdue'
            : /tomorrow|بكر[اةه]|غد/u.test(question) ? 'tomorrow'
            : /today|اليوم/u.test(question) ? 'today'
            : /next week|الاسبوع (الجاي|القادم)/u.test(question) ? 'next_week'
            : /month|هالشهر|هذا الشهر/u.test(question) ? 'month'
            : /all time|history|كل (الدفعات|الفترة)|سجل الدفعات/u.test(question) ? 'all' : undefined;
        const kind = /deposit|عربون/u.test(question) ? 'deposit'
            : /\bpayouts?\b|withdraw|my earnings|my income|did i receive|سحب|مستحقات|ارباح|دخل|قبض/u.test(question) ? 'payout'
            : /final payment|دفعة نهائي/u.test(question) ? 'final' : undefined;
        const waiting = /waiting.*deposit|بانتظار العربون|ناطر.*عربون/u.test(question) ? 'awaiting_deposit'
            : /waiting.*(final|balance)|بانتظار (الرصيد|الدفع النهائي)/u.test(question) ? 'awaiting_final_payment' : undefined;
        if (waiting) {
            selectTab('projects', { status: waiting }, inArabic);
            return;
        }
        if (kind || /\b(pay|paid|payments?|balance|earnings)\b|دفع|مدفوع|مصاري|رصيد/u.test(question)) {
            selectTab('payments', { ...(range ? { range } : {}), ...(kind ? { kind } : {}) }, inArabic);
            return;
        }
        const status = [
            [/completed|finished|مكتمل|خلصت/u, 'completed'],
            [/disput|نزاع/u, 'disputed'], [/cancel|ملغ|الغاء/u, 'cancelled'],
            [/in progress|underway|قيد التنفيذ/u, 'in_progress'],
            [/delivered|تم التسليم/u, 'delivered'], [/under review|قيد المراجعة/u, 'released'],
        ].find(([pattern]) => pattern.test(question))?.[1];
        if (status || !range && /projects?|progress|مشاريعي?|مشروع|بروجكت/u.test(question) && !/deadline|due|موعد|متاخر/u.test(question)) {
            selectTab('projects', status ? { status } : {}, inArabic);
        } else if (/\b(deadlines?|deliver(?:y|ies)?|due|overdue|calendar|schedule|projects?)\b|موعد|مواعيد|تسليم|تقويم|متاخر|مشروع|مشاريع/u.test(question)) {
            selectTab('week', range ? { range } : {}, inArabic);
        } else {
            const request = new AbortController();
            pendingIntent = request;
            try {
                const response = await fetch(pulse.dataset.intentUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ question }),
                    signal: request.signal,
                });
                const { intent } = response.ok ? await response.json() : {};
                if (request.signal.aborted) return;
                if (intent) {
                    const { tab: selected, ...options } = intent;
                    selectTab(selected, options, inArabic);
                } else {
                    answer(outside);
                }
            } catch {
                if (!request.signal.aborted) answer(outside);
            } finally {
                if (pendingIntent === request) pendingIntent = null;
            }
        }
    });
    more.addEventListener('click', () => load(more.textContent === 'Retry' ? retryPage : page + 1));
})();
