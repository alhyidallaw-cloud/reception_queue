<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** حساب الموظف: يغيّر بريده وكلمة مروره بنفسه (لا الاسم ولا المكتب ولا الصلاحية) */
class AccountController extends Controller
{
    public function edit(Request $request)
    {
        return view('staff.account', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            // تأكيد كلمة المرور الحالية قبل أي تغيير
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.required' => __('اكتب كلمة مرورك الحالية للتأكيد.'),
            'current_password.current_password' => __('كلمة المرور الحالية غير صحيحة.'),
            'password.confirmed' => __('تأكيد كلمة المرور لا يطابق.'),
        ]);

        $changes = [];
        if (($data['email'] ?? null) !== $user->email) {
            $changes[] = 'email';
            $user->email = $data['email'] ?? null;
        }
        if (! empty($data['password'])) {
            $changes[] = 'password';
            $user->password = Hash::make($data['password']);
        }

        if (! $changes) {
            return back()->with('status', __('لا تغييرات.'));
        }

        $user->save();
        AuditLog::record('account.updated', $user, __(':name حدّث بيانات حسابه', ['name' => $user->name]), ['fields' => $changes]);

        return back()->with('status', __('حُفظت بيانات حسابك.'));
    }
}
