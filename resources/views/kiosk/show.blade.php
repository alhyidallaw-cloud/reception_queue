@extends('layouts.base')
@section('title', __('الاستقبال'))
@section('body_class', 'antialiased overflow-hidden select-none bg-olive')

@push('head')
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="{{ route('kiosk.manifest', $token) }}">
    <style>
        /* آيباد بالطول 820×1180: رأس زيتي، ثلاث بطاقات مرقّمة، وزر التسجيل ثابت أسفل الشاشة */
        .k-card { background: #fff; border: 1px solid #E4DACB; border-radius: 24px; padding: 16px 22px; display: flex; flex-direction: column; gap: 14px; }
        .k-step { width: 34px; height: 34px; border-radius: 999px; display: grid; place-items: center; color: #fff; font-size: 17px; font-weight: 700; background: var(--color-gold); transition: background-color 200ms; flex-shrink: 0; }
        .k-step.done { background: #2E7D4A; }
        .k-q { font-size: 26px; font-weight: 700; }
        .k-sub { font-size: 16px; font-weight: 600; }
        /* زر اختيار: فاتح، والمختار زيتي */
        .k-choice { border: 2px solid #E4DACB; background: #FDFBF7; color: var(--color-olive); font-weight: 700; transition: background-color 120ms, border-color 120ms, color 120ms; }
        .k-choice[aria-checked='true'] { border-color: var(--color-olive); background: var(--color-olive); color: var(--color-ivory); }
        .k-bank { height: 92px; border-radius: 16px; border: 3px solid #E4DACB; background: #fff; color: var(--color-olive); display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; padding: 6px; overflow: hidden; }
        .k-bank[aria-checked='true'] { border-color: var(--color-gold); background: #FBF6EC; }
        .k-mark { width: 36px; height: 36px; border-radius: 10px; background: var(--color-olive); color: var(--color-gold); display: grid; place-items: center; font-size: 17px; font-weight: 700; flex-shrink: 0; }
        .k-input { height: 60px; width: 100%; box-sizing: border-box; border-radius: 16px; border: 2px solid #E4DACB; background: #FDFBF7; padding: 0 18px; font-size: 22px; color: var(--color-olive); }
        .k-input:focus { outline: none; border-color: var(--color-gold); }
        .k-input::placeholder { color: #A39B8C; }
        .k-pop { animation: kpop 480ms cubic-bezier(.2,.9,.3,1.15) both; }
        @keyframes kpop { from { transform: translateY(16px) scale(.97); opacity: 0; } to { transform: none; opacity: 1; } }
        .k-qr svg { width: 100%; height: 100%; display: block; }

        /* التصميم طولي: لو الجهاز اتمسك بالعرض، نلفّ الواجهة 90° لتبقى عمودية وتملأ الشاشة */
        @media screen and (orientation: landscape) {
            #kiosk-root {
                position: fixed;
                top: 0;
                left: 100vw;
                width: 100vh;
                height: 100vw;
                transform: rotate(90deg);
                transform-origin: 0 0;
            }
        }
    </style>
@endpush

@section('body')
<div x-data="kiosk({
        registerUrl: @js(route('kiosk.register', $token)),
        stateUrl: @js(route('kiosk.state', $token)),
        resetSeconds: {{ max(5, (int) setting('kiosk_reset_seconds', 10)) }},
        featured: @js($featured->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values()),
        banks: @js($banks->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values()),
        agents: @js($agents),
        status: @js($status),
     })"
     id="kiosk-root"
     class="relative h-dvh flex justify-center">

    {{-- 3 · خارج الدوام: الشعار فقط --}}
    <div x-show="!status.open" x-cloak class="absolute inset-0 z-30 bg-olive grid place-items-center p-20">
        <img src="{{ asset('brand/logo-gold.svg') }}" alt="{{ setting('company_name') }}" class="w-[600px] max-w-full h-auto">
    </div>

    {{-- 1 · التسجيل --}}
    <div x-show="step !== 'ticket'" class="relative w-full max-w-[820px] h-full flex flex-col bg-ivory text-olive overflow-hidden">
        <header class="olive !bg-olive text-ivory px-6 sm:px-10 pt-[22px] pb-[18px] flex flex-col gap-[14px] shrink-0">
            <div class="flex items-center justify-between gap-4">
                <img src="{{ asset('brand/logo-gold.svg') }}" alt="{{ setting('company_name') }}" class="h-[62px] w-auto">
                <div class="flex items-center gap-4">
                    <div class="flex flex-col items-end" data-clock>
                        <div class="text-[26px] font-semibold leading-tight" dir="ltr"><span data-clock-time></span> <span class="text-[14px] text-gold" data-clock-suffix></span></div>
                        <div class="text-[12px] text-[#CFC6B5]"><span data-clock-date></span> · <span data-clock-hijri></span></div>
                    </div>
                    <button type="button" @click="toggleLang()" class="min-h-[44px] px-4 rounded-full border border-gold/50 text-[15px] text-ivory"
                            x-text="lang === 'ar' ? 'English' : 'العربية'">English</button>
                </div>
            </div>
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-[10px] text-[14px] text-[#CFC6B5] min-w-0 flex-wrap">
                    <template x-for="(s, i) in t('steps')" :key="i">
                        <span class="contents"><span x-text="s"></span><span x-show="i < 2" class="text-gold" x-text="lang === 'ar' ? '←' : '→'"></span></span>
                    </template>
                </div>
                <div class="flex items-center gap-2 bg-ivory/[.08] rounded-full px-[14px] py-[7px] text-[14px] whitespace-nowrap">
                    <span class="size-2 rounded-full bg-[#6FCF8E]"></span>
                    <span x-text="t('waitingNow') + ': '"></span><b class="font-num" x-text="status.waiting"></b>
                </div>
            </div>
        </header>

        <form id="k-form" @submit.prevent="submit()" class="flex-1 overflow-y-auto px-6 sm:px-10 py-4 flex flex-col gap-3" novalidate>
            {{-- 1: مشتري أو بائع --}}
            <section class="k-card">
                <div class="flex items-center gap-3"><span class="k-step" :class="step1Done && 'done'">1</span><h2 class="k-q" x-text="t('q1')"></h2></div>
                <div class="grid grid-cols-2 gap-3" role="radiogroup" :aria-label="t('q1')">
                    <button type="button" role="radio" class="k-choice h-[72px] rounded-[18px] text-[34px]" :aria-checked="form.customer_type === 'buyer'" @click="pick('customer_type', 'buyer')" x-text="t('buyer')"></button>
                    <button type="button" role="radio" class="k-choice h-[72px] rounded-[18px] text-[34px]" :aria-checked="form.customer_type === 'seller'" @click="pick('customer_type', 'seller')" x-text="t('seller')"></button>
                </div>
            </section>

            {{-- 2: جهة المعاملة --}}
            <section class="k-card">
                <div class="flex items-center gap-3"><span class="k-step" :class="step2Done && 'done'">2</span><h2 class="k-q" x-text="t('q2')"></h2></div>
                <div class="grid grid-cols-2 gap-3" role="radiogroup" :aria-label="t('q2')">
                    <template x-for="v in [['bank', 'viaBank', 'viaBankHint'], ['other', 'viaOther', 'viaOtherHint']]" :key="v[0]">
                        <button type="button" role="radio" class="k-choice h-[72px] rounded-[18px] flex flex-col items-center justify-center gap-0.5" :aria-checked="form.via === v[0]" @click="setVia(v[0])">
                            <span class="text-[26px] font-bold leading-tight" x-text="t(v[1])"></span>
                            <span class="text-[13px] font-normal opacity-75" x-text="t(v[2])"></span>
                        </button>
                    </template>
                </div>

                <div x-show="form.via === 'bank'" x-cloak class="flex flex-col gap-[10px] pt-1">
                    <div class="k-sub" x-text="t('chooseBank')"></div>
                    <div class="grid gap-[10px]" :style="`grid-template-columns: repeat(${bankTiles.length}, minmax(0, 1fr))`" role="radiogroup" :aria-label="t('chooseBank')">
                        <template x-for="b in bankTiles" :key="b.id">
                            <button type="button" role="radio" class="k-bank" :aria-checked="!b.plus && String(form.bank_id) === String(b.id)" @click="tapTile(b)">
                                <span class="k-mark" :class="b.plus && '!bg-[#8C8476] !text-white'" x-text="b.plus ? '+' : mark(b.name)"></span>
                                <span class="text-[14px] font-semibold leading-tight text-center" x-text="b.plus ? b.name : shortName(b.name)"></span>
                            </button>
                        </template>
                    </div>
                    <div x-show="bankAgents.length" class="flex flex-col gap-2">
                        <div class="k-sub" x-text="t('agent')"></div>
                        <div class="flex flex-wrap gap-[10px]" role="radiogroup" :aria-label="t('agent')">
                            <template x-for="a in bankAgents" :key="a.id">
                                <button type="button" role="radio" class="k-choice min-h-[52px] px-[22px] rounded-full text-[17px] !font-semibold" :aria-checked="String(form.agent_id) === String(a.id)" @click="pick('agent_id', String(a.id))" x-text="a.name"></button>
                            </template>
                        </div>
                    </div>
                </div>

                <div x-show="form.via === 'other'" x-cloak class="flex flex-col gap-[10px] pt-1">
                    <div class="k-sub" x-text="t('specify')"></div>
                    <div class="grid grid-cols-2 gap-3" role="radiogroup">
                        <button type="button" role="radio" class="k-choice h-[72px] rounded-[16px] text-[22px]" :aria-checked="form.via_detail === 'company'" @click="pick('via_detail', 'company')" x-text="t('company')"></button>
                        <button type="button" role="radio" class="k-choice h-[72px] rounded-[16px] text-[22px]" :aria-checked="form.via_detail === 'individuals'" @click="pick('via_detail', 'individuals')" x-text="t('individuals')"></button>
                    </div>
                </div>
            </section>

            {{-- 3: البيانات والصفة والجوال --}}
            <section class="k-card">
                <div class="flex items-center gap-3"><span class="k-step" :class="step3Done && 'done'">3</span><h2 class="k-q" x-text="t('q3')"></h2></div>
                <div class="flex flex-col gap-1.5">
                    <label for="k-name" class="k-sub" x-text="t('name')"></label>
                    <input id="k-name" data-kiosk-input type="text" x-model="form.name" @input="delete errors.name" autocomplete="off" autocapitalize="words" maxlength="100"
                           class="k-input" :placeholder="t('namePh')" enterkeyhint="next">
                </div>
                <div class="flex flex-col gap-2">
                    <div class="k-sub" x-text="t('actingAs')"></div>
                    <div class="grid grid-cols-3 gap-[10px]" role="radiogroup" :aria-label="t('actingAs')">
                        <template x-for="r in [['self', 'self'], ['company', 'forCompany'], ['person', 'forPerson']]" :key="r[0]">
                            <button type="button" role="radio" class="k-choice h-[56px] rounded-[14px] text-[18px] !font-semibold" :aria-checked="form.acting_as === r[0]" @click="setActing(r[0])" x-text="t(r[1])"></button>
                        </template>
                    </div>
                    <div x-show="form.acting_as !== 'self'" x-cloak class="flex flex-col gap-1.5 bg-[#FBF6EC] border-[1.5px] border-[#E8D9BC] rounded-[16px] px-[14px] py-3">
                        <label for="k-org" class="k-sub" x-text="t(form.acting_as === 'company' ? 'companyName' : 'personName')"></label>
                        <input id="k-org" data-kiosk-input type="text" x-model="form.acting_for" @input="delete errors.acting_for" autocomplete="off" maxlength="150"
                               class="k-input !h-[56px] !text-[20px] !bg-white" :placeholder="t(form.acting_as === 'company' ? 'companyPh' : 'personPh')">
                    </div>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="k-mobile" class="k-sub" x-text="t('mobile')"></label>
                    <input id="k-mobile" data-kiosk-input type="tel" inputmode="numeric" maxlength="14" x-model="form.mobile" @input="delete errors.mobile" autocomplete="off"
                           class="k-input !h-[64px] !text-[28px] tracking-[3px] text-center font-num" dir="ltr" placeholder="05XXXXXXXX"
                           :style="{ borderColor: { empty: '#E4DACB', bad: '#B3261E', short: '#BB9860', long: '#B3261E', ok: '#2E7D4A' }[phoneState] }">
                    <div class="min-h-6 flex items-center justify-center text-[15px] font-semibold"
                         :style="{ color: { empty: '#6B6458', bad: '#B3261E', short: '#8a6d3b', long: '#B3261E', ok: '#2E7D4A' }[phoneState] }">
                        <span dir="auto" x-text="phoneMsg"></span>
                    </div>
                    <div class="text-center text-[13px] text-[#6B6458]" x-text="t('mobileHint')"></div>
                </div>
            </section>
        </form>

        <footer class="bg-white border-t border-[#E4DACB] px-6 sm:px-10 pt-3 pb-4 flex flex-col gap-2 shrink-0">
            <p x-show="error" x-cloak class="text-center text-[15px] font-semibold text-danger" role="alert" x-text="error"></p>
            <p x-show="!error" class="text-center text-[15px]" :class="missing ? 'text-[#8a6d3b]' : 'text-[#2E7D4A]'"
               x-text="missing ? t('left') + ' ' + missing : t('ready')"></p>
            <button type="submit" form="k-form" class="h-[80px] rounded-[22px] text-ivory text-[28px] font-bold transition-colors"
                    :class="ready && step !== 'sending' ? 'bg-olive' : 'bg-[#B8B2A6]'" :disabled="!ready || step === 'sending'"
                    x-text="step === 'sending' ? t('sending') : t('register')">{{ __('تسجيل وأخذ رقم') }}</button>
        </footer>

        {{-- قائمة البنوك الكاملة من أسفل الشاشة --}}
        <div x-show="banksOpen" x-cloak class="absolute inset-0 z-20 bg-olive/55 flex items-end" @click.self="banksOpen = false" @keydown.escape.window="banksOpen = false">
            <div x-show="banksOpen" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
                 class="w-full max-h-[80%] overflow-y-auto bg-ivory rounded-t-[32px] px-6 sm:px-10 pt-7 pb-9 flex flex-col gap-[18px]"
                 role="dialog" aria-modal="true" :aria-label="t('chooseBank')" x-trap.noscroll="banksOpen">
                <div class="flex items-center justify-between">
                    <h2 class="text-[28px] font-bold" x-text="t('chooseBank')"></h2>
                    <button type="button" @click="banksOpen = false" class="min-h-[52px] px-[22px] rounded-full border-[1.5px] border-[#D9CDB8] bg-white text-[18px]" x-text="t('close')"></button>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <template x-for="b in otherBanks" :key="b.id">
                        <button type="button" class="h-[76px] rounded-[18px] border-2 bg-white flex items-center gap-[14px] px-4 text-start"
                                :class="String(form.bank_id) === String(b.id) ? 'border-gold' : 'border-[#E4DACB]'" @click="pickBank(b.id)">
                            <span class="k-mark !size-11 !rounded-[12px] !text-[20px]" x-text="mark(b.name)"></span>
                            <span class="text-[18px] font-semibold leading-snug" x-text="b.name"></span>
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </div>

    {{-- 2 · التذكرة --}}
    <section x-show="step === 'ticket'" x-cloak class="w-full max-w-[820px] h-full overflow-y-auto bg-olive text-ivory flex flex-col items-center px-8 sm:px-16 pt-14 pb-12 gap-7">
        <template x-if="result">
            <div class="contents">
                <img src="{{ asset('brand/logo-gold.svg') }}" alt="{{ setting('company_name') }}" class="h-[72px] w-auto">
                <div class="flex items-center gap-2.5 text-[20px]" role="status" aria-live="polite">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#6FCF8E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 12.5l2.5 2.5L16 9.5"/></svg>
                    <span x-text="result.existing ? t('existing') : t('done', result.first_name)"></span>
                </div>

                <div class="k-pop w-full bg-ivory text-olive rounded-[32px] px-6 sm:px-10 pt-10 pb-8 flex flex-col items-center gap-6">
                    <div class="text-[18px] text-[#6B6458]" x-text="t('yourNumber')"></div>
                    <div class="font-num font-bold text-[132px] leading-none tracking-[4px]" dir="ltr" x-text="result.ticket_no"></div>
                    <div class="flex gap-2 text-[15px]">
                        <span class="bg-[#EFE7D9] rounded-lg px-3 py-[5px] font-semibold" x-text="lang === 'ar' ? result.type_label : (result.type === 'buyer' ? 'Buyer' : 'Seller')"></span>
                        <span class="bg-[#EFE7D9] rounded-lg px-3 py-[5px] font-semibold" x-text="lang === 'ar' ? result.via : result.via_en"></span>
                    </div>

                    <div class="w-full bg-white border border-[#E4DACB] rounded-[20px] p-5 flex items-center justify-center gap-[14px]">
                        <template x-if="result.ahead > 0">
                            <span class="contents">
                                <span class="text-[22px] text-[#6B6458]" x-text="t('ahead')"></span>
                                <span class="font-num text-[52px] font-bold leading-none" x-text="result.ahead"></span>
                                <span class="text-[22px] text-[#6B6458]" x-text="t('clients')"></span>
                            </span>
                        </template>
                        <span x-show="result.ahead === 0" class="text-[26px] font-bold" x-text="t('noAhead')"></span>
                    </div>

                    <div class="w-full flex items-center gap-[22px] bg-white border border-[#E4DACB] rounded-[20px] p-5">
                        <div class="k-qr size-[128px] shrink-0 p-2 rounded-[12px] bg-[#FBF6EC] border-2 border-gold/40" role="img" :aria-label="t('follow')" x-html="qr"></div>
                        <div class="flex flex-col gap-2">
                            <div class="text-[20px] font-semibold" x-text="t('follow')"></div>
                            <div class="text-[15px] text-[#6B6458] leading-relaxed">
                                <template x-if="result.whatsapp">
                                    <span><span x-text="t('followA')"></span> <span class="font-num whitespace-nowrap" dir="ltr" x-text="result.phone_masked"></span><span x-text="t('followB')"></span></span>
                                </template>
                                <span x-show="!result.whatsapp" x-text="t('followTextNoWa')"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="w-full flex items-center gap-[14px] bg-ivory/[.06] border border-gold/35 rounded-[20px] px-[22px] py-[18px]">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="text-gold shrink-0" aria-hidden="true"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/><path d="M9 14h6M9 17h4"/></svg>
                    <div class="text-[16px] leading-relaxed">
                        <span x-text="t('bring')"></span>
                        <template x-for="(d, i) in docs" :key="d"><span><span x-show="i > 0" x-text="t('and')"></span><b x-text="d"></b></span></template>.
                    </div>
                </div>

                <div class="mt-auto flex flex-col items-center gap-[14px] w-full">
                    <div class="w-3/5 h-[5px] rounded-full bg-ivory/15 overflow-hidden">
                        <div class="h-full bg-gold transition-[width] duration-1000 ease-linear" :style="`width: ${100 * countdown / {{ max(5, (int) setting('kiosk_reset_seconds', 10)) }}}%`"></div>
                    </div>
                    <div class="text-[14px] text-[#CFC6B5]" x-text="t('backIn', countdown)"></div>
                    <button type="button" @click="reset()" class="min-h-[52px] px-7 rounded-full border border-ivory/35 text-[16px]" x-text="t('thanks')"></button>
                </div>
            </div>
        </template>
    </section>
</div>
@endsection
