<?php

namespace App\Enums;

/** صفة العميل عند التسجيل: أصالة عن نفسه أو وكيل عن غيره */
enum ActingAs: string
{
    case Self = 'self';
    case Company = 'company';
    case Person = 'person';

    public function label(): string
    {
        return match ($this) {
            self::Self => __('أصالة عن نفسه'),
            self::Company => __('وكيل عن شركة'),
            self::Person => __('وكيل عن شخص'),
        };
    }

    public function isAgent(): bool
    {
        return $this !== self::Self;
    }
}
