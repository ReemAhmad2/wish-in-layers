<?php

namespace App\Support;

use App\Models\AccountEntry;
use Illuminate\Validation\ValidationException;

/** زبون بيدفع دولار وليرة مع بعض: سطر لكل عملة، والدين بينزل بعملته هو. */
class MixedPayment
{
    /** خانة المبلغ بالعملة التانية، ومعها سعر الصرف. */
    public static function rules(string $currency, string $field = 'other_amount'): array
    {
        return [
            $field => ['nullable', ...Money::rules(Money::other($currency))],
            'rate' => ['nullable', "required_with:$field", 'bail', 'regex:/^\d+$/', 'integer', 'between:1000,10000000'],
        ];
    }

    /** قديش بيسوى المبلغ المقبوض بعملة الدين. */
    public static function convert(float|string $received, string $debtCurrency, int|string $rate): float
    {
        return $debtCurrency === 'usd' ? round((float) $received / (int) $rate, 2) : round((float) $received * (int) $rate);
    }

    /** الخانات اللي بتنحفظ لدفعة بغير عملة الدين. */
    public static function attributes(float|string $received, string $debtCurrency, int|string $rate, string $field = 'other_amount'): array
    {
        $amount = self::convert($received, $debtCurrency, $rate);
        if ($amount <= 0) {
            throw ValidationException::withMessages([$field => 'المبلغ صغير جداً على سعر الصرف هذا.']);
        }

        return ['amount' => $amount, 'received_amount' => $received, 'received_currency' => Money::other($debtCurrency), 'rate' => $rate];
    }

    /** @param array $base كل شي مشترك: currency و customer_id و entry_date ... */
    public static function record(array $base, float|string|null $same, float|string|null $other, int|string|null $rate, string $field = 'other_amount'): void
    {
        $base['type'] = 'payment';
        // قبل الحفظ، حتى ما ينحفظ نص الدفعة إذا التاني غلط
        $converted = filled($other) ? self::attributes($other, $base['currency'], $rate, $field) : null;
        if (filled($same)) {
            AccountEntry::create([...$base, 'amount' => $same]);
        }
        if ($converted) {
            AccountEntry::create([...$base, ...$converted]);
        }
    }

    /** آخر سعر صرف مستعمل، حتى ما ينكتب كل مرة. */
    public static function lastRate(): ?int
    {
        return AccountEntry::whereNotNull('rate')->latest('id')->value('rate');
    }
}
