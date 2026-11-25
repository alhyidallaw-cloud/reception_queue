import { api } from './lib';

const PRAYER_NAMES = { fajr: 'الفجر', sunrise: 'الشروق', dhuhr: 'الظهر', asr: 'العصر', maghrib: 'المغرب', isha: 'العشاء' };
// بعد دخول وقت الصلاة تبقى خانتها خضراء «حان الآن» هذه المدة
const PRAYER_NOW_MS = 15 * 60 * 1000;

const LETTER_NAMES = {
    A: 'إيه', B: 'بي', C: 'سي', D: 'دي', E: 'إي', F: 'إف', G: 'جي', H: 'إتش', I: 'آي', J: 'جيه', K: 'كيه', L: 'إل', M: 'إم',
    N: 'إن', O: 'أو', P: 'بي', Q: 'كيو', R: 'آر', S: 'إس', T: 'تي', U: 'يو', V: 'في', W: 'دبليو', X: 'إكس', Y: 'واي', Z: 'زد',
};

/**
 * شاشة العرض (الشاشة 02) بثلاث حالات:
 * - idle: ترحيب بالشعار وخطوات الخدمة بدون جدول. عند التشغيل، وخارج الدوام،
 *   وبعد دقائق بدون نداء إذا لم يكن أحد في الانتظار.
 * - alert: نداء جديد أو إعادة نداء — جرس ونطق، الرقم يومض ويتوهج لعدة ثوانٍ.
 * - active: الرقم الحالي يمين وجدول النداءات السابقة يسار.
 * تعيد التحميل إذا غيّرت الإدارة الإعدادات.
 */
