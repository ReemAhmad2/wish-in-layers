@php $sent = old('_order'); @endphp
<x-admin :title="$customer->name">
<x-slot:actions>@if ($customer->whatsappUrl())<a class="btn ghost" href="{{ $customer->whatsappUrl() }}" target="_blank" rel="noopener">واتساب</a>@endif<a class="btn ghost" href="{{ route('admin.customers.index') }}">كل الزبائن</a></x-slot:actions>
<p class="lead"><b>{{ \App\Models\Customer::timesText($customer->orders->count()) }}</b></p>

@if ($balances->isNotEmpty())
<div class="stats">
  @foreach ($balances as $currency => $sum)
  <a class="stat" href="{{ route('admin.accounts.receivables', [$currency, 'customer' => $customer->id]) }}">
    <span>{{ $sum['balance'] < 0 ? 'رصيد للزبون' : 'الدين على الزبون' }} ({{ \App\Support\Money::CURRENCIES[$currency] }})</span>
    <x-money :amount="abs($sum['balance'])" :currency="$currency"/><small>عرض كشف الحساب</small>
  </a>
  @endforeach
</div>
@endif

<form class="card form" method="post" enctype="multipart/form-data" action="{{ route('admin.orders.store', $customer) }}">
  @csrf <input type="hidden" name="_order" value="new">
  <h2>طلب جديد</h2>
  @include('admin.orders.fields', ['order' => null, 'old' => $sent === 'new'])
  <x-photo label="صورة الطلب (اختياري)"/>
  <button class="btn">إضافة الطلب</button>
</form>

<section class="group">
  <header><h2>الطلبات السابقة</h2></header>
  @forelse ($customer->orders as $order)
  @include('admin.orders.row')
  @empty
  <p class="empty">لا توجد طلبات بعد.</p>
  @endforelse
</section>

<form class="card form" method="post" enctype="multipart/form-data" action="{{ route('admin.customers.update', $customer) }}">
  @csrf @method('put')
  <h2>معلومات الزبون</h2>
  <label>اسم الزبون<input name="name" value="{{ old('name', $customer->name) }}" maxlength="100" required></label>
  <label>رقم الهاتف<input name="phone" type="tel" dir="ltr" value="{{ old('phone', $customer->phone) }}" maxlength="30" autocomplete="off"></label>
  <x-photo label="صورة (اختياري)" :value="$customer->image" :src="$customer->imageUrl()"/>
  <button class="btn">حفظ</button>
</form>
<form class="danger" method="post" action="{{ route('admin.customers.destroy', $customer) }}" data-confirm="هل تريد حذف «{{ $customer->name }}» وكل طلباته؟ لا يمكن التراجع عن الحذف.">@csrf @method('delete')<button>حذف الزبون</button></form>
</x-admin>
