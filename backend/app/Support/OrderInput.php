<?php

namespace App\Support;

use App\Models\CustomerOrder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** خانات الطلب، مشتركة بين صفحة الطلبات وصفحة الزبون. */
class OrderInput
{
    /** @param bool $optional صفحة "زبون جديد": الطلب كله اختياري */
    public static function rules(Request $request, bool $optional = false): array
    {
        $request->merge(array_map(Money::parse(...), $request->only(['amount', 'paid_usd', 'paid_lbp', 'rate'])));
        $currency = $request->input('currency') === 'lbp' ? 'lbp' : 'usd';
        $other = Money::other($currency);

        return [
            'details' => [...($optional ? ['nullable', 'required_with:amount,paid_usd,paid_lbp'] : ['required']), 'string', 'max:2000'],
            'ordered_on' => [...($optional ? ['nullable', 'required_with:details'] : ['required']), 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
            'amount' => ['nullable', 'required_with:paid_usd,paid_lbp', ...Money::rules($currency), function ($attribute, $value, $fail) use ($request, $currency) {
                if ($error = self::checkTotal($request, $currency)) {
                    $fail($error);
                }
            }],
            'currency' => ['nullable', 'required_with:amount', Rule::in(array_keys(Money::CURRENCIES))],
            "paid_$currency" => ['nullable', ...Money::rules($currency)],
            ...MixedPayment::rules($currency, "paid_$other"),
            'paid_on' => ['nullable', 'required_with:paid_usd,paid_lbp', 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
        ];
    }

    public static function fill(CustomerOrder $order, array $data): CustomerOrder
    {
        $amount = $data['amount'] ?? null;

        return $order->fill([
            'details' => $data['details'], 'ordered_on' => $data['ordered_on'],
            'amount' => $amount, 'currency' => $amount === null ? null : $data['currency'],
        ]);
    }

    /** الدفعة اللي مع الطلب الجديد: دولار أو ليرة أو التنين. */
    public static function pay(CustomerOrder $order, array $data): void
    {
        if ($order->currency === null) {
            return;
        }
        $other = 'paid_'.Money::other($order->currency);
        MixedPayment::record([
            'type' => 'payment',
            'currency' => $order->currency, 'customer_id' => $order->customer_id,
            'customer_order_id' => $order->id, 'entry_date' => $data['paid_on'] ?? null,
        ], $data["paid_$order->currency"] ?? null, $data[$other] ?? null, $data['rate'] ?? null, $other);
    }

    /** صفر زيادة بالغلط. الدفع بالعملة التانية بيتقرّب، فمسموح فرق دولار. */
    private static function checkTotal(Request $request, string $currency): ?string
    {
        [$price, $same, $other, $rate] = [$request->input('amount'), $request->input("paid_$currency"), $request->input('paid_'.Money::other($currency)), $request->input('rate')];
        if (! is_numeric($price)) {
            return null;
        }
        $total = is_numeric($same) ? (float) $same : 0;
        $spare = 0;
        if (is_numeric($other) && is_numeric($rate) && (int) $rate > 0) {
            $total += MixedPayment::convert($other, $currency, $rate);
            $spare = $currency === 'usd' ? 1 : (int) $rate;
        }

        return round($total - (float) $price - $spare, 2) > 0 ? 'المبلغ المدفوع أكبر من سعر الطلب.' : null;
    }
}
