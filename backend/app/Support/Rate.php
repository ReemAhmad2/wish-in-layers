<?php

namespace App\Support;

use App\Models\Setting;

/** سعر صرف الدولار بالليرة، من صفحة "سعر الصرف" بالداشبورد. */
class Rate
{
    public const DEFAULT = 90000;

    public const RULES = ['bail', 'regex:/^\d+$/', 'integer', 'between:1000,10000000'];

    public static function current(): int
    {
        return (int) (Setting::section('exchange')['rate'] ?? self::DEFAULT);
    }

    public static function set(int $rate): void
    {
        Setting::updateOrCreate(['key' => 'exchange'], ['value' => ['rate' => $rate]]);
    }
}
