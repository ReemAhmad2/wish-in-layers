<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

/** حساب الدفع بالدولار والليرة سوا، والباقي اللي بيرجع للزبون. */
class Till
{
    /** خانات المبلغ بالعملتين: وحدة منهم بتكفي. */
    public static function rules(bool $required = true): array
    {
        return [
            'paid_usd' => ['nullable', ...($required ? ['required_without:paid_lbp'] : []), ...Money::rules('usd')],
            'paid_lbp' => ['nullable', ...Money::rules('lbp')],
        ];
    }

    /** الباقي اللي رجع للزبون: ممكن يكون مبلغ صغير، فما إله حد أدنى. */
    public static function backRules(): array
    {
        return [
            'back_usd' => ['nullable', 'bail', 'regex:/^\d{1,12}(\.\d{1,2})?$/'],
            'back_lbp' => ['nullable', 'bail', 'regex:/^\d{1,13}$/'],
        ];
    }

    public const FIELDS = ['paid_usd', 'paid_lbp', 'back_usd', 'back_lbp'];

    /**
     * سطور الدفع على طلب: دفعة لكل عملة انقبضت، و"باقي" لكل عملة رجعت أكتر ما انقبضت.
     *
     * @param  array{usd: float, lbp: float}  $due  المطلوب، نفس المبلغ بالعملتين
     * @return array<int, array> type و amount (بعملة الطلب) و rate، ومعهم received إذا بالعملة التانية
     */
    public static function settle(string $currency, int $rate, array $due, array $data): array
    {
        $paid = self::pick($data, 'paid');
        $back = self::pick($data, 'back');
        if (! array_sum($paid)) {
            return array_sum($back) ? throw ValidationException::withMessages(['back_usd' => 'اكتب المبلغ الذي دفعه الزبون أولاً.']) : [];
        }
        $other = Money::other($currency);
        $worth = fn (array $amounts, string $in) => $amounts[$in] + Money::convert($amounts[Money::other($in)], $in, $rate);
        $change = ['usd' => round($worth($paid, 'usd') - $due['usd'], 2), 'lbp' => round($worth($paid, 'lbp') - $due['lbp'])];
        $over = $change['usd'] >= 0.01 && $change['lbp'] >= 1;

        if (! $over && array_sum($back)) {
            throw ValidationException::withMessages(['back_usd' => 'لا يوجد باقٍ للزبون: ما دفعه لا يزيد عن المطلوب.']);
        }
        if ($over && ! array_sum($back)) {
            $back = self::defaultBack($paid, $change, $rate);
        }
        // فرق الفراطة لحد دولار مقبول، لأن ما في عملات صغيرة
        if ($over && abs($worth($back, 'usd') - $change['usd']) > 1) {
            throw ValidationException::withMessages(['back_usd' => 'الباقي المكتوب غير مطابق. يجب أن يكون '.Money::format($change['usd'], 'usd').' أي '.Money::format($change['lbp'], 'lbp').'.']);
        }

        $lines = [];
        foreach ([$currency, $other] as $unit) {
            $net = round($paid[$unit] - $back[$unit], 2);
            if ($net != 0) {
                $lines[] = ['type' => $net > 0 ? 'payment' : 'change', ...self::line($currency, $unit, abs($net), $rate)];
            }
        }

        return $over ? self::absorb($lines, $due[$currency], $currency) : $lines;
    }

    /** مبلغ بأي عملة، محسوب بعملة الدين. */
    public static function line(string $currency, string $unit, float $received, int $rate): array
    {
        if ($unit === $currency) {
            return ['amount' => $received, 'received_amount' => null, 'received_currency' => null, 'rate' => $rate];
        }
        $amount = Money::convert($received, $currency, $rate);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['paid_'.$unit => 'المبلغ صغير جداً على سعر الصرف هذا.']);
        }

        return ['amount' => $amount, 'received_amount' => $received, 'received_currency' => $unit, 'rate' => $rate];
    }

    /**
     * دفعة على حساب الزبون، مش على طلب محدد: كل عملة بتسكّر دينها أول،
     * والزايد بيسكّر دين العملة التانية، واللي بيبقى رصيد للزبون.
     *
     * @param  array{usd: float, lbp: float}  $debts
     */
    public static function allocate(array $debts, int $rate, array $data): array
    {
        $left = self::pick($data, 'paid');
        $own = [];
        foreach ($left as $unit => $amount) {
            $own[$unit] = min($amount, max($debts[$unit], 0));
            $left[$unit] = round($amount - $own[$unit], 2);
            $debts[$unit] -= $own[$unit];
        }
        $lines = [];
        foreach ($left as $unit => $amount) {
            $other = Money::other($unit);
            $need = $debts[$other] > 0 ? Money::convert($debts[$other], $unit, $rate) : 0;
            if ($amount > 0 && $need > 0) {
                // أقل من 10 سنت فرق تقريب، مش رصيد
                $covers = $amount >= $need || Money::convert($amount, $other, $rate) >= round($debts[$other], 2);
                $spare = $covers ? max(round($amount - $need, 2), 0) : 0;
                if ($spare < ($unit === 'usd' ? 0.1 : $rate / 10)) {
                    $spare = 0;
                }
                $line = self::line($other, $unit, round($amount - $spare, 2), $rate);
                $lines[] = ['currency' => $other, ...$line, ...($covers ? ['amount' => round($debts[$other], 2)] : [])];
                $amount = $spare;
            }
            if (($total = round($own[$unit] + $amount, 2)) > 0) {
                array_unshift($lines, ['currency' => $unit, ...self::line($unit, $unit, $total, $rate)]);
            }
        }

        return $lines;
    }

    /** @return array{usd: float, lbp: float} */
    private static function pick(array $data, string $prefix): array
    {
        return ['usd' => (float) ($data[$prefix.'_usd'] ?? 0), 'lbp' => (float) ($data[$prefix.'_lbp'] ?? 0)];
    }

    /** دفع ليرة بس: الباقي ليرة. غير هيك: دولارات صحيحة، والكسور ليرة. نفس حساب admin.js. */
    private static function defaultBack(array $paid, array $change, int $rate): array
    {
        $usd = $paid['usd'] > 0 ? floor($change['usd']) : 0;

        return ['usd' => $usd, 'lbp' => max($change['lbp'] - $usd * $rate, 0)];
    }

    /** الزبون دفع كل المطلوب وأخد الباقي: فرق التقريب ما بيضل دين ولا رصيد. */
    private static function absorb(array $lines, float $due, string $currency): array
    {
        // الأحسن على سطر بالعملة التانية. وإلا منحفظ المبلغ الفعلي للصندوق لحال
        $rest = round(array_sum(array_map(fn ($line) => $line['type'] === 'payment' ? $line['amount'] : -$line['amount'], $lines)) - $due, 2);
        foreach ($lines as $i => $line) {
            $fixed = round($line['amount'] + ($line['type'] === 'payment' ? -$rest : $rest), 2);
            if (isset($line['received_currency']) && $fixed > 0) {
                $lines[$i]['amount'] = $fixed;

                return $lines;
            }
        }
        if ($rest != 0 && $lines && ($fixed = round($lines[0]['amount'] + ($lines[0]['type'] === 'payment' ? -$rest : $rest), 2)) > 0) {
            $lines[0] = ['amount' => $fixed, 'received_amount' => $lines[0]['amount'], 'received_currency' => $currency] + $lines[0];
        }

        return $lines;
    }
}
