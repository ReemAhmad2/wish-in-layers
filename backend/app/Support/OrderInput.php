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
        $request->merge(array_map(Money::parse(...), $request->only(['amount', 'paid'])));
        $currency = is_string($request->input('currency')) ? $request->input('currency') : null;

        return [
            'details' => [...($optional ? ['nullable', 'required_with:amount,paid'] : ['required']), 'string', 'max:2000'],
            'ordered_on' => [...($optional ? ['nullable', 'required_with:details'] : ['required']), 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
            'amount' => ['nullable', 'required_with:paid', ...Money::rules($currency)],
            'currency' => ['nullable', 'required_with:amount', Rule::in(array_keys(Money::CURRENCIES))],
            'paid' => ['nullable', ...Money::rules($currency), function ($attribute, $value, $fail) use ($request) {
                if (is_numeric($request->input('amount')) && $value > $request->input('amount')) {
                    $fail('المبلغ المدفوع أكبر من سعر الطلب.');
                }
            }],
            'paid_on' => ['nullable', 'required_with:paid', 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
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

    /** الدفعة اللي مع الطلب الجديد. */
    public static function pay(CustomerOrder $order, array $data): void
    {
        if (filled($data['paid'] ?? null)) {
            $order->entries()->create([
                'type' => 'payment', 'currency' => $order->currency, 'customer_id' => $order->customer_id,
                'amount' => $data['paid'], 'entry_date' => $data['paid_on'],
            ]);
        }
    }
}
