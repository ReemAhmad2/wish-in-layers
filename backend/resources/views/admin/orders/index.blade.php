<x-admin title="الطلبات">
<x-slot:actions><a class="btn" href="{{ route('admin.orders.create') }}">إضافة طلب</a></x-slot:actions>
<form class="filters" method="get">
  <label class="wide">بحث<input type="search" name="q" value="{{ $q }}" placeholder="اسم الزبون أو تفاصيل الطلب"></label>
  <label>من تاريخ<input type="date" name="from" value="{{ $from }}"></label>
  <label>إلى تاريخ<input type="date" name="to" value="{{ $to }}"></label>
  <label>عرض<select name="show">@foreach (['' => 'كل الطلبات', 'usd' => 'بالدولار', 'lbp' => 'بالليرة', 'unpriced' => 'بدون سعر'] as $key => $label)<option value="{{ $key }}" @selected($show === $key)>{{ $label }}</option>@endforeach</select></label>
  <button class="btn ghost">عرض</button>
</form>
<div class="stats">
  <div class="stat"><span>عدد الطلبات</span><b>{{ $count }}</b></div>
  @foreach (\App\Support\Money::CURRENCIES as $currency => $label)
  <div class="stat"><span>المجموع ({{ $label }})</span><x-money :amount="$totals[$currency] ?? 0" :currency="$currency"/></div>
  @endforeach
</div>
<section class="group">
  @forelse ($orders as $order)
  @include('admin.orders.row', ['showCustomer' => true])
  @empty
  <p class="empty">{{ $q === '' && ! $from && ! $to && $show === '' ? 'لا توجد طلبات بعد. أضف أول طلب.' : 'لا توجد طلبات بهذا البحث.' }}</p>
  @endforelse
</section>
@if ($orders->hasPages())
<div class="end-acts">
  @if ($orders->previousPageUrl())<a class="btn ghost" href="{{ $orders->previousPageUrl() }}">السابق</a>@endif
  @if ($orders->nextPageUrl())<a class="btn ghost" href="{{ $orders->nextPageUrl() }}">التالي</a>@endif
</div>
@endif
</x-admin>
