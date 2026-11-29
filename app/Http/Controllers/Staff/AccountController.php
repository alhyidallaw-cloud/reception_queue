<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Desk;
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

    /**
     * مدير النظام يختار المكتب الذي يعمل عليه الآن ليقدر ينادي ويخدم من أي مكتب.
     * لا يُسمح بالتبديل وعنده عميل حالي حتى لا تنتقل خدمة جارية لمكتب آخر.
     */
    public function switchDesk(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'desk_id' => ['nullable', Rule::exists('desks', 'id')->where('is_active', true)],
        ]);
        $deskId = ($data['desk_id'] ?? null) ?: null;

        if ((int) $user->desk_id === (int) $deskId) {
            return back();
        }

        if ($user->activeVisit()) {
            return back()->with('error', __('أنهِ خدمة عميلك الحالي أو أرجعه للانتظار قبل تغيير المكتب.'));
        }

        $old = $user->desk_id;
        $user->forceFill(['desk_id' => $deskId, 'current_desk_id' => $deskId])->save();
        $label = $deskId ? __('مكتب :n', ['n' => Desk::find($deskId)?->number]) : __('بلا مكتب');
        AuditLog::record('account.desk_switched', $user, __(':name انتقل إلى :desk', ['name' => $user->name, 'desk' => $label]), ['desk_id' => [$old, $deskId]]);

        return back()->with('status', __('تعمل الآن على :desk.', ['desk' => $label]));
    }
}
