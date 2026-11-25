<?php

namespace Tests\Unit;

use App\Support\PrayerTimes;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class PrayerTimesTest extends TestCase
{
    /** الرياض بطريقة أم القرى، بفارق دقائق قليلة عن التقويم الرسمي */
    public function test_riyadh_times_are_close_to_umm_al_qura(): void
    {
        $times = (new PrayerTimes(24.7136, 46.6753, 'Asia/Riyadh'))->forDate(CarbonImmutable::parse('2026-11-25', 'Asia/Riyadh'));

        $expected = ['fajr' => '04:56', 'sunrise' => '06:17', 'dhuhr' => '11:42', 'asr' => '14:44', 'maghrib' => '17:06', 'isha' => '18:36'];
        $this->assertSame(PrayerTimes::KEYS, array_keys($times));
        foreach ($expected as $key => $hm) {
            $diff = abs($times[$key]->diffInMinutes(CarbonImmutable::parse("2026-11-25 $hm", 'Asia/Riyadh'), false));
            $this->assertLessThanOrEqual(4, $diff, "$key: {$times[$key]->format('H:i')}");
        }
        $this->assertSame(90, (int) $times['maghrib']->diffInMinutes($times['isha']));
    }
}
