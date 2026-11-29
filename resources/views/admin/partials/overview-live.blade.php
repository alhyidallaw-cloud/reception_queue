@php
    use App\Support\Duration;
    $t = $today['totals'];
    $oldest = $waiting->first(fn ($v) => $v->ticket);
    $activeByDesk = $active->groupBy('desk_id');
    $busyDesks = $activeByDesk->keys()->filter()->count();
    $partnerLabel = function ($visit) {
        if (! $visit->deal) {
            return null;
        }
        $others = $visit->deal->visits->reject(fn ($o) => $o->id === $visit->id);

        return $others->isEmpty() ? null : $others->map(fn ($o) => trim(($o->ticket?->ticket_no ?? '').' '.$o->customer->shortName()))->join('، ');
    };
@endphp
<div data-server-now="{{ now()->toIso8601String() }}" class="space-y-6">

    {{-- التنبيهات: ما يحتاج تصرفًا الآن --}}
    @if ($late->isNotEmpty() || $stuck->isNotEmpty() || $waFailed || $waPending)
        <section class="space-y-2" aria-label="{{ __('تنبيهات') }}">
            @if ($late->isNotEmpty())
                <div class="ov-alert ov-alert-danger">
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
                    <span class="flex-1" style="min-width: 16rem">
                        <b>{{ $late->count() === 1 ? __('عميل تجاوز :m دقيقة انتظار', ['m' => $lateMinutes]) : __(':n عملاء تجاوزوا :m دقيقة انتظار', ['n' => $late->count(), 'm' => $lateMinutes]) }}</b>
                        — {{ $late->map(fn ($v) => $v->customer->shortName().' ('.$v->ticket->ticket_no.')')->join('، ') }}
                    </span>
                    <a href="{{ route('staff.dashboard') }}" class="btn btn-quiet">{{ __('فتح قائمة الانتظار') }}</a>
                </div>
            @endif
            @foreach ($stuck as $v)
                <div class="ov-alert ov-alert-warn">
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    <span class="flex-1" style="min-width: 16rem">
                        <b>{{ __('مكتب :n في حالة «تم النداء» منذ', ['n' => $v->desk?->number]) }} <span data-since="{{ $v->called_at->toIso8601String() }}">{{ Duration::human((int) $v->called_at->diffInSeconds(now())) }}</span></b>
                        — {{ $v->ticket?->ticket_no }} {{ $v->customer->shortName() }}{{ $v->employee ? ' · '.$v->employee->name : '' }}. {{ __('لم تبدأ الخدمة أو لم تُقفل.') }}
                    </span>
                    <a href="{{ route('admin.visits.show', $v) }}" class="btn btn-quiet">{{ __('مراجعة الزيارة') }}</a>
                </div>
            @endforeach
            @if ($waFailed)
                <a href="{{ route('admin.whatsapp', ['status' => 'failed']) }}" class="ov-alert ov-alert-danger hover:underline">
                    {{ __('تعذر إرسال :n رسالة واتساب خلال آخر 7 أيام. راجع سجل الرسائل لإعادة الإرسال.', ['n' => $waFailed]) }}
                </a>
            @endif
            @if ($waPending)
                <a href="{{ route('admin.whatsapp') }}" class="ov-alert ov-alert-warn hover:underline">
                    {{ __(':n رسالة واتساب اليوم ما زالت «بانتظار الإرسال» منذ أكثر من 10 دقائق. تأكد أن مهمة الإرسال المجدولة تعمل على الاستضافة.', ['n' => $waPending]) }}
                </a>
            @endif
        </section>
    @endif

    {{-- مؤشرات اللحظة --}}
    <dl class="ov-kpis">
        <div class="ov-kpi {{ $late->isNotEmpty() ? 'ov-kpi-danger' : 'ov-kpi-gold' }}">
            <dt class="text-sm text-ink-faint">{{ __('في الانتظار الآن') }}</dt>
            <dd class="font-semibold text-[1.65rem] leading-tight mt-1 ltr-nums">{{ $waiting->count() }}</dd>
            @if ($oldest)
                <dd class="text-xs mt-1 text-ink-soft">{{ __('الأقدم:') }} <span class="ov-tick" data-since="{{ $oldest->ticket->issued_at->toIso8601String() }}">{{ Duration::human((int) $oldest->ticket->issued_at->diffInSeconds(now())) }}</span></dd>
            @endif
        </div>
        <div class="ov-kpi ov-kpi-gold">
            <dt class="text-sm text-ink-faint">{{ __('مع الموظفين الآن') }}</dt>
            <dd class="font-semibold text-[1.65rem] leading-tight mt-1 ltr-nums">{{ $active->count() }}</dd>
            <dd class="text-xs mt-1 text-ink-soft">{{ __(':b من :n مكاتب مشغولة', ['b' => $busyDesks, 'n' => $desks->count()]) }}</dd>
        </div>
        <div class="ov-kpi">
            <dt class="text-sm text-ink-faint">{{ __('عملاء اليوم') }}</dt>
            <dd class="font-semibold text-[1.65rem] leading-tight mt-1 ltr-nums">{{ $t['visits'] }}</dd>
            <dd class="text-xs mt-1 text-ink-soft">{{ __('تمت خدمة :n', ['n' => $t['completed']]) }}</dd>
        </div>
        <div class="ov-kpi">
            <dt class="text-sm text-ink-faint">{{ __('متوسط الانتظار اليوم') }}</dt>
            <dd class="font-semibold text-[1.65rem] leading-tight mt-1">{{ Duration::human($t['avg_wait']) }}</dd>
            <dd class="text-xs mt-1 text-ink-soft">{{ __('الأطول:') }} {{ Duration::human($t['max_wait']) }}</dd>
        </div>
        <div class="ov-kpi">
            <dt class="text-sm text-ink-faint">{{ __('متوسط الخدمة اليوم') }}</dt>
            <dd class="font-semibold text-[1.65rem] leading-tight mt-1">{{ Duration::human($t['avg_service']) }}</dd>
            <dd class="text-xs mt-1 text-ink-soft">{{ __('صفقات مربوطة: :n', ['n' => $t['deals']]) }}</dd>
        </div>
    </dl>

    <div class="grid xl:grid-cols-3 gap-6 items-start">
        {{-- قائمة الانتظار --}}
        <section class="panel xl:col-span-2 min-w-0">
            <h2 class="px-5 py-3.5 border-b border-line font-semibold">{{ __('قائمة الانتظار') }} <span class="text-ink-faint font-normal ltr-nums">({{ $waiting->count() }})</span></h2>
            @forelse ($waiting as $v)
                @php($since = $v->ticket?->issued_at)
                @php($deal = $partnerLabel($v))
                <div class="ov-row">
                    <span class="ticket-code text-lg {{ $v->customer_type->value === 'buyer' ? 'text-buyer' : 'text-seller' }}">{{ $v->ticket?->ticket_no }}</span>
                    <div class="flex-1 space-y-2" style="min-width: 12rem">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold">{{ $v->customer->name }}</span>
                            <x-type-tag :type="$v->customer_type" />
                            @if ($deal)<span class="deal-tag">{{ __('مرتبط بـ') }} <bdi>{{ $deal }}</bdi></span>@endif
                            @if ($v->assignedDesk)<span class="deal-tag !border-solid">{{ __('محوّل لمكتب :n', ['n' => $v->assignedDesk->number]) }}</span>@endif
                        </div>
                        @if ($since)
                            <div class="ov-bar"><i id="ov-bar-{{ $v->id }}" style="width: {{ min(100, $since->diffInSeconds(now()) / 60 / $lateMinutes * 100) }}%"></i></div>
                        @endif
                    </div>
                    @if ($since)
                        @php($mins = (int) floor($since->diffInSeconds(now()) / 60))
                        <span class="ov-tick text-sm font-semibold rounded-full px-3 py-1 {{ $mins > $lateMinutes ? 'wait-late' : ($mins >= 10 ? 'wait-mid' : 'wait-ok') }}"
                              data-since="{{ $since->toIso8601String() }}" data-late="{{ $lateMinutes }}" data-bar="ov-bar-{{ $v->id }}">{{ Duration::human((int) $since->diffInSeconds(now())) }}</span>
                    @endif
                </div>
            @empty
                <p class="text-center text-ink-faint py-10">{{ __('لا يوجد عملاء في الانتظار.') }}</p>
            @endforelse
        </section>

        {{-- آخر النداءات --}}
        <section class="panel">
            <h2 class="px-5 py-3.5 border-b border-line font-semibold">{{ __('آخر النداءات على الشاشة') }}</h2>
            <ul class="px-5 py-2 divide-y divide-line-soft">
                @forelse ($calls as $c)
                    <li class="flex items-center justify-between gap-3 py-2.5">
                        <span class="flex flex-wrap items-center gap-2">
                            <span class="ticket-code text-lg">{{ $c->ticket_no }}</span>
                            <span class="text-ink-faint text-sm">{{ __('مكتب :n', ['n' => $c->desk_label]) }}</span>
                            @if (($callCounts[$c->ticket_no] ?? 0) > 1)
                                <span class="status-pill status-called">{{ __('نُودي :n مرات', ['n' => $callCounts[$c->ticket_no]]) }}</span>
                            @endif
                        </span>
                        <span class="text-ink-faint text-sm ltr-nums">{{ $c->created_at->format('H:i') }}</span>
                    </li>
                @empty
                    <li class="py-6 text-center text-ink-faint">{{ __('لا توجد نداءات اليوم.') }}</li>
                @endforelse
            </ul>
        </section>
    </div>

    {{-- المكاتب الآن --}}
    <section>
        <h2 class="font-semibold mb-3">{{ __('المكاتب الآن') }}</h2>
        <div class="ov-desks">
            @foreach ($desks as $d)
                @php($here = $activeByDesk->get($d->id, collect()))
                @php($names = $d->users->where('is_active', true)->pluck('name')->join('، '))
                <article class="ov-desk">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="ov-desk-num ltr-nums">{{ $d->number }}</span>
                            <div>
                                <div class="font-semibold">{{ __('مكتب :n', ['n' => $d->number]) }}</div>
                                <div class="text-xs text-ink-faint">{{ $names ?: __('لا يوجد موظف مرتبط') }}</div>
                            </div>
                        </div>
                        @if ($here->isNotEmpty())
                            <x-status-pill :status="$here->first()->status" />
                        @else
                            <span class="status-pill {{ $names ? 'ov-free' : 'ov-idle' }}">{{ $names ? __('متاح') : __('غير مستخدم') }}</span>
                        @endif
                    </div>
                    @forelse ($here as $v)
                        @php($from = $v->status === \App\Enums\VisitStatus::InService ? ($v->service_started_at ?? $v->called_at) : $v->called_at)
                        <div class="ov-desk-body">
                            <span class="min-w-0 truncate"><span class="ticket-code {{ $v->customer_type->value === 'buyer' ? 'text-buyer' : 'text-seller' }}">{{ $v->ticket?->ticket_no }}</span> {{ $v->customer->shortName() }}{{ $v->employee ? ' · '.$v->employee->name : '' }}</span>
                            @if ($from)
                                <span class="ov-tick font-semibold {{ $stuck->contains('id', $v->id) ? 'text-danger' : '' }}" data-since="{{ $from->toIso8601String() }}" data-fmt="clock">{{ gmdate('G:i:s', (int) $from->diffInSeconds(now())) }}</span>
                            @endif
                        </div>
                    @empty
                        <div class="ov-desk-body text-ink-faint">{{ __('لا يوجد عميل الآن') }}</div>
                    @endforelse
                </article>
            @endforeach
        </div>
    </section>

    {{-- البنوك ووكلاء البنوك اليوم --}}
    @php($maxBank = max(1, $bankStats->max('count') ?? 1))
    <div class="grid gap-6 items-start">
        <section class="panel min-w-0">
            <div class="px-5 py-3.5 border-b border-line flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold">{{ __('البنوك اليوم') }}</h2>
                @if ($topBank)
                    <span class="status-pill ov-free">{{ __('الأكثر إنجازًا: :b (:n مكتملة)', ['b' => $topBank['name'], 'n' => $topBank['completed']]) }}</span>
                @endif
            </div>
            @forelse ($bankStats as $b)
                <div class="ov-row">
                    <div class="flex-1 space-y-2" style="min-width: 12rem">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold">{{ $b['name'] }}</span>
                            <span class="text-sm text-ink-soft">{{ __('مشتري :m · بائع :s', ['m' => $b['buyers'], 's' => $b['sellers']]) }}</span>
                        </div>
                        <div class="ov-bar"><i style="width: {{ round($b['count'] / $maxBank * 100) }}%; background: var(--color-gold)"></i></div>
                    </div>
                    <div class="flex items-center gap-2 text-sm">
                        <span class="status-pill ov-idle">{{ __(':n عميل', ['n' => $b['count']]) }}</span>
                        <span class="status-pill {{ $b['completed'] ? 'ov-free' : 'ov-idle' }}">{{ __('مكتملة :n', ['n' => $b['completed']]) }}</span>
                        @if ($b['missing'])<span class="status-pill status-called">{{ __('ناقصة :n', ['n' => $b['missing']]) }}</span>@endif
                    </div>
                </div>
            @empty
                <p class="text-center text-ink-faint py-10">{{ __('لا يوجد عملاء اليوم.') }}</p>
            @endforelse
        </section>

        <section class="panel min-w-0">
            <h2 class="px-5 py-3.5 border-b border-line font-semibold">{{ __('وكلاء البنوك اليوم') }}</h2>
            @if ($agentStats->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead><tr><th>{{ __('الوكيل') }}</th><th>{{ __('البنك') }}</th><th>{{ __('بائعون') }}</th><th>{{ __('مشترون') }}</th><th>{{ __('صفقات مربوطة') }}</th><th>{{ __('الإجمالي') }}</th></tr></thead>
                        <tbody>
                            @foreach ($agentStats as $a)
                                <tr>
                                    <td class="font-semibold">{{ $a['name'] }}</td>
                                    <td class="text-ink-soft">{{ $a['bank'] ?? '—' }}</td>
                                    <td class="ltr-nums">{{ $a['sellers'] }}</td>
                                    <td class="ltr-nums">{{ $a['buyers'] }}</td>
                                    <td class="ltr-nums">{{ $a['deals'] }}</td>
                                    <td class="ltr-nums font-semibold">{{ $a['count'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-center text-ink-faint py-10">{{ __('لم يُسجَّل عملاء عن طريق وكلاء اليوم.') }}</p>
            @endif
        </section>
    </div>

    {{-- اليوم حسب النوع --}}
    @php($typeTotal = max(1, $t['buyers'] + $t['sellers'] + $t['others']))
    @php($chanTotal = max(1, $t['in_person'] + $t['remote']))
    <section class="panel p-5">
        <h2 class="font-semibold mb-4">{{ __('اليوم حسب النوع') }}</h2>
        <div class="grid md:grid-cols-3 gap-6 text-sm">
            <div class="space-y-2">
                <div class="flex justify-between"><span>{{ __('مشتري') }} <b class="ltr-nums">{{ $t['buyers'] }}</b></span><span>{{ __('بائع') }} <b class="ltr-nums">{{ $t['sellers'] }}</b></span></div>
                <div class="ov-stack" aria-hidden="true">
                    <i style="flex: {{ $t['buyers'] }}; background: var(--color-chart-buyer)"></i>
                    <i style="flex: {{ $t['sellers'] }}; background: var(--color-chart-seller)"></i>
                    <i style="flex: {{ $t['others'] }}; background: var(--color-chart-other)"></i>
                </div>
            </div>
            <div class="space-y-2">
                <div class="flex justify-between"><span>{{ __('حضوري') }} <b class="ltr-nums">{{ $t['in_person'] }}</b></span><span>{{ __('عن بُعد') }} <b class="ltr-nums">{{ $t['remote'] }}</b></span></div>
                <div class="ov-stack" aria-hidden="true">
                    <i style="flex: {{ $t['in_person'] }}; background: var(--color-chart-inperson)"></i>
                    <i style="flex: {{ $t['remote'] }}; background: var(--color-chart-remote)"></i>
                </div>
            </div>
            <div class="space-y-2">
                <div class="flex justify-between"><span>{{ __('تمت الخدمة') }} <b class="ltr-nums">{{ $t['completed'] }}</b></span><span>{{ __('لم يحضر') }} <b class="ltr-nums">{{ $t['no_show'] }}</b> · {{ __('ملغي') }} <b class="ltr-nums">{{ $t['cancelled'] }}</b></span></div>
                <div class="ov-stack" aria-hidden="true">
                    <i style="flex: {{ $t['completed'] }}; background: var(--color-ok)"></i>
                    <i style="flex: {{ $t['no_show'] }}; background: var(--color-danger)"></i>
                    <i style="flex: {{ $t['cancelled'] }}; background: var(--color-chart-other)"></i>
                </div>
            </div>
        </div>
    </section>
</div>
