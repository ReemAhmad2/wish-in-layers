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
        $request->merge(array_map(Money::parse(...), $request->only(['amount', 'rate', ...Till::FIELDS])));
        $currency = $request->input('currency') === 'lbp' ? 'lbp' : 'usd';

        return [
            'details' => [...($optional ? ['nullable', 'required_with:amount,paid_usd,paid_lbp'] : ['required']), 'string', 'max:2000'],
            'ordered_on' => [...($optional ? ['nullable', 'required_with:details'] : ['required']), 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
            'amount' => ['nullable', 'required_with:paid_usd,paid_lbp', ...Money::rules($currency)],
            'currency' => ['nullable', 'required_with:amount', Rule::in(array_keys(Money::CURRENCIES))],
            'rate' => ['nullable', ...Rate::RULES],
            ...Till::rules(required: false), ...Till::backRules(),
            'paid_on' => ['nullable', 'required_with:paid_usd,paid_lbp', 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
        ];
    }

    /** سعر الصرف بينحفظ مع الطلب: الجديد من سعر الداشبورد، والقديم بيضل على سعره. */
    public static function fill(CustomerOrder $order, array $data): CustomerOrder
    {
        $amount = $data['amount'] ?? null;

        return $order->fill([
            'details' => $data['details'], 'ordered_on' => $data['ordered_on'],
            'amount' => $amount, 'currency' => $amount === null ? null : $data['currency'],
            'rate' => $amount === null ? null : (int) (($order->exists ? $data['rate'] ?? null : null) ?? $order->rate ?? Rate::current()),
        ]);
    }

    /** الدفع اللي مع الطلب الجديد. بينحسب قبل أي حفظ، حتى الغلط ما يترك شي وراه. */
    public static function payment(CustomerOrder $order, array $data): array
    {
        return $order->amount === null ? [] : Till::settle($order->currency, $order->rate, $order->both(), $data);
    }
}
