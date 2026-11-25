<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use IntlDateFormatter;

/**
 * أوقات الصلاة بطريقة أم القرى (حساب فلكي محلي بدون خدمة خارجية):
 * الفجر عند 18.5° تحت الأفق، العصر بظل المثل (الجمهور)، والعشاء بعد المغرب
 * بـ 90 دقيقة (120 في رمضان). الخوارزمية من PrayTimes.org.
 */
class PrayerTimes
{
    public const KEYS = ['fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha'];

    private const FAJR_ANGLE = 18.5;
    private const RISE_SET_ANGLE = 0.833;

    public function __construct(
        private readonly float $lat,
        private readonly float $lng,
        private readonly string $timezone,
    ) {}

    public static function fromSettings(): self
    {
        return new self(
            (float) setting('prayer_lat', 24.7136),
            (float) setting('prayer_lng', 46.6753),
            config('app.timezone'),
        );
    }

    /** @return array<string, CarbonImmutable> أوقات اليوم بالتوقيت المحلي */
    public function forDate(CarbonImmutable $date): array
    {
        $date = $date->setTimezone($this->timezone)->startOfDay();
        $offset = $date->utcOffset() / 60;
        $jd = $this->julian($date->year, $date->month, $date->day) - $this->lng / (15 * 24);

        // تقريب أول بالأوقات الافتراضية ثم إعادة الحساب بها
        $t = ['fajr' => 5, 'sunrise' => 6, 'dhuhr' => 12, 'asr' => 13, 'maghrib' => 18];
        for ($i = 0; $i < 2; $i++) {
            $p = array_map(fn ($h) => $h / 24, $t);
            $t = [
                'fajr' => $this->sunAngleTime($jd, self::FAJR_ANGLE, $p['fajr'], true),
                'sunrise' => $this->sunAngleTime($jd, self::RISE_SET_ANGLE, $p['sunrise'], true),
                'dhuhr' => $this->midDay($jd, $p['dhuhr']),
                'asr' => $this->asrTime($jd, 1, $p['asr']),
                'maghrib' => $this->sunAngleTime($jd, self::RISE_SET_ANGLE, $p['maghrib']),
            ];
        }

        $times = [];
        foreach ($t as $key => $hours) {
            $times[$key] = $date->addMinutes((int) round(($hours + $offset - $this->lng / 15) * 60));
        }
        $times['isha'] = $times['maghrib']->addMinutes($this->isRamadan($date) ? 120 : 90);

        return array_merge(array_flip(self::KEYS), $times);
    }

    private function isRamadan(CarbonImmutable $date): bool
    {
        if (! class_exists(IntlDateFormatter::class)) {
            return false;
        }
        $fmt = new IntlDateFormatter('en@calendar=islamic-umalqura', IntlDateFormatter::NONE, IntlDateFormatter::NONE, $this->timezone, IntlDateFormatter::TRADITIONAL, 'M');

        return (int) $fmt->format($date->setTime(12, 0)) === 9;
    }

    private function julian(int $year, int $month, int $day): float
    {
        if ($month <= 2) {
            $year--;
            $month += 12;
        }
        $a = floor($year / 100);
        $b = 2 - $a + floor($a / 4);

        return floor(365.25 * ($year + 4716)) + floor(30.6001 * ($month + 1)) + $day + $b - 1524.5;
    }

    /** @return array{0: float, 1: float} الميل الشمسي ومعادلة الزمن */
    private function sun(float $jd): array
    {
        $d = $jd - 2451545.0;
        $g = $this->fixAngle(357.529 + 0.98560028 * $d);
        $q = $this->fixAngle(280.459 + 0.98564736 * $d);
        $l = $this->fixAngle($q + 1.915 * $this->sin($g) + 0.020 * $this->sin(2 * $g));
        $e = 23.439 - 0.00000036 * $d;
        $ra = $this->atan2($this->cos($e) * $this->sin($l), $this->cos($l)) / 15;

        return [rad2deg(asin($this->sin($e) * $this->sin($l))), $q / 15 - $this->fixHour($ra)];
    }

    private function midDay(float $jd, float $time): float
    {
        return $this->fixHour(12 - $this->sun($jd + $time)[1]);
    }

    private function sunAngleTime(float $jd, float $angle, float $time, bool $beforeNoon = false): float
    {
        $decl = $this->sun($jd + $time)[0];
        $noon = $this->midDay($jd, $time);
        $cos = (-$this->sin($angle) - $this->sin($decl) * $this->sin($this->lat)) / ($this->cos($decl) * $this->cos($this->lat));
        $t = rad2deg(acos(max(-1, min(1, $cos)))) / 15;

        return $noon + ($beforeNoon ? -$t : $t);
    }

    private function asrTime(float $jd, int $factor, float $time): float
    {
        $decl = $this->sun($jd + $time)[0];
        $angle = -rad2deg(atan(1 / ($factor + tan(deg2rad(abs($this->lat - $decl))))));

        return $this->sunAngleTime($jd, $angle, $time);
    }

    private function sin(float $d): float
    {
        return sin(deg2rad($d));
    }

    private function cos(float $d): float
    {
        return cos(deg2rad($d));
    }

    private function atan2(float $y, float $x): float
    {
        return rad2deg(atan2($y, $x));
    }

    private function fixAngle(float $a): float
    {
        return $a - 360 * floor($a / 360);
    }

    private function fixHour(float $a): float
    {
        return $a - 24 * floor($a / 24);
    }
}
