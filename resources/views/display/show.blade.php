@extends('layouts.base')
@section('title', __('شاشة العرض'))
@section('body_class', 'antialiased overflow-hidden bg-[#141914]')

@push('head')
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="{{ route('display.manifest', $token) }}">
    <style>
        /* لوحة بمقاس 1920×1080 تُكبَّر وتُصغَّر لتملأ أي شاشة بنفس النسب */
        .stage { width: 1920px; height: 1080px; position: absolute; top: 50%; left: 50%; transform-origin: center; color: var(--color-ivory); }
        .num { font-family: var(--font-num); font-weight: 600; direction: ltr; unicode-bidi: isolate; letter-spacing: 0.035em; font-variant-numeric: tabular-nums; }
        /* نداء جديد: الرقم يومض 3 مرات ثم يثبت، والإطار يتوهج ذهبيًا */
        .blink { animation: blink 520ms ease-in-out 3 both; }
        @keyframes blink { 0%, 100% { opacity: 1; } 50% { opacity: .15; } }
        .call-frame { transition: border-color 600ms, box-shadow 600ms, background-color 600ms; }
        .call-frame.alerting { border-color: rgb(187 152 96 / .95); background-color: rgb(187 152 96 / .06); animation: frameGlow 2s ease-in-out infinite; }
        @keyframes frameGlow {
            0%, 100% { box-shadow: 0 0 0 6px rgb(187 152 96 / .14), 0 0 60px 4px rgb(187 152 96 / .22), inset 0 0 70px rgb(187 152 96 / .12); }
            50% { box-shadow: 0 0 0 10px rgb(187 152 96 / .2), 0 0 90px 10px rgb(187 152 96 / .32), inset 0 0 90px rgb(187 152 96 / .18); }
        }
        .ticker { overflow: hidden; direction: ltr; white-space: nowrap; }
        .ticker .track { display: inline-block; padding-left: 100%; animation: tick var(--dur, 40s) linear infinite; direction: rtl; }
        @keyframes tick { from { transform: translateX(-100%); } to { transform: translateX(0); } }
        .fade { animation: fade 700ms ease both; }
        @keyframes fade { from { opacity: 0; } to { opacity: 1; } }
        /* شريط أوقات الصلاة في الرأس: 6 خانات × 112px بفاصل 8px (≈ 850px مع العنوان) */
        .pr-cell { width: 112px; height: 100px; border-radius: 14px; border: 1.5px solid rgb(255 255 255 / .07); background: rgb(0 0 0 / .2);
                   display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 3px; transition: background-color 600ms, border-color 600ms; }
        .pr-name { font-size: 20px; line-height: 1.1; color: #d6cfc0; }
        .pr-time { font-family: var(--font-num); font-weight: 600; font-size: 28px; line-height: 1; color: var(--color-ivory); direction: ltr; unicode-bidi: isolate; font-variant-numeric: tabular-nums; }
        .pr-time small { font-family: var(--font-display); font-size: 14px; font-weight: 500; color: var(--color-gold); margin-inline-start: 3px; }
        .pr-sub { font-size: 14px; line-height: 1.1; font-weight: 600; white-space: nowrap; }
        .pr-cell.is-sunrise { opacity: .55; }
        .pr-cell.is-next { border-color: rgb(187 152 96 / .85); background: rgb(187 152 96 / .14); }
        .pr-cell.is-next .pr-name { color: var(--color-gold); font-weight: 700; }
        .pr-cell.is-next .pr-sub { color: var(--color-gold); }
        .pr-cell.is-now { border-color: #4aa760; background: rgb(74 167 96 / .16); }
        .pr-cell.is-now .pr-name, .pr-cell.is-now .pr-sub { color: #8fdca2; font-weight: 700; }
        .ready-dot { box-shadow: 0 0 0 6px rgb(74 167 96 / .22); animation: ready 2.4s ease-in-out infinite; }
        @keyframes ready { 50% { box-shadow: 0 0 0 10px rgb(74 167 96 / .08); } }
    </style>
@endpush

@push('head')
    {{-- نداء بصوت بشري مسجّل (يوسف) بدل نطق الجهاز: مقاطع في public/sounds/yousef تُركّب حسب الرقم والمكتب.
         إذا تعذّر تحميل المقاطع لأي سبب يرجع النداء تلقائيًا لنطق الجهاز القديم. --}}
    <script>
    window.voicePack = function (obj) {
        try {
            const BASE = @js(asset('sounds/yousef')) + '/';
            const PREFIX = { [@js(mb_strtoupper((string) setting('ticket_prefix_buyer', 'M')))]: 'type_buyer', [@js(mb_strtoupper((string) setting('ticket_prefix_seller', 'S')))]: 'type_seller' };
            const raw = {};
            const decoded = {};
            const names = ['phrase_customer', 'phrase_customers', 'phrase_go_to_desk', 'type_buyer', 'type_seller', 'and'];
            for (let i = 1; i <= 19; i++) names.push('num_' + i);
            for (let i = 20; i <= 90; i += 10) names.push('num_' + i);
            for (let i = 100; i <= 900; i += 100) names.push('num_' + i);
            names.forEach((n) => { raw[n] = fetch(BASE + n + '.wav').then((r) => { if (!r.ok) throw new Error(n); return r.arrayBuffer(); }); raw[n].catch(() => {}); });

            const numberClips = (n) => {
                if (!Number.isInteger(n) || n < 1 || n > 999) return null;
                const out = [];
                const h = Math.floor(n / 100) * 100, rest = n % 100;
                if (h) out.push('num_' + h);
                if (rest) {
                    if (h) out.push('and');
                    if (rest < 20) out.push('num_' + rest);
                    else { const u = rest % 10, t = rest - u; if (u) out.push('num_' + u, 'and'); out.push('num_' + t); }
                }
                return out;
            };
            const ticketClips = (ticket) => {
                const m = /^([A-Za-z]*)-?\s*(\d+)$/.exec(String(ticket || '').trim());
                if (!m) return null;
                const num = numberClips(parseInt(m[2], 10));
                if (!num) return null;
                const type = PREFIX[(m[1] || '').toUpperCase()];
                return type ? [type, ...num] : num;
            };
            const buildSequence = (call) => {
                const tickets = call.tickets || [];
                const desk = numberClips(parseInt(String(call.desk || '').replace(/[^\d]/g, ''), 10));
                if (!tickets.length || !desk) return null;
                const seq = [tickets.length > 1 ? 'phrase_customers' : 'phrase_customer'];
                for (let i = 0; i < tickets.length; i++) {
                    const c = ticketClips(tickets[i]);
                    if (!c) return null;
                    if (i) seq.push('and');
                    seq.push(...c);
                }
                seq.push('phrase_go_to_desk', ...desk);
                return seq;
            };
            const decode = async (ctx, n) => {
                if (!decoded[n]) decoded[n] = raw[n].then((b) => ctx.decodeAudioData(b.slice(0)));
                return decoded[n];
            };

            const originalSpeak = obj.speak;
            obj.speak = async function (call) {
                const seq = buildSequence(call || {});
                try {
                    if (!seq) throw new Error('unsupported call');
                    this.audio = this.audio || new (window.AudioContext || window.webkitAudioContext)();
                    const ctx = this.audio;
                    if (ctx.state === 'suspended') await ctx.resume();
                    const buffers = await Promise.all(seq.map((n) => decode(ctx, n)));
                    const gain = ctx.createGain();
                    gain.gain.value = Math.min(1, (this.data?.volume ?? 80) / 100);
                    gain.connect(ctx.destination);
                    let t = ctx.currentTime + 0.05;
                    buffers.forEach((buf) => {
                        const src = ctx.createBufferSource();
                        src.buffer = buf;
                        src.connect(gain);
                        src.start(t);
                        t += buf.duration + 0.06;
                    });
                } catch (e) {
                    if (originalSpeak) originalSpeak.call(this, call);
                }
            };
        } catch (e) {}
        return obj;
    };
    </script>
@endpush

@section('body')
<div x-data="voicePack(display({ feedUrl: @js(route('display.feed', $token)), version: @js($version), pollMs: {{ (int) config('qms.queue.poll_ms', 2500) }} }))"
     x-init="const fit = () => { const lv = innerWidth >= innerHeight; const angle = (screen.orientation && typeof screen.orientation.angle === 'number') ? screen.orientation.angle : ((window.orientation || 0) + 360) % 360; const rot = lv ? (angle === 270 ? 180 : 0) : (angle === 180 ? -90 : 90); const odd = rot % 180 !== 0; const vw = odd ? innerHeight : innerWidth; const vh = odd ? innerWidth : innerHeight; const s = Math.min(vw / 1920, vh / 1080); $refs.stage.style.transform = `translate(-50%, -50%) rotate(${rot}deg) scale(${s})`; }; fit(); addEventListener('resize', fit); addEventListener('orientationchange', fit)"
     class="fixed inset-0">
    <div x-ref="stage" class="stage olive" style="transform: translate(-50%, -50%)">

        {{-- الرأس: الشعار (مخفي في الخمول لأن الشعار الكبير في المنتصف) والساعة والتاريخ --}}
        <header class="absolute inset-x-0 top-0 h-[130px] px-[66px] flex items-center justify-between border-b border-white/10">
            <img src="{{ asset('brand/logo-gold.svg') }}" alt="{{ setting('company_name') }}" class="h-[64px] w-auto transition-opacity duration-[600ms]"
                 :class="view === 'idle' && 'opacity-0'">

            {{-- أوقات الصلاة: القادمة بإطار ذهبي والوقت المتبقي، وعند دخول الوقت إطار أخضر «حان الآن» لـ 15 دقيقة --}}
            <div x-show="prayers.length" x-cloak class="flex items-center gap-[18px]" aria-label="{{ __('أوقات الصلاة') }}">
                <div class="text-start leading-tight">
                    <div class="text-[22px] font-bold text-gold">{{ __('أوقات الصلاة') }}</div>
                    <div class="text-[16px] text-[#a9a597] mt-1" x-text="prayerCity + ' · ' + @js(__('أم القرى'))"></div>
                </div>
                <ol class="flex gap-[8px]">
                    <template x-for="p in prayers" :key="p.key">
                        <li class="pr-cell" :class="{ 'is-sunrise': p.key === 'sunrise', 'is-next': p.state === 'next', 'is-now': p.state === 'now' }">
                            <span class="pr-name" x-text="p.name"></span>
                            <span class="pr-time"><span x-text="p.time"></span><small x-text="p.suffix"></small></span>
                            <span class="pr-sub" x-show="p.state" x-text="p.state === 'now' ? @js(__('حان الآن')) : p.left"></span>
                        </li>
                    </template>
                </ol>
            </div>

            <div class="flex items-center gap-6" data-clock>
                <div class="text-[24px] leading-[1.45] text-[#d6cfc0] text-start">
                    <div data-clock-date></div>
                    <div data-clock-hijri></div>
                </div>
                <div class="num text-[64px] leading-none text-ivory">
                    <span data-clock-time></span><span class="text-gold text-[34px] ms-2" style="font-family: var(--font-display)" data-clock-suffix></span>
                </div>
            </div>
        </header>

        {{-- الحالة 1 · الخمول: ترحيب بالشعار وخطوات الخدمة، بدون جدول --}}
        <section x-show="view === 'idle'" x-transition.opacity.duration.600ms class="absolute top-[130px] bottom-[90px] inset-x-0">
            {{-- القوسان الذهبيان في الزاويتين --}}
            <span class="absolute top-0 left-0 w-[360px] h-[280px] border-r-[1.5px] border-b-[1.5px] border-gold/45 rounded-br-[200px] pointer-events-none" aria-hidden="true"></span>
            <span class="absolute bottom-0 right-0 w-[360px] h-[280px] border-l-[1.5px] border-t-[1.5px] border-gold/45 rounded-tl-[200px] pointer-events-none" aria-hidden="true"></span>

            <div class="h-full flex flex-col items-center justify-center text-center pb-6">
                <p class="text-[40px] font-bold text-gold">{{ __('أهلًا وسهلًا بكم') }}</p>
                <img src="{{ asset('brand/logo-gold.svg') }}" alt="{{ setting('company_name') }}" class="mt-8 w-[900px] h-auto">
                <div class="mt-12 w-[120px] h-[2px] bg-gold/70"></div>

                <ol class="mt-14 flex gap-8">
                    @foreach ([
                        [__('سجّل بياناتك'), __('من جهاز الاستقبال عند المدخل')],
                        [__('انتظر رقمك'), __('يظهر هنا وعلى واتساب')],
                        [__('توجّه للمكتب'), __('الظاهر بجانب رقمك')],
                    ] as $i => [$title, $hint])
                        <li class="w-[380px] h-[96px] rounded-[20px] border border-white/15 bg-black/20 px-7 flex items-center gap-5 text-start">
                            <b @class(['num shrink-0 size-[52px] rounded-full grid place-items-center text-[24px]',
                                       'bg-gold text-olive' => $i === 0, 'border-[1.5px] border-gold text-gold' => $i > 0])>{{ $i + 1 }}</b>
                            <span>
                                <span class="block text-[28px] font-bold text-ivory leading-tight">{{ $title }}</span>
                                <span class="block text-[19px] text-[#a9a597] mt-1">{{ $hint }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            </div>

            <p class="absolute bottom-[34px] left-[66px] flex items-center gap-4 text-[24px] text-[#d6cfc0]">
                <span class="ready-dot size-[14px] rounded-full bg-[#4aa760]"></span>{{ __('المكاتب جاهزة لاستقبالكم') }}
            </p>
        </section>

        {{-- الحالتان 2 و3 · اليسار: جدول النداءات السابقة (يدخل من اليسار) --}}
        <aside x-show="showTable" x-cloak
               x-transition:enter="transition duration-[600ms] ease-out" x-transition:enter-start="-translate-x-full opacity-0" x-transition:enter-end="translate-x-0 opacity-100"
               x-transition:leave="transition duration-[600ms] ease-in" x-transition:leave-start="translate-x-0 opacity-100" x-transition:leave-end="-translate-x-full opacity-0"
               class="absolute top-[130px] bottom-[90px] left-0 w-[622px] border-r border-white/10 bg-gradient-to-b from-black/15 to-black/5 px-[40px] pt-[44px]">
            <h2 class="text-[32px] font-bold text-ivory pb-5 px-[14px] border-b border-white/10">{{ __('النداءات السابقة') }}</h2>
            <ol class="mt-3">
                <template x-for="(c, i) in recent.slice(0, 7)" :key="c.ticket_no + c.at">
                    <li class="h-[104px] px-[14px] flex items-center justify-between border-b border-white/10 rounded-[14px] fade transition-colors duration-[600ms]"
                        :class="i === 0 && view === 'alert' && 'bg-gold/15 border-transparent'">
                        <span class="num text-[60px] leading-none" :class="i === 0 ? 'text-gold' : 'text-ivory'" x-text="c.ticket_no"></span>
                        <span class="flex items-baseline gap-8">
                            <span class="text-[30px] text-ivory">{{ __('مكتب') }} <b class="num text-gold" x-text="c.desk"></b></span>
                            <span class="num text-[24px] text-[#a9a597]" x-text="timeOf(c.at)"></span>
                        </span>
                    </li>
                </template>
            </ol>
            <p x-show="!recent.length" class="mt-10 px-[14px] text-[26px] text-[#a9a597]">{{ __('لا توجد نداءات سابقة اليوم') }}</p>
        </aside>

        {{-- الحالتان 2 و3 · اليمين: الرقم الحالي (في التنبيه: شارة، توهج ذهبي، وميض) --}}
        <section x-show="showTable" x-cloak x-transition.opacity.duration.600ms
                 class="call-frame absolute top-[200px] bottom-[162px] left-[710px] right-[90px] rounded-[40px] border-[1.5px] border-white/15 grid place-items-center text-center"
                 :class="view === 'alert' && 'alerting'">
            <template x-if="current">
                <div class="w-full">
                    <div class="h-[58px] flex items-end justify-center">
                        <span x-show="view === 'alert'" x-transition.opacity.duration.300ms
                              class="inline-flex items-center gap-3 rounded-full bg-gold text-olive text-[26px] font-bold px-7 h-[50px]">
                            <span aria-hidden="true">🔔</span>{{ __('نداء جديد') }}
                        </span>
                    </div>
                    <div class="mt-4 text-[40px]" :class="view === 'alert' ? 'text-gold' : 'text-[#e2dccd]'"
                         x-text="current.tickets.length > 1 ? '{{ __('الأرقام الحالية') }}' : '{{ __('الرقم الحالي') }}'"></div>
                    <div class="num text-gold leading-[1.02] mt-1 flex flex-wrap items-center justify-center gap-x-10"
                         :class="current.tickets.length > 1 ? 'text-[170px]' : 'text-[300px]'"
                         x-effect="zoomKey; $el.classList.remove('blink'); void $el.offsetWidth; $el.classList.add('blink')">
                        <template x-for="(t, i) in current.tickets" :key="t">
                            <span class="flex items-center gap-10"><span x-show="i > 0" class="text-[90px] text-gold/70">+</span><span x-text="t"></span></span>
                        </template>
                    </div>
                    <div class="mt-6 inline-flex items-center gap-7 rounded-[24px] bg-shade px-12 h-[118px] text-olive">
                        <span class="text-[40px]">{{ __('تفضّل إلى') }}</span>
                        <span class="text-[72px] font-bold">{{ __('مكتب') }}</span>
                        <span class="num text-[72px] text-gold-dark" x-text="current.desk"></span>
                    </div>
                    <div class="mt-6 text-[38px] text-[#e2dccd] h-[48px]" x-text="current.names.join(' · ')"></div>
                </div>
            </template>
        </section>

        {{-- لوحة المكاتب (وضع اختياري من الإعدادات بدل الرقم الحالي) --}}
        <section x-show="view === 'offices'" x-cloak x-transition.opacity.duration.600ms class="absolute top-[200px] bottom-[162px] left-[90px] right-[90px]">
            <div class="h-full grid gap-6" :class="offices.length > 6 ? 'grid-cols-4' : (offices.length > 4 ? 'grid-cols-3' : 'grid-cols-2')">
                <template x-for="o in offices" :key="o.number">
                    <div class="rounded-[28px] border-[1.5px] flex flex-col items-center justify-center"
                         :class="o.tickets.length ? 'border-gold/60 bg-black/10' : 'border-white/10'">
                        <div class="text-[34px] text-[#e2dccd]">{{ __('مكتب') }} <b class="num text-gold" x-text="o.number"></b></div>
                        <div class="num mt-3 leading-none" :class="o.tickets.length ? 'text-gold text-[96px]' : 'text-[#7d8079] text-[48px]'"
                             x-text="o.tickets.length ? o.tickets.join(' + ') : '{{ __('متاح') }}'"></div>
                    </div>
                </template>
            </div>
        </section>

        {{-- الشريط السفلي: رسائل الإدارة، وعدد المنتظرين حسب الفئة --}}
        <footer class="absolute inset-x-0 bottom-0 h-[90px] border-t border-white/10 bg-black/25 px-[66px] flex items-center gap-10">
            <div class="ticker flex-1 text-[28px] text-ivory" :style="`--dur: ${Math.max(28, ticker.join('').length * 0.32)}s`">
                <template x-if="ticker.length">
                    <span class="track">
                        <template x-for="(m, i) in ticker" :key="i">
                            <span><span x-text="m"></span><span class="text-gold text-[22px] mx-10" aria-hidden="true">◆</span></span>
                        </template>
                    </span>
                </template>
            </div>
            <div x-show="waiting.total > 0" class="shrink-0 flex items-baseline gap-9 text-[28px] text-[#e2dccd]">
                <span>{{ __('مشتري') }} <b class="num text-gold text-[38px]" x-text="waiting.buyer"></b></span>
                <span>{{ __('بائع') }} <b class="num text-gold text-[38px]" x-text="waiting.seller"></b></span>
                <span>{{ __('الانتظار التقريبي') }} <b class="num text-gold text-[38px]" x-text="waiting.minutes"></b>{{ __('د') }}</span>
            </div>
            <div x-show="waiting.total === 0" class="shrink-0 text-[26px] text-[#d6cfc0]">{{ __('لا يوجد انتظار حاليًا') }}</div>
        </footer>

        {{-- انقطاع الاتصال: تبقى آخر شاشة ظاهرة مع نقطة حمراء صغيرة --}}
        <span x-show="offline" x-cloak class="absolute bottom-[14px] left-[18px] size-[12px] rounded-full bg-danger" title="{{ __('انقطع الاتصال… جارٍ إعادة المحاولة') }}"></span>
    </div>

    {{-- المتصفح لا يسمح بالصوت قبل أول لمسة --}}
    <button x-show="needsTap" x-cloak @click="enableSound()" class="fixed top-4 left-1/2 -translate-x-1/2 z-10 rounded-full bg-gold text-olive font-bold px-6 py-3 shadow-lg">
        {{ __('اضغط لتفعيل صوت النداء') }}
    </button>
</div>
@endsection
