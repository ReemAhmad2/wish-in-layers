{{-- الباقي بعملته الأصلية: دولار، ليرة، أو التنين --}}
@if ($left['usd'] == 0 && $left['lbp'] == 0)<b>0</b>@endif
@foreach (array_filter($left, fn ($amount) => $amount != 0) as $unit => $amount)
<x-money :amount="$amount" :currency="$unit"/>@if (! $loop->last)<br>@endif
@endforeach