export default (config) => ({
    data: null,
    view: 'idle',
    offline: false,
    soundReady: false,
    lastId: null,
    audio: null,
    offset: 0,
    zoomKey: 0,
    alertUntil: 0,
    now: Date.now(),
    tickerKey: '',

    init() {
        this.poll();
        setInterval(() => this.poll(), config.pollMs);
        setInterval(() => {
            this.now = Date.now() + this.offset;
            this.updateView();
        }, 1000);
        this.soundReady = false;
    },

    get current() {
        return this.data?.current ?? null;
    },

    get recent() {
        return this.data?.recent ?? [];
    },

    get waiting() {
        return this.data?.waiting ?? { total: 0, buyer: 0, seller: 0, minutes: 0 };
    },

    get offices() {
        return this.data?.offices ?? [];
    },

    get ticker() {
        return this.data?.ticker ?? [];
    },

    get prayerCity() {
        return this.data?.prayers?.city ?? '';
    },

    /** خانات الصلاة الست مع حالة كل خانة: now (حان الآن) | next (القادمة) | '' */
    get prayers() {
        const pr = this.data?.prayers;
        if (!pr) return [];
        const now = this.now;
        const list = pr.times.map((p) => ({ ...p, ms: new Date(p.at).getTime(), state: '', left: '' }));
        const prayers = list.filter((p) => p.key !== 'sunrise');
        const current = prayers.find((p) => now >= p.ms && now < p.ms + PRAYER_NOW_MS);
        if (current) current.state = 'now';
        let next = prayers.find((p) => p.ms > now);
        let nextMs = next?.ms;
        // بعد العشاء: القادمة فجر الغد في خانة الفجر
        if (!next) {
            next = prayers[0];
            nextMs = new Date(pr.next_fajr).getTime();
        }
        if (next && next !== current) {
            next.state = 'next';
            next.left = this.timeLeft(nextMs - now);
        }
        return list.map((p) => ({ ...p, name: PRAYER_NAMES[p.key], ...this.clock12(p.at) }));
    },

    /** «بعد 1 س 20 د» */
    timeLeft(ms) {
        const mins = Math.max(0, Math.ceil(ms / 60000));
        if (mins < 1) return 'بعد أقل من دقيقة';
        const h = Math.floor(mins / 60);
        const m = mins % 60;
        return 'بعد ' + [h ? `${h} س` : '', m ? `${m} د` : ''].filter(Boolean).join(' ');
    },

    /** الوقت بنظام 12 ساعة مع «ص/م» بتوقيت الشركة */
    clock12(iso) {
        const parts = new Intl.DateTimeFormat('en-GB', {
            hour: 'numeric',
            minute: '2-digit',
            hourCycle: 'h23',
            timeZone: document.querySelector('meta[name="app-tz"]')?.content || undefined,
        }).formatToParts(new Date(iso));
        const hour = parseInt(parts.find((x) => x.type === 'hour').value, 10);
        const minute = parts.find((x) => x.type === 'minute').value;
        return { time: `${hour % 12 || 12}:${minute}`, suffix: hour < 12 ? 'ص' : 'م' };
    },

    get needsTap() {
        return !this.soundReady && (this.data?.sound || this.data?.voice);
    },

    enableSound() {
        try {
            this.audio = this.audio || new (window.AudioContext || window.webkitAudioContext)();
            this.audio.resume();
        } catch (e) {}
        if ('speechSynthesis' in window) window.speechSynthesis.speak(new SpeechSynthesisUtterance(''));
        this.soundReady = true;
    },

    async poll() {
        try {
            const data = await api(config.feedUrl);
            this.offline = false;
            if (data.version !== config.version) {
                window.location.reload();
                return;
            }
            this.offset = new Date(data.server_time).getTime() - Date.now();
            const incoming = data.current;
            const firstLoad = this.lastId === null;
            const isNew = incoming && incoming.id !== this.lastId;
            this.data = data;
            const key = (data.ticker || []).join('|');
            if (key !== this.tickerKey) this.tickerKey = key;
            if (incoming) this.lastId = incoming.id;
            else if (firstLoad) this.lastId = 0;
            if (isNew && !firstLoad) this.announce(incoming);
            else this.updateView();
        } catch (e) {
            this.offline = true;
        }
    },

    /** idle | alert | active (أو offices في وضع لوحة المكاتب) */
    updateView() {
        if (!this.data) return;
        const call = this.current;
        const age = call ? (Date.now() + this.offset - new Date(call.at).getTime()) / 1000 : Infinity;
        const quiet = age > (this.data.idle_minutes || 10) * 60 && this.waiting.total === 0;
        if (!this.data.open || !call || quiet) {
            this.view = 'idle';
        } else if (this.data.mode === 'offices') {
            this.view = 'offices';
        } else {
            this.view = Date.now() < this.alertUntil ? 'alert' : 'active';
        }
    },

    get showTable() {
        return this.view === 'alert' || this.view === 'active';
    },

    announce(call) {
        // نداء جديد أثناء التنبيه يبدأ العد من جديد
        this.alertUntil = Date.now() + (this.data?.alert_seconds || 10) * 1000;
        this.updateView();
        this.zoomKey++;
        if (this.data?.sound) this.chime();
        if (this.data?.voice) setTimeout(() => this.speak(call), this.data?.sound ? 2100 : 0);
    },

    chime() {
        try {
            this.audio = this.audio || new (window.AudioContext || window.webkitAudioContext)();
            const ctx = this.audio;
            const volume = (this.data?.volume ?? 80) / 100;
            if (volume <= 0) return;
            // جرس من ثلاث نغمات نازلة (صول - مي - دو)
            [[783.99, 0], [659.25, 0.42], [523.25, 0.84]].forEach(([freq, delay]) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.value = freq;
                const t = ctx.currentTime + delay;
                gain.gain.setValueAtTime(0.0001, t);
                gain.gain.exponentialRampToValueAtTime(Math.max(0.0002, 0.6 * volume), t + 0.03);
                gain.gain.exponentialRampToValueAtTime(0.0001, t + 1.4);
                osc.connect(gain).connect(ctx.destination);
                osc.start(t);
                osc.stop(t + 1.5);
            });
        } catch (e) {}
    },

    /** «M-014» تُنطق «إم 14» */
    spokenTicket(ticket) {
        const match = /^([A-Za-z]*)-?(\d+)$/.exec(ticket) || [];
        const letters = (match[1] || '').toUpperCase().split('').map((l) => LETTER_NAMES[l] || l).join(' ');
        const number = match[2] ? parseInt(match[2], 10) : ticket;
        return `${letters} ${number}`;
    },

    speak(call) {
        if (!('speechSynthesis' in window)) return;
        const tickets = (call.tickets || []).map((t) => this.spokenTicket(t));
        const text = tickets.length > 1
            ? `الأرقام ${tickets.join(' و ')}، تفضلوا إلى مكتب ${call.desk}`
            : `الرقم ${tickets[0]}، تفضل إلى مكتب ${call.desk}`;
        const voice = window.speechSynthesis.getVoices().find((v) => v.lang?.startsWith('ar'));
        window.speechSynthesis.cancel();
        // نطق أبطأ يتكرر مرتين
        for (let i = 0; i < 2; i++) {
            const u = new SpeechSynthesisUtterance(text);
            u.volume = Math.min(1, (this.data?.volume ?? 80) / 100);
            u.lang = 'ar-SA';
            u.rate = 0.75;
            if (voice) u.voice = voice;
            window.speechSynthesis.speak(u);
        }
    },

    timeOf(iso) {
        return new Intl.DateTimeFormat('en-GB', {
            hour: '2-digit',
            minute: '2-digit',
            hour12: true,
            timeZone: document.querySelector('meta[name="app-tz"]')?.content || undefined,
        })
            .format(new Date(iso))
            .replace(/\s?[ap]m/i, '');
    },
});
