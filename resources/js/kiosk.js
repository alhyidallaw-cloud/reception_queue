import QRCode from 'qrcode';
import { api, asciiDigits } from './lib';

/**
 * آيباد الاستقبال بالطول (820×1180): ثلاث خطوات في صفحة واحدة — مشتري أو بائع،
 * جهة المعاملة (بنك ووكيله، أو شركة عقارية وأفراد)، ثم البيانات والصفة والجوال.
 * بعد التسجيل تذكرة الرقم مع رمز QR لمتابعة الدور، ثم تعود لنموذج فارغ.
 * خارج الدوام يظهر الشعار فقط. زر English يبدّل الواجهة واتجاهها.
 */
const T = {
    ar: {
        steps: ['سجّل بياناتك', 'يوصلك الرقم على واتساب', 'توجّه للمكتب عند النداء'],
        waitingNow: 'في الانتظار الآن',
        q1: 'أنت مشتري أو بائع؟',
        buyer: 'مشتري',
        seller: 'بائع',
        q2: 'جهة المعاملة',
        viaBank: 'عن طريق بنك',
        viaBankHint: 'تمويل بنكي',
        viaOther: 'شركة عقارية أو أفراد',
        viaOtherHint: 'بدون تمويل بنكي',
        chooseBank: 'اختر البنك',
        otherBank: 'بنك آخر',
        agent: 'اسم وكيل البنك',
        specify: 'حدد',
        company: 'شركة عقارية',
        individuals: 'أفراد',
        q3: 'بياناتك',
        name: 'اسمك أنت',
        namePh: 'اكتب اسمك الكامل',
        actingAs: 'صفتك',
        self: 'أصالة عن نفسي',
        forCompany: 'وكيل عن شركة',
        forPerson: 'وكيل عن شخص',
        companyName: 'اسم الشركة',
        companyPh: 'اكتب اسم الشركة',
        personName: 'اسم الموكّل',
        personPh: 'اكتب الاسم الكامل للموكّل',
        mobile: 'رقم جوالك',
        mobileHint: 'مثال: 0551234567 · يوصلك رقم الانتظار على واتساب',
        phBad: 'الرقم لازم يبدأ بـ 05',
        phShort: (n) => `باقي ${n} أرقام`,
        phLong: 'الرقم أطول من اللازم',
        left: 'باقي:',
        ready: 'كل شي جاهز، اضغط للتسجيل',
        needType: 'اختر: مشتري أو بائع',
        needVia: 'اختر: عن طريق بنك أو أخرى',
        needBank: 'اختر البنك',
        needAgent: 'اختر وكيل البنك',
        needKind: 'اختر: شركة عقارية أو أفراد',
        needName: 'اكتب اسمك',
        needCompany: 'اكتب اسم الشركة',
        needPerson: 'اكتب اسم الموكّل',
        needMobile: 'اكتب رقم جوالك (10 أرقام يبدأ بـ 05)',
        register: 'تسجيل وأخذ رقم',
        sending: 'جارٍ التسجيل…',
        close: 'إغلاق',
        closed: 'التسجيل متاح في ساعات العمل',
        done: (n) => `تم تسجيلك يا ${n}`,
        existing: 'لديك رقم انتظار اليوم بالفعل',
        yourNumber: 'رقمك',
        ahead: 'قدامك',
        clients: 'عملاء',
        noAhead: 'دورك التالي مباشرة',
        follow: 'تابع دورك من جوالك',
        followA: 'امسح الرمز، أو افتح رسالة الواتساب اللي وصلتك على',
        followB: '. ننبهك لما يبقى قدامك عميل واحد.',
        followTextNoWa: 'امسح الرمز لمتابعة دورك من جوالك.',
        bring: 'جهّز معك:',
        docs: ['الهوية الوطنية', 'صك الملكية', 'خطاب البنك'],
        and: ' و',
        backIn: (n) => `ترجع الشاشة للبداية بعد ${n} ثوانٍ`,
        thanks: 'تم، شكرًا',
    },
    en: {
        steps: ['Enter your details', 'Get your number on WhatsApp', 'Go to the desk when called'],
        waitingNow: 'Waiting now',
        q1: 'Are you a buyer or a seller?',
        buyer: 'Buyer',
        seller: 'Seller',
        q2: 'Transaction through',
        viaBank: 'Through a bank',
        viaBankHint: 'Bank financing',
        viaOther: 'Real-estate company or individuals',
        viaOtherHint: 'No bank financing',
        chooseBank: 'Choose your bank',
        otherBank: 'Other bank',
        agent: 'Bank agent',
        specify: 'Specify',
        company: 'Real-estate company',
        individuals: 'Individuals',
        q3: 'Your details',
        name: 'Your name',
        namePh: 'Your full name',
        actingAs: 'You are registering',
        self: 'For myself',
        forCompany: 'For a company',
        forPerson: 'For a person',
        companyName: 'Company name',
        companyPh: 'Enter the company name',
        personName: 'Principal’s name',
        personPh: 'Full name of the person you represent',
        mobile: 'Your mobile',
        mobileHint: 'e.g. 0551234567 · your queue number is sent on WhatsApp',
        phBad: 'The number must start with 05',
        phShort: (n) => `${n} more digits`,
        phLong: 'The number is too long',
        left: 'Missing:',
        ready: 'All set, tap to register',
        needType: 'choose buyer or seller',
        needVia: 'choose bank or other',
        needBank: 'choose your bank',
        needAgent: 'choose the bank agent',
        needKind: 'choose company or individuals',
        needName: 'enter your name',
        needCompany: 'enter the company name',
        needPerson: 'enter the principal’s name',
        needMobile: 'enter your mobile (10 digits starting with 05)',
        register: 'Register & get a number',
        sending: 'Registering…',
        close: 'Close',
        closed: 'Registration is available during working hours',
        done: (n) => `You are registered, ${n}`,
        existing: 'You already have a number today',
        yourNumber: 'Your number',
        ahead: 'Ahead of you',
        clients: 'clients',
        noAhead: 'You are next',
        follow: 'Follow your turn on your phone',
        followA: 'Scan the code, or open the WhatsApp message we sent to',
        followB: '. We will alert you when one client is ahead of you.',
        followTextNoWa: 'Scan the code to follow your turn on your phone.',
        bring: 'Please bring:',
        docs: ['National ID', 'Title deed', 'Bank letter'],
        and: ', ',
        backIn: (n) => `Screen resets in ${n} seconds`,
        thanks: 'Done, thank you',
    },
};

