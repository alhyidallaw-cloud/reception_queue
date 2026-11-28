<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** صفحة حساب الموظف: يغيّر بريده وكلمة مروره فقط، بتأكيد كلمة المرور الحالية */
class StaffAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    public function test_employee_updates_email_and_password_with_correct_current_password(): void
    {
        $user = $this->employee(1);
        $user->forceFill(['password' => Hash::make('OldPass123')])->save();

        $this->actingAs($user)->put('/staff/account', [
            'email' => 'me@example.com',
            'password' => 'NewPass456',
            'password_confirmation' => 'NewPass456',
            'current_password' => 'OldPass123',
        ])->assertRedirect();

        $user->refresh();
        $this->assertSame('me@example.com', $user->email);
        $this->assertTrue(Hash::check('NewPass456', $user->password));
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = $this->employee(1);
        $user->forceFill(['password' => Hash::make('OldPass123'), 'email' => 'old@example.com'])->save();

        $this->actingAs($user)->put('/staff/account', [
            'email' => 'new@example.com',
            'current_password' => 'wrong',
        ])->assertSessionHasErrors('current_password');

        $this->assertSame('old@example.com', $user->fresh()->email);
    }

    public function test_password_must_be_confirmed(): void
    {
        $user = $this->employee(1);
        $user->forceFill(['password' => Hash::make('OldPass123')])->save();

        $this->actingAs($user)->put('/staff/account', [
            'password' => 'NewPass456',
            'password_confirmation' => 'different',
            'current_password' => 'OldPass123',
        ])->assertSessionHasErrors('password');
    }

    public function test_employee_cannot_change_name_desk_or_role_from_account(): void
    {
        $user = $this->employee(1);
        $user->forceFill(['password' => Hash::make('OldPass123')])->save();
        $otherDesk = \App\Models\Desk::where('number', '2')->value('id');

        $this->actingAs($user)->put('/staff/account', [
            'name' => 'اسم مزيف',
            'desk_id' => $otherDesk,
            'role' => 'admin',
            'current_password' => 'OldPass123',
        ])->assertRedirect();

        $user->refresh();
        $this->assertNotSame('اسم مزيف', $user->name);
        $this->assertNotSame($otherDesk, $user->desk_id);
        $this->assertFalse($user->isAdmin());
    }
}
