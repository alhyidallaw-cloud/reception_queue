@extends('layouts.admin')
@section('title', __('نظرة اليوم'))

@push('head')
<style>
    .ov-live-badge { display: inline-flex; align-items: center; gap: .5rem; font-size: .875rem; font-weight: 600; padding: .3rem .75rem; border-radius: 999px; background: var(--color-ok-soft); color: var(--color-ok); }
    .ov-live-badge[data-state="offline"] { background: var(--color-danger-soft); color: var(--color-danger); }
    .ov-dot { width: .55rem; height: .55rem; border-radius: 50%; background: currentColor; animation: ov-pulse 1.8s infinite; }
    .ov-live-badge[data-state="offline"] .ov-dot { animation: none; }
    @keyframes ov-pulse { 0% { box-shadow: 0 0 0 0 color-mix(in oklab, currentColor 45%, transparent); } 70% { box-shadow: 0 0 0 .5rem transparent; } 100% { box-shadow: 0 0 0 0 transparent; } }
    @media (prefers-reduced-motion: reduce) { .ov-dot { animation: none; } }
    .ov-alert { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; padding: .75rem 1rem; border-radius: 12px; border: 1px solid; }
    .ov-alert-danger { background: var(--color-danger-soft); color: var(--color-danger); border-color: color-mix(in oklab, var(--color-danger) 30%, transparent); }
    .ov-alert-warn { background: var(--color-warn-soft); color: var(--color-warn); border-color: color-mix(in oklab, var(--color-warn) 30%, transparent); }
    .ov-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr)); gap: .75rem; }
    .ov-kpi { background: var(--color-surface); border: 1px solid var(--color-line); border-radius: 14px; padding: 1rem 1.1rem; border-top-width: 4px; }
    .ov-kpi-danger { border-top-color: var(--color-danger); }
    .ov-kpi-gold { border-top-color: var(--color-gold); }
    .ov-row { display: flex; flex-wrap: wrap; align-items: center; gap: .9rem; padding: .8rem 1.1rem; border-bottom: 1px solid var(--color-line-soft); }
    .ov-row:last-child { border-bottom: 0; }
    .ov-bar { height: 6px; border-radius: 99px; background: var(--color-line-soft); overflow: hidden; }
    .ov-bar > i { display: block; height: 100%; border-radius: 99px; }
    .ov-desks { display: grid; grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr)); gap: .75rem; }
    .ov-desk { background: var(--color-surface); border: 1px solid var(--color-line); border-radius: 14px; padding: .9rem 1rem; display: flex; flex-direction: column; gap: .6rem; }
    .ov-desk-num { width: 2.5rem; height: 2.5rem; border-radius: 10px; background: var(--color-shade); display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.1rem; }
    .ov-desk-body { background: var(--color-paper); border-radius: 10px; padding: .55rem .75rem; display: flex; align-items: center; justify-content: space-between; gap: .5rem; font-size: .875rem; }
    .ov-free { background: var(--color-ok-soft); color: var(--color-ok); }
    .ov-idle { background: var(--color-shade); color: var(--color-ink-faint); }
    .ov-stack { display: flex; height: 10px; border-radius: 99px; overflow: hidden; gap: 2px; background: var(--color-line-soft); }
    .ov-tick { font-variant-numeric: tabular-nums; }
</style>
@endpush

@section('admin')
<x-page-header :title="__('نظرة اليوم')" :subtitle="now()->translatedFormat('l j F Y')">
    <span class="ov-live-badge" id="ov-badge" data-state="live" role="status" aria-live="polite">
        <span class="ov-dot" aria-hidden="true"></span>
        <span id="ov-badge-text">{{ __('مباشر') }}</span>
    </span>
    <a href="{{ route('staff.dashboard') }}" class="btn btn-quiet">{{ __('قائمة الانتظار') }}</a>
    <a href="{{ route('admin.reports') }}" class="btn btn-quiet">{{ __('التقارير التفصيلية') }}</a>
</x-page-header>

<div id="ov-live">
    @include('admin.partials.overview-live')
</div>
@endsection

@push('scripts')
<script>
(() => {
    const POLL_MS = 10000;
    const root = document.getElementById('ov-live');
    const badge = document.getElementById('ov-badge');
    const badgeText = document.getElementById('ov-badge-text');
    let lastOk = Date.now();
    let busy = false;

    const ar = (n) => String(n);
    function minutesWord(m) {
        if (m === 1) return 'دقيقة';
        if (m === 2) return 'دقيقتان';
        if (m >= 3 && m <= 10) return ar(m) + ' دقائق';
        return ar(m) + ' دقيقة';
    }
    function human(sec) {
        if (sec < 60) return 'أقل من دقيقة';
        const m = Math.floor(sec / 60), h = Math.floor(m / 60), r = m % 60;
        if (!h) return minutesWord(m);
        const hw = h === 1 ? 'ساعة' : (h === 2 ? 'ساعتان' : ar(h) + ' ساعات');
        return r ? hw + ' و ' + minutesWord(r) : hw;
    }
    function clock(sec) {
        const h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60), s = sec % 60;
        const pad = (x) => String(x).padStart(2, '0');
        return h ? h + ':' + pad(m) + ':' + pad(s) : m + ':' + pad(s);
    }

    // فرق ساعة الجهاز عن ساعة الخادم حتى لا تنحرف العدادات
    let skew = 0;
    function readSkew() {
        const el = root.querySelector('[data-server-now]');
        if (el) skew = new Date(el.dataset.serverNow).getTime() - Date.now();
    }

    function tick() {
        const now = Date.now() + skew;
        root.querySelectorAll('[data-since]').forEach((el) => {
            const sec = Math.max(0, Math.floor((now - new Date(el.dataset.since).getTime()) / 1000));
            el.textContent = el.dataset.fmt === 'clock' ? clock(sec) : human(sec);
            const late = Number(el.dataset.late || 0);
            if (late) {
                const m = sec / 60;
                el.classList.toggle('wait-late', m > late);
                el.classList.toggle('wait-mid', m >= 10 && m <= late);
                el.classList.toggle('wait-ok', m < 10);
            }
            const bar = el.dataset.bar && document.getElementById(el.dataset.bar);
            if (bar && late) {
                const pct = Math.min(100, (sec / 60) / late * 100);
                bar.style.width = pct + '%';
                bar.style.background = sec / 60 > late ? 'var(--color-danger)' : (sec / 60 >= 10 ? 'var(--color-warn)' : 'var(--color-ok)');
            }
        });
        const ago = Math.floor((Date.now() - lastOk) / 1000);
        if (badge.dataset.state === 'live') {
            badgeText.textContent = ago < 3 ? 'مباشر · محدّث الآن' : 'مباشر · قبل ' + ago + ' ث';
        }
    }

    async function refresh() {
        if (busy || document.hidden) return;
        busy = true;
        try {
            const url = new URL(location.href);
            url.searchParams.set('partial', '1');
            const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', cache: 'no-store' });
            if (res.redirected || !res.ok) throw new Error('bad response');
            root.innerHTML = await res.text();
            readSkew();
            lastOk = Date.now();
            badge.dataset.state = 'live';
            tick();
        } catch (e) {
            badge.dataset.state = 'offline';
            badgeText.textContent = 'انقطع الاتصال… جارٍ إعادة المحاولة';
        } finally {
            busy = false;
        }
    }

    readSkew();
    tick();
    setInterval(tick, 1000);
    setInterval(refresh, POLL_MS);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
})();
</script>
@endpush
