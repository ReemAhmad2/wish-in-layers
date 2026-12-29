{{-- خانات الطلب. $old: هل هالفورم هو اللي انبعت ورجع بغلط --}}
@php
  use App\Support\Money;
  $optional ??= false;
  $now = today()->format('Y-m-d');
  $val = fn (string $name, $default = '') => $old && old('_token') ? old($name) : $default;
@endphp
<label>تفاصيل الطلب<textarea name="details" rows="3" maxlength="2000" placeholder="مثلاً: كيك شوكولا لـ 10 أشخاص" @required(! $optional)>{{ $val('details', $order?->details) }}</textarea></label>
<label>تاريخ الطلب<input type="date" name="ordered_on" @required(! $optional) value="{{ $val('ordered_on', $order?->ordered_on->format('Y-m-d') ?? $now) }}"></label>
<div class="cols">
  <label>سعر الطلب<input name="amount" inputmode="decimal" dir="ltr" autocomplete="off" data-money value="{{ $val('amount', Money::input($order?->amount)) }}"></label>
  <label>العملة<select name="currency">@foreach (Money::CURRENCIES as $key => $label)<option value="{{ $key }}" @selected($val('currency', $order?->currency ?? 'usd') === $key)>{{ $label }}</option>@endforeach</select></label>
</div>
@if ($order)
<label>سعر الصرف لهذا الطلب (ل.ل)<input name="rate" inputmode="numeric" dir="ltr" autocomplete="off" data-money value="{{ $val('rate', Money::input($order->rate ?? \App\Support\Rate::current())) }}"></label>
@else
<p class="due" data-worth hidden></p>
<fieldset><legend>الدفع (اختياري)</legend>
  @include('admin.accounts.calc')
  <div class="cols"><label>تاريخ الدفعة<input type="date" name="paid_on" value="{{ $val('paid_on', $now) }}"></label></div>
  <p class="hint">ما لم يُدفع يُسجّل ديناً على الزبون.</p>
</fieldset>
@endif
