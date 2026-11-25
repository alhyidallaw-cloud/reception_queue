<?php

use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - «صفتك» في الآيباد: أصالة عن نفسه، أو وكيل عن شركة أو عن شخص (مع اسم الشركة أو الموكّل)
 * - نص الشريط المتحرك الجديد لشاشة العرض (إن لم يغيّره المدير)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->string('acting_as', 10)->nullable()->after('via_detail');
            $table->string('acting_for', 150)->nullable()->after('acting_as');
        });

        DB::table('settings')->where('key', 'ticker_messages')
            ->where('value', "أهلًا بكم في شركة سلطان الهيضل\nيرجى إحضار الهوية الوطنية وصك العقار\nتابع رقمك على الشاشة أو على واتساب")
            ->delete();
        app(Settings::class)->flush();
    }

    public function down(): void
    {
        Schema::table('visits', fn (Blueprint $t) => $t->dropColumn(['acting_as', 'acting_for']));
    }
};