const empty = () => ({
    name: '', mobile: '', customer_type: '', via: '', bank_id: '', agent_id: '', via_detail: '', acting_as: 'self', acting_for: '',
});

export default (config) => ({
    lang: 'ar',
    step: 'form',
    form: empty(),
    errors: {},
    error: '',
    result: null,
    qr: '',
    countdown: 0,
    timer: null,
    idleTimer: null,
    banksOpen: false,
    status: config.status,

    init() {
        ['pointerdown', 'keydown'].forEach((evt) => window.addEventListener(evt, () => this.bumpIdle(), { passive: true }));
        setInterval(() => this.refreshStatus(), 20000);
        // تحديث الصفحة دوريًا وهي فارغة لتظهر تعديلات الإدارة (البنوك...)
        setInterval(() => {
            if (this.step === 'form' && !this.form.name && !this.form.mobile) window.location.reload();
        }, 30 * 60 * 1000);
        this.$watch('lang', (l) => {
            document.documentElement.lang = l;
            document.documentElement.dir = l === 'ar' ? 'rtl' : 'ltr';
            document.querySelectorAll('[data-clock]').forEach((el) => (el.dataset.clockLang = l));
            window.dispatchEvent(new Event('clock:tick'));
        });

        // التصميم طولي: لو الجهاز بالعرض نلفّ الواجهة لتبقى عمودية ومعتدلة في أي اتجاه
        this.fitOrientation();
        ['resize', 'orientationchange'].forEach((e) => window.addEventListener(e, () => this.fitOrientation()));
    },

    /** يبقي الآيباد عموديًا دائمًا بلفّ الواجهة حسب زاوية الجهاز الفعلية */
    fitOrientation() {
        const el = this.$root;
        const landscape = window.innerWidth >= window.innerHeight;
        const angle = screen.orientation && typeof screen.orientation.angle === 'number'
            ? screen.orientation.angle
            : ((window.orientation || 0) + 360) % 360;
        // الوضع عمودي أصلًا: بلا لفّ. بالعرض: نلفّ للجهة التي تجعلها معتدلة
        const rot = landscape ? (angle === 90 ? -90 : 90) : 0;

        if (rot === 0) {
            el.style.cssText = '';
            return;
        }
        Object.assign(el.style, {
            position: 'fixed',
            top: '50%',
            left: '50%',
            width: window.innerHeight + 'px',
            height: window.innerWidth + 'px',
            transformOrigin: 'center',
            transform: `translate(-50%, -50%) rotate(${rot}deg)`,
        });
    },

    t(key, ...args) {
        const v = T[this.lang][key] ?? T.ar[key] ?? key;
        return typeof v === 'function' ? v(...args) : v;
    },

    toggleLang() {
        this.lang = this.lang === 'ar' ? 'en' : 'ar';
    },

    /** «البنك الأهلي السعودي» → «الأهلي السعودي» للخانة الصغيرة */
    shortName(name) {
        return name.replace(/^(البنك|بنك|مصرف)\s+/u, '');
    },

    mark(name) {
        return this.shortName(name).replace(/^ال/u, '').charAt(0);
    },

    get featuredIds() {
        return config.featured.map((b) => String(b.id));
    },

    /** البنوك الأربعة + «بنك آخر» (أو البنك المختار من القائمة مكانه) */
    get bankTiles() {
        const tiles = config.featured.map((b) => ({ ...b, more: false }));
        const rest = config.banks.filter((b) => !this.featuredIds.includes(String(b.id)));
        if (rest.length) {
            const picked = rest.find((b) => String(b.id) === String(this.form.bank_id));
            tiles.push(picked ? { ...picked, more: true } : { id: 'more', name: this.t('otherBank'), more: true, plus: true });
        }
        return tiles;
    },

    get otherBanks() {
        return config.banks.filter((b) => !this.featuredIds.includes(String(b.id)));
    },

    get bankAgents() {
        return (config.agents || {})[this.form.bank_id] || [];
    },

    /** الأرقام كما كتبها العميل بصيغة 05XXXXXXXX (يقبل الأرقام العربية و966) */
    get phone() {
        let d = asciiDigits(this.form.mobile).replace(/\D/g, '');
        if (d.startsWith('00966')) d = '0' + d.slice(5);
        else if (d.startsWith('966')) d = '0' + d.slice(3);
        if (d.length === 9 && d.startsWith('5')) d = '0' + d;
        return d;
    },

    get phoneState() {
        const d = this.phone;
        if (!d) return 'empty';
        if (d.length >= 2 && !d.startsWith('05')) return 'bad';
        if (d.length < 10) return 'short';
        return d.length > 10 ? 'long' : 'ok';
    },

    get phoneMsg() {
        const d = this.phone;
        return {
            empty: '',
            bad: this.t('phBad'),
            short: this.t('phShort', 10 - d.length),
            long: this.t('phLong'),
            ok: '✓ ' + `${d.slice(0, 3)} ${d.slice(3, 6)} ${d.slice(6)}`,
        }[this.phoneState];
    },

    get step1Done() {
        return !!this.form.customer_type;
    },

    get step2Done() {
        if (this.form.via === 'bank') return !!this.form.bank_id && (!this.bankAgents.length || !!this.form.agent_id);
        return this.form.via === 'other' && !!this.form.via_detail;
    },

    get step3Done() {
        return this.form.name.trim().length > 1
            && (this.form.acting_as === 'self' || this.form.acting_for.trim().length > 1)
            && this.phoneState === 'ok';
    },

    /** أول شيء ناقص بالترتيب، ويظهر فوق زر التسجيل */
    get missing() {
        const f = this.form;
        if (!f.customer_type) return this.t('needType');
        if (!f.via) return this.t('needVia');
        if (!this.step2Done) {
            if (f.via === 'other') return this.t('needKind');
            return f.bank_id ? this.t('needAgent') : this.t('needBank');
        }
        if (f.name.trim().length < 2) return this.t('needName');
        if (f.acting_as !== 'self' && f.acting_for.trim().length < 2) return this.t(f.acting_as === 'company' ? 'needCompany' : 'needPerson');
        if (this.phoneState !== 'ok') return this.t('needMobile');
        return '';
    },

    get ready() {
        return this.status.open && !this.missing;
    },

    pick(field, value) {
        this.form[field] = value;
        delete this.errors[field];
    },

    setVia(v) {
        this.form.via = v;
        if (v === 'other') {
            this.form.bank_id = '';
            this.form.agent_id = '';
        } else {
            this.form.via_detail = '';
        }
        delete this.errors.via;
    },

    pickBank(id) {
        if (String(id) !== String(this.form.bank_id)) this.form.agent_id = '';
        this.form.bank_id = String(id);
        this.banksOpen = false;
        delete this.errors.bank_id;
    },

    tapTile(b) {
        if (b.more) this.banksOpen = true;
        else this.pickBank(b.id);
    },

    setActing(v) {
        this.form.acting_as = v;
        if (v === 'self') this.form.acting_for = '';
        delete this.errors.acting_for;
    },

    async refreshStatus() {
        try {
            this.status = await api(config.stateUrl);
        } catch (e) {
            /* يبقى آخر رقم معروض */
        }
    },

    async submit() {
        if (this.step === 'sending' || !this.ready) return;
        this.errors = {};
        this.error = '';
        this.step = 'sending';
        try {
            const body = { ...this.form, mobile: this.phone };
            if (body.acting_as === 'self') delete body.acting_for;
            this.result = await api(config.registerUrl, { method: 'POST', body });
            this.qr = await QRCode.toString(this.result.track_url, { type: 'svg', margin: 0, color: { dark: '#1F261F', light: '#00000000' } }).catch(() => '');
            this.step = 'ticket';
            this.startCountdown();
            this.refreshStatus();
        } catch (e) {
            this.step = 'form';
            this.errors = Object.fromEntries(Object.entries(e.errors || {}).map(([k, v]) => [k, v[0]]));
            this.error = Object.values(this.errors)[0] || e.message;
        }
    },

    get docs() {
        const docs = this.t('docs');
        return this.result?.via_kind === 'bank' ? docs : docs.slice(0, 2);
    },

    startCountdown() {
        this.countdown = config.resetSeconds;
        clearInterval(this.timer);
        this.timer = setInterval(() => {
            this.countdown--;
            if (this.countdown <= 0) this.reset();
        }, 1000);
    },

    bumpIdle() {
        clearTimeout(this.idleTimer);
        // نموذج متروك نصف ممتلئ يُمسح بعد دقيقتين، وتعود الواجهة للعربي
        this.idleTimer = setTimeout(() => {
            if (this.step === 'form' && (this.form.name || this.form.mobile || this.form.customer_type || this.lang !== 'ar')) this.reset();
        }, 120000);
    },

    reset() {
        clearInterval(this.timer);
        this.form = empty();
        this.errors = {};
        this.error = '';
        this.result = null;
        this.qr = '';
        this.banksOpen = false;
        this.step = 'form';
        this.lang = 'ar';
        document.querySelectorAll('[data-kiosk-input]').forEach((el) => (el.value = ''));
        window.scrollTo({ top: 0 });
    },
});
