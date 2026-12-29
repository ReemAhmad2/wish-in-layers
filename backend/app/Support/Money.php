<?php

namespace App\Support;

/** الدولار والليرة: كتابة المبالغ وتحويلها. */
class Money
{
    public const CURRENCIES = ['usd' => 'دولار', 'lbp' => 'ليرة لبنانية'];

    public static function other(string $currency): string
    {
        return $currency === 'usd' ? 'lbp' : 'usd';
    }

    /** قيمة مبلغ من العملة التانية، بالعملة $to. */
    public static function convert(float|string $amount, string $to, int|string $rate): float
    {
        return $to === 'usd' ? round((float) $amount / (int) $rate, 2) : round((float) $amount * (int) $rate);
    }

    /** @return array{usd: float, lbp: float} */
    public static function both(float|string $amount, string $currency, int|string $rate): array
    {
        $other = self::other($currency);

        return array_merge(['usd' => 0, 'lbp' => 0], [$currency => (float) $amount, $other => self::convert($amount, $other, $rate)]);
    }

    public static function format(float|string $amount, string $currency): string
    {
        $amount = round((float) $amount, 2);
        $sign = $amount < 0 ? '-' : '';
        $number = self::input(abs($amount));

        return $currency === 'usd' ? "$sign\$$number" : "$sign$number ل.ل";
    }

    /** الرقم متل ما بيبين بالخانة: 1,500,000 أو 12.50 */
    public static function input(float|string|null $amount): string
    {
        if ($amount === null) {
            return '';
        }
        $amount = round((float) $amount, 2);

        return number_format($amount, floor($amount) === $amount ? 0 : 2);
    }

    /** بيقبل الأرقام العربية وفواصل الآلاف. الصيغة الغلط بترجع متل ما هي حتى يرفضها التحقق، مش تنحفظ رقم تاني. */
    public static function parse(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }
        $text = strtr(self::digits($value), ['٬' => ',', '٫' => '.']);
        $text = preg_replace('/\s+/u', '', $text);

        return preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $text) ? str_replace(',', '', $text) : $text;
    }

    public static function digits(string $text): string
    {
        return strtr($text, array_combine(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
            [...range(0, 9), ...range(0, 9)],
        ));
    }

    /** الليرة بلا كسور، والدولار لحد سنتين. أقل من ألف ليرة يعني انكتبت "300" بدل 300,000. */
    public static function rules(?string $currency): array
    {
        return ['bail', 'regex:'.($currency === 'lbp' ? '/^\d{1,13}$/' : '/^\d{1,12}(\.\d{1,2})?$/'), 'numeric', $currency === 'lbp' ? 'gte:1000' : 'gt:0'];
    }
}
