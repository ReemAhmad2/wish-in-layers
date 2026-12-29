@props(['amount', 'currency', 'tone' => false])
<bdi dir="ltr" {{ $attributes->class(['money', 'neg' => $tone && round((float) $amount, 2) < 0]) }}>{{ \App\Support\Money::format($amount, $currency) }}</bdi>
