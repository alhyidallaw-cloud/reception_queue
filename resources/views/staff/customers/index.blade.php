@extends('layouts.panel')
@section('title', __('العملاء'))

@section('content')
<x-page-header :title="__('البحث عن عميل')" :subtitle="__('رقم الجوال هو المفتاح الأساسي لكل عميل. ابحث قبل الإضافة لتجنب تكرار السجل.')">
    <button type="button" class="btn btn-quiet" x-data @click="document.getElementById('save-only').open = true; document.getElementById('so-mobile').focus()">{{ __('حفظ عميل بدون زيارة') }}</button>
    <button type="button" class="btn btn-primary" x-data @click="$dispatch('open-remote')">{{ __('إضافة عميل عن بُعد') }}</button>
</x-page-header>

{{-- حفظ عميل في القاعدة فقط: لا يدخل الطابور ولا تُرسل له رسائل (مثل عميل تواصل بالليل) --}}
<details id="save-only" class="panel p-5 mb-6 max-w-2xl" @if ($errors->hasAny(['mobile', 'name', 'notes'])) open @endif>
    <summary class="font-semibold cursor-pointer">{{ __('حفظ عميل بدون زيارة (بدون طابور ولا رسائل)') }}</summary>
    <p class="text-sm text-ink-soft mt-2">{{ __('يُحفظ الاسم والجوال في قاعدة العملاء فقط. لا تُنشأ له تذكرة، ولا يظهر في قائمة الانتظار، ولا تُرسل له أي رسالة. إذا حضر لاحقًا يُسجَّل بنفس الرقم ويرتبط بنفس السجل.') }}</p>
    <form method="POST" action="{{ route('staff.customers.store') }}" class="grid md:grid-cols-2 gap-4 mt-4">
        @csrf
        <div>
            <label for="so-mobile" class="field-label">{{ __('رقم الجوال') }}</label>
            <input id="so-mobile" name="mobile" value="{{ old('mobile', $newMobile ? $q : '') }}" class="field ltr-nums" dir="ltr" inputmode="tel" placeholder="05XXXXXXXX" required>
            @error('mobile')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="so-name" class="field-label">{{ __('الاسم') }}</label>
            <input id="so-name" name="name" value="{{ old('name') }}" class="field" required maxlength="100">
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="md:col-span-2">
            <label for="so-notes" class="field-label">{{ __('ملاحظات (اختياري)') }}</label>
            <textarea id="so-notes" name="notes" rows="2" class="field" maxlength="2000" placeholder="{{ __('مثال: تواصل بالليل، يرغب بالبيع عن طريق بنك الجزيرة') }}">{{ old('notes') }}</textarea>
            @error('notes')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="md:col-span-2">
            <button class="btn btn-primary">{{ __('حفظ العميل') }}</button>
        </div>
    </form>
</details>

<form class="flex gap-2 max-w-xl mb-6" role="search">
    <label for="q" class="sr-only">{{ __('رقم الجوال أو الاسم') }}</label>
    <input id="q" name="q" value="{{ $q }}" class="field !py-2.5 !text-base" placeholder="{{ __('رقم الجوال أو الاسم') }}" autofocus>
    <button class="btn btn-primary !px-6">{{ __('بحث') }}</button>
</form>

@if ($results === null)
    <p class="text-ink-faint">{{ __('اكتب رقم الجوال (مثل 0551234567) أو جزءًا من الاسم.') }}</p>
@elseif ($results->isEmpty())
    <div class="panel px-6 py-10 text-center">
        <p class="font-semibold">{{ __('لا يوجد عميل مطابق لـ ":q"', ['q' => $q]) }}</p>
        @if ($newMobile)
            <p class="text-ink-faint mt-1">{{ __('الرقم غير مسجل. يمكنك إضافته الآن كعميل عن بُعد.') }}</p>
            <button type="button" class="btn btn-primary mt-4" x-data @click="$dispatch('open-remote', { mobile: @js($q) })">{{ __('إضافة هذا الرقم') }}</button>
        @endif
    </div>
@else
    <div class="panel overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('الاسم') }}</th>
                    <th>{{ __('الجوال') }}</th>
                    <th>{{ __('الزيارات') }}</th>
                    <th>{{ __('آخر زيارة') }}</th>
                    <th class="w-1"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($results as $c)
                    <tr>
                        <td class="font-semibold">{{ $c->name }}</td>
                        <td class="ltr-nums text-start">{{ $c->displayMobile() }}</td>
                        <td class="ltr-nums text-start">{{ $c->visits_count }}</td>
                        <td class="text-ink-soft">{{ $c->last_visit_at?->translatedFormat('j F Y') ?? '—' }}</td>
                        <td><a href="{{ route('staff.customers.show', $c) }}" class="btn btn-quiet btn-sm">{{ __('السجل') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $results->links() }}
@endif

@include('staff.partials.remote-modal')
@endsection
