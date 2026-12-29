@php
  $mine = old('_order') === (string) $order->id;
  $paying = old('_pay') === (string) $order->id;
  $due = $order->amount === null ? 0 : $order->due();
@endphp
<article class="order">
  @if ($order->image)<a class="thumb" href="{{ $order->imageUrl() }}" target="_blank" rel="noopener" aria-label="تكبير صورة الطلب"><img src="{{ $order->imageUrl() }}" alt="" loading="lazy"></a>@endif
  <div>
    @if ($showCustomer ?? false)<a href="{{ route('admin.customers.edit', $order->customer_id) }}"><b>{{ $order->customer->name }}</b></a>@endif
    <small><bdi>{{ $order->ordered_on->format('d/m/Y') }}</bdi></small><p>{{ $order->details }}</p>
  </div>
  <div class="times">
    @if ($order->amount === null)<b class="warn">بدون سعر</b>
    @else<b><x-both :amounts="$order->both()" :first="$order->currency"/></b>
    @if ($due > 0)<small class="warn">{{ $order->paid() > 0 ? 'الباقي' : 'لم يُدفع' }}</small><x-both class="warn" :amounts="$order->dueBoth()" :first="$order->currency"/>@else<small>مدفوع بالكامل</small>@endif
    @endif
  </div>
  <details @if ($mine) open @endif><summary>تعديل</summary>
    <form class="form" method="post" enctype="multipart/form-data" action="{{ route('admin.orders.update', $order) }}">
      @csrf @method('put') <input type="hidden" name="_order" value="{{ $order->id }}">
      @include('admin.orders.fields', ['order' => $order, 'old' => $mine])
      <x-photo label="صورة الطلب" :value="$order->image" :src="$order->imageUrl()"/>
      <button class="btn ghost">حفظ الطلب</button>
    </form>
    <form class="danger" method="post" action="{{ route('admin.orders.destroy', $order) }}" data-confirm="هل تريد حذف هذا الطلب؟ لا يمكن التراجع عن الحذف.">@csrf @method('delete')<button>حذف الطلب</button></form>
  </details>
  @if ($order->amount !== null)
  <details @if ($paying) open @endif><summary>دفعة أو مرتجع</summary>
    @if ($order->entries->isNotEmpty())
    <ul class="lines">
      @foreach ($order->entries as $entry)
      @php $month = \App\Support\Period::month($entry->entry_date)->query(); @endphp
      <li><bdi>{{ $entry->entry_date->format('d/m/Y') }}</bdi> {{ $entry->label() }} <x-money :amount="$entry->amount" :currency="$entry->currency"/>@if ($entry->received_currency) <small>({{ $entry->receivedText() }})</small>@endif
        <a href="{{ $entry->type === 'refund' ? route('admin.accounts.entries', ['refund', ...$month]) : route('admin.accounts.receivables', ['customer' => $entry->customer_id, ...$month]) }}#e{{ $entry->id }}">تعديل</a></li>
      @endforeach
    </ul>
    @endif
    <form class="form" method="post" action="{{ route('admin.orders.entries', $order) }}">
      @csrf <input type="hidden" name="_pay" value="{{ $order->id }}">
      <label>النوع<select name="kind">
        @foreach (['payment' => 'دفعة من الزبون', 'refund_cash' => 'مرتجع: أعدنا المبلغ نقداً', 'refund_debt' => 'مرتجع: خُصم من دين الزبون'] as $key => $label)
        <option value="{{ $key }}" @selected($paying && old('kind') === $key)>{{ $label }}</option>
        @endforeach
      </select></label>
      @include('admin.accounts.calc', ['val' => fn ($name, $default = '') => $paying ? old($name) : $default])
      <label>التاريخ<input type="date" name="entry_date" required value="{{ $paying ? old('entry_date') : today()->format('Y-m-d') }}"></label>
      <label>ملاحظة (اختياري)<input name="note" maxlength="500" value="{{ $paying ? old('note') : '' }}"></label>
      <button class="btn ghost">تسجيل</button>
    </form>
  </details>
  @endif
</article>
