<x-admin title="الزبائن">
<x-slot:actions><a class="btn" href="{{ route('admin.customers.create') }}">إضافة زبون</a></x-slot:actions>
<p class="lead">هنا تُحفظ معلومات كل زبون وعدد طلباته وتفاصيلها. هذه المعلومات خاصة بلوحة التحكم ولا تظهر في الموقع.</p>
<form class="search" method="get" role="search"><input type="search" name="q" value="{{ $q }}" placeholder="بحث بالاسم أو الرقم" aria-label="بحث بالاسم أو الرقم"><button class="btn ghost">بحث</button></form>
<section class="group">
  @forelse ($customers as $customer)
  <article class="row three">
    <a class="thumb" href="{{ route('admin.customers.edit', $customer) }}" tabindex="-1" aria-hidden="true">@if ($customer->image)<img src="{{ $customer->imageUrl() }}" alt="" loading="lazy">@else<b class="ini">{{ mb_substr($customer->name, 0, 1) }}</b>@endif</a>
    <a class="who" href="{{ route('admin.customers.edit', $customer) }}"><b>{{ $customer->name }}</b><small>@if ($customer->phone)<bdi dir="ltr">{{ $customer->phone }}</bdi>@else بدون رقم @endif</small></a>
    <div class="times"><b>{{ \App\Models\Customer::timesText($customer->orders_count) }}</b>@if ($customer->orders_max_ordered_on)<small>آخر مرة <bdi>{{ \Illuminate\Support\Carbon::parse($customer->orders_max_ordered_on)->format('d/m/Y') }}</bdi></small>@endif</div>
  </article>
  @empty
  <p class="empty">{{ $q === '' ? 'لا يوجد زبائن بعد. أضف أول زبون.' : 'لا توجد نتائج بهذا الاسم أو الرقم.' }}</p>
  @endforelse
</section>
@if ($customers->hasPages())
<div class="end-acts">
  @if ($customers->previousPageUrl())<a class="btn ghost" href="{{ $customers->previousPageUrl() }}">السابق</a>@endif
  @if ($customers->nextPageUrl())<a class="btn ghost" href="{{ $customers->nextPageUrl() }}">التالي</a>@endif
</div>
@endif
</x-admin>
