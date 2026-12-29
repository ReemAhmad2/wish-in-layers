@php $new = ['expense' => 'مصروف جديد', 'payroll' => 'راتب جديد', 'refund' => 'مرتجع جديد'][$type]; @endphp
<x-admin :title="\App\Models\AccountEntry::TYPES[$type].' ('.\App\Support\Money::CURRENCIES[$currency].')'">
@include('admin.accounts.tabs')
<datalist id="names">@foreach ($names as $name)<option value="{{ $name }}">@endforeach</datalist>
<form class="card form" method="post" action="{{ route('admin.accounts.store', $currency) }}">
  <h2>{{ $new }}</h2>
  @include('admin.accounts.form', ['entry' => null])
</form>
@include('admin.accounts.period')
<section class="group">
  <header><h2>{{ \App\Models\AccountEntry::TYPES[$type] }}</h2><span class="end">المجموع <b><x-money :amount="$entries->sum(fn ($e) => (float) $e->amount)" :currency="$currency"/></b></span></header>
  @include('admin.accounts.list')
  @if ($entries->isEmpty())<p class="empty">لا يوجد شيء في هذه الفترة.</p>@endif
</section>
</x-admin>
