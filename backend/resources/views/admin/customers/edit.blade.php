@php $sent = old('_order'); @endphp
<x-admin :title="$customer->name">
<x-slot:actions>@if ($customer->whatsappUrl())<a class="btn ghost" href="{{ $customer->whatsappUrl() }}" target="_blank" rel="noopener">واتساب</a>@endif<a class="btn ghost" href="{{ route('admin.customers.index') }}">كل الزبائن</a></x-slot:actions>
<p class="lead"><b>{{ \App\Models\Customer::timesText($customer->orders->count()) }}</b></p>

<form class="card form" method="post" enctype="multipart/form-data" action="{{ route('admin.orders.store', $customer) }}">
  @csrf <input type="hidden" name="_order" value="new">
  <h2>طلب جديد</h2>
  <label>تفاصيل الطلب<textarea name="details" rows="3" maxlength="2000" required>{{ $sent === 'new' ? old('details') : '' }}</textarea></label>
  <label>تاريخ الطلب<input type="date" name="ordered_on" required value="{{ $sent === 'new' ? old('ordered_on') : today()->format('Y-m-d') }}"></label>
  <x-photo label="صورة الطلب (اختياري)"/>
  <button class="btn">إضافة الطلب</button>
</form>

<section class="group">
  <header><h2>الطلبات السابقة</h2></header>
  @forelse ($customer->orders as $order)
  @php $mine = $sent === (string) $order->id; @endphp
  <article class="order">
    @if ($order->image)<a class="thumb" href="{{ $order->imageUrl() }}" target="_blank" rel="noopener" aria-label="تكبير صورة الطلب"><img src="{{ $order->imageUrl() }}" alt="" loading="lazy"></a>@endif
    <div><small><bdi>{{ $order->ordered_on->format('d/m/Y') }}</bdi></small><p>{{ $order->details }}</p></div>
    <details @if ($mine) open @endif><summary>تعديل</summary>
      <form class="form" method="post" enctype="multipart/form-data" action="{{ route('admin.orders.update', $order) }}">
        @csrf @method('put') <input type="hidden" name="_order" value="{{ $order->id }}">
        <label>تفاصيل الطلب<textarea name="details" rows="3" maxlength="2000" required>{{ $mine ? old('details') : $order->details }}</textarea></label>
        <label>تاريخ الطلب<input type="date" name="ordered_on" required value="{{ $mine ? old('ordered_on') : $order->ordered_on->format('Y-m-d') }}"></label>
        <x-photo label="صورة الطلب" :value="$order->image" :src="$order->imageUrl()"/>
        <button class="btn ghost">حفظ الطلب</button>
      </form>
      <form class="danger" method="post" action="{{ route('admin.orders.destroy', $order) }}" data-confirm="هل تريد حذف هذا الطلب؟ لا يمكن التراجع عن الحذف.">@csrf @method('delete')<button>حذف الطلب</button></form>
    </details>
  </article>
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
