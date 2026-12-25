<x-admin title="الزباين">
<x-slot:actions><a class="btn" href="{{ route('admin.customers.create') }}">ضيف زبون</a></x-slot:actions>
<p class="lead">هون بينحفظ كل زبون، كم مرة طلب، وشو طلب. هالمعلومات إلك بس، ما بتبين بالموقع.</p>
<form class="search" method="get" role="search"><input type="search" name="q" value="{{ $q }}" placeholder="فتّش بالاسم أو الرقم" aria-label="فتّش بالاسم أو الرقم"><button class="btn ghost">فتّش</button></form>
<section class="group">
  @forelse ($customers as $customer)
  <article class="row three">
    <a class="thumb" href="{{ route('admin.customers.edit', $customer) }}" tabindex="-1" aria-hidden="true">@if ($customer->image)<img src="{{ $customer->imageUrl() }}" alt="" loading="lazy">@else<b class="ini">{{ mb_substr($customer->name, 0, 1) }}</b>@endif</a>
    <a class="who" href="{{ route('admin.customers.edit', $customer) }}"><b>{{ $customer->name }}</b><small>@if ($customer->phone)<bdi dir="ltr">{{ $customer->phone }}</bdi>@else بلا رقم @endif</small></a>
    <div class="times"><b>{{ \App\Models\Customer::timesText($customer->orders_count) }}</b>@if ($customer->orders_max_ordered_on)<small>آخر مرة <bdi>{{ \Illuminate\Support\Carbon::parse($customer->orders_max_ordered_on)->format('d/m/Y') }}</bdi></small>@endif</div>
  </article>
  @empty
  <p class="empty">{{ $q === '' ? 'ما في زباين بعد. ضيف أول زبون.' : 'ما لقينا حدا بهالاسم أو الرقم.' }}</p>
  @endforelse
</section>
@if ($customers->hasPages())
<div class="end-acts">
  @if ($customers->previousPageUrl())<a class="btn ghost" href="{{ $customers->previousPageUrl() }}">اللي قبل</a>@endif
  @if ($customers->nextPageUrl())<a class="btn ghost" href="{{ $customers->nextPageUrl() }}">اللي بعد</a>@endif
</div>
@endif
</x-admin>
