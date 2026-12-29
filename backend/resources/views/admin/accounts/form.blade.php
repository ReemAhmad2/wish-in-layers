{{-- سطر جديد أو تعديل سطر. $entry فاضي للجديد --}}
@php
  $entry ??= null;
  $mine = old('_entry') === (string) ($entry?->id ?? 'new');
  $val = fn (string $name, $default = '') => $mine ? old($name) : $default;
  $picked = (string) $val('customer_id', $entry ? $entry->customer_id : ($customer ?? null)?->id);
@endphp
@csrf @if ($entry) @method('put') @endif
<input type="hidden" name="_entry" value="{{ $entry?->id ?? 'new' }}">
<input type="hidden" name="from" value="{{ $period->from }}"><input type="hidden" name="to" value="{{ $period->to }}">
@if ($customer ?? null)<input type="hidden" name="customer" value="{{ $customer->id }}">@endif
@if ($type === 'receivable' && ! $entry)
<fieldset><legend>النوع</legend>
  <label class="check"><input type="radio" name="type" value="payment" required @checked($val('type', 'payment') === 'payment')> <span><b dir="ltr">−</b> دفعة من الزبون (ينقص الدين)</span></label>
  <label class="check"><input type="radio" name="type" value="charge" @checked($val('type') === 'charge')> <span><b dir="ltr">+</b> دين سابق على الزبون (يزيد الدين)</span></label>
  <p class="hint">الطلبات تُضاف إلى الدين تلقائياً. «دين سابق» للديون القديمة فقط، ولا يدخل في الأرباح.</p>
</fieldset>
@elseif (! $entry)<input type="hidden" name="type" value="{{ $type }}">
@endif
@if (in_array($type, ['expense', 'payroll']))
<label>{{ $type === 'expense' ? 'نوع المصروف' : 'اسم الموظف' }}<input name="title" list="names" maxlength="100" required autocomplete="off" value="{{ $val('title', $entry?->title) }}"></label>
@elseif ($type !== 'partner' && ! $entry?->customer_order_id)
<label>الزبون{{ $type === 'refund' ? ' (اختياري)' : '' }}<select name="customer_id" @required($type !== 'refund')>
  <option value="">{{ $type === 'refund' ? 'بدون زبون' : 'اختر الزبون' }}</option>
  @foreach ($customers as $person)<option value="{{ $person->id }}" @selected($picked === (string) $person->id)>{{ $person->name }}{{ $person->phone ? ' - '.$person->phone : '' }}</option>@endforeach
</select></label>
@endif
@php $unit = $entry ? ($entry->received_currency ?? $entry->currency) : null; @endphp
<div class="cols">
@if ($entry)
  <label>المبلغ ({{ \App\Support\Money::CURRENCIES[$unit] }})<input name="amount" inputmode="decimal" dir="ltr" autocomplete="off" data-money required value="{{ $val('amount', \App\Support\Money::input($entry->received_amount ?? $entry->amount)) }}"></label>
  @if (! $entry->customer_order_id)<label>سعر الصرف (ل.ل)<input name="rate" inputmode="numeric" dir="ltr" autocomplete="off" data-money required value="{{ $val('rate', \App\Support\Money::input($entry->rate)) }}"></label>@endif
@else
  <label>المبلغ بالدولار<input name="paid_usd" inputmode="decimal" dir="ltr" autocomplete="off" data-money value="{{ $val('paid_usd', \App\Support\Money::input($suggest ?? null)) }}"></label>
  <label>المبلغ بالليرة<input name="paid_lbp" inputmode="numeric" dir="ltr" autocomplete="off" data-money value="{{ $val('paid_lbp') }}"></label>
@endif
  <label>التاريخ<input type="date" name="entry_date" required value="{{ $val('entry_date', $entry?->entry_date->format('Y-m-d') ?? today()->format('Y-m-d')) }}"></label>
</div>
@if (! $entry)<p class="hint">يكفي ملء عملة واحدة، ويمكن ملء الاثنتين.</p>@endif
@if ($type === 'refund' && ! $entry?->received_currency)
<label class="check"><input type="checkbox" name="reduces_debt" value="1" @checked($val('reduces_debt', $entry?->reduces_debt))> خُصم من دين الزبون، ولم نُعد نقوداً</label>
@endif
<label>ملاحظة (اختياري)<input name="note" maxlength="500" value="{{ $val('note', $entry?->note) }}"></label>
<button class="{{ $entry ? 'btn ghost' : 'btn' }}">{{ $entry ? 'حفظ' : 'إضافة' }}</button>
