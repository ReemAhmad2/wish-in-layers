<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** من تاريخ لتاريخ، واليومين داخلين. إذا ما انحدد: الشهر الحالي. */
class Period
{
    public function __construct(public string $from, public string $to) {}

    public static function fromRequest(Request $request): self
    {
        $from = self::date($request->input('from')) ?? today()->startOfMonth()->format('Y-m-d');
        $to = self::date($request->input('to')) ?? max($from, today()->endOfMonth()->format('Y-m-d'));

        return $from <= $to ? new self($from, $to) : new self($to, $from);
    }

    public static function month(Carbon $day): self
    {
        return new self($day->copy()->startOfMonth()->format('Y-m-d'), $day->copy()->endOfMonth()->format('Y-m-d'));
    }

    /** @return array<string, self> */
    public static function presets(): array
    {
        return [
            'هذا الشهر' => self::month(today()),
            'الشهر الماضي' => self::month(today()->subMonthNoOverflow()),
            'هذه السنة' => new self(today()->startOfYear()->format('Y-m-d'), today()->endOfYear()->format('Y-m-d')),
            'السنة الماضية' => new self(today()->subYearNoOverflow()->startOfYear()->format('Y-m-d'), today()->subYearNoOverflow()->endOfYear()->format('Y-m-d')),
        ];
    }

    public function contains(string $date): bool
    {
        return $this->from <= $date && $date <= $this->to;
    }

    /** whereDate لأن SQLite بيخزّن التاريخ مع وقت، وبلاها آخر يوم بيضيع. */
    public function apply($query, string $column)
    {
        return $query->whereDate($column, '>=', $this->from)->whereDate($column, '<=', $this->to);
    }

    /** @return array{from: string, to: string} */
    public function query(): array
    {
        return ['from' => $this->from, 'to' => $this->to];
    }

    public static function date(mixed $value): ?string
    {
        return is_string($value) && Carbon::hasFormatWithModifiers($value, 'Y-m-d')
            && Carbon::createFromFormat('!Y-m-d', $value)->format('Y-m-d') === $value ? $value : null;
    }
}
