@extends('layouts.panel')
@section('title', __('حسابي'))

@section('content')
<div class="max-w-xl">
    <x-page-header :title="__('حسابي')" :subtitle="__('غيّر بريدك وكلمة مرورك. لتغيير اسمك أو مكتبك تواصل مع الإدارة.')" />

    {{-- بيانات ثابتة يحددها المدير --}}
    <div class="panel p-5 mb-5 grid grid-cols-2 gap-4 text-sm">
        <div>
            <div class="text-ink-faint">{{ __('الاسم') }}</div>
            <div class="font-bold mt-0.5">{{ $user->name }}</div>
        </div>
        <div>
            <div class="text-ink-faint">{{ __('اسم المستخدم') }}</div>
            <div class="font-bold mt-0.5 font-num" dir="ltr" style="text-align: right">{{ $user->username }}</div>
        </div>
        <div>
            <div class="text-ink-faint">{{ __('المكتب') }}</div>
            <div class="font-bold mt-0.5">{{ $user->desk ? __('مكتب :n', ['n' => $user->desk->number]) : __('لم يُحدد بعد') }}</div>
        </div>
        <div>
            <div class="text-ink-faint">{{ __('الصلاحية') }}</div>
            <div class="font-bold mt-0.5">{{ $user->role->label() }}</div>
        </div>
    </div>

    <form method="POST" action="{{ route('staff.account.update') }}" class="panel p-6 grid gap-5">
        @csrf
        @method('PUT')

        <div>
            <label for="email" class="field-label">{{ __('البريد الإلكتروني') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" class="field" dir="ltr" autocomplete="email">
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <hr class="border-line">
        <p class="text-sm text-ink-faint -mb-2">{{ __('لتغيير كلمة المرور، اكتب الجديدة وأكّدها. اتركها فارغة للإبقاء على الحالية.') }}</p>

        <div x-data="{ show: false }" class="grid gap-5">
            <div>
                <label for="password" class="field-label">{{ __('كلمة المرور الجديدة') }}</label>
                <div class="relative">
                    <input id="password" :type="show ? 'text' : 'password'" name="password" class="field !pe-20" dir="ltr" autocomplete="new-password">
                    <button type="button" @click="show = !show" class="absolute inset-y-0 end-0 px-4 text-sm font-medium text-gold-dark" x-text="show ? '{{ __('إخفاء') }}' : '{{ __('إظهار') }}'">{{ __('إظهار') }}</button>
                </div>
                <p class="field-hint">{{ __('8 أحرف على الأقل.') }}</p>
                @error('password')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="field-label">{{ __('تأكيد كلمة المرور الجديدة') }}</label>
                <input id="password_confirmation" :type="show ? 'text' : 'password'" name="password_confirmation" class="field" dir="ltr" autocomplete="new-password">
            </div>
        </div>

        <hr class="border-line">
        <div>
            <label for="current_password" class="field-label">{{ __('كلمة مرورك الحالية') }}</label>
            <input id="current_password" type="password" name="current_password" class="field" dir="ltr" autocomplete="current-password" required>
            <p class="field-hint">{{ __('مطلوبة لتأكيد أي تغيير.') }}</p>
            @error('current_password')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="flex gap-2 pt-1">
            <button class="btn btn-primary">{{ __('حفظ') }}</button>
            <a href="{{ route('staff.dashboard') }}" class="btn btn-quiet">{{ __('رجوع') }}</a>
        </div>
    </form>
</div>
@endsection
