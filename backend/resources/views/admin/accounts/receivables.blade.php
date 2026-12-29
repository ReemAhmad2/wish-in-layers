<x-admin :title="($customer ? 'كشف حساب '.$customer->name : 'ديون الزبائن').' ('.\App\Support\Money::CURRENCIES[$currency].')'">
<x-slot:actions>@if ($customer)<a class="btn ghost" href="{{ route('admin.accounts.receivables', $currency) }}">كل الديون</a><a class="btn ghost" href="{{ route('admin.customers.edit', $customer) }}">صفحة الزبون</a>@endif</x-slot:actions>
@include('admin.accounts.tabs')
<div class="stats">
  <div class="stat"><span><b dir="ltr">+</b> طلبات وديون سابقة</span><x-money :amount="$totals['plus']" :currency="$currency"/></div>
  <div class="stat"><span><b dir="ltr">−</b> دفعات ومرتجعات</span><x-money :amount="$totals['minus']" :currency="$currency"/></div>
  <div class="stat main"><span>الباقي لنا</span><x-money :amount="$totals['balance']" :currency="$currency"/><small>من كل التواريخ</small></div>
</div>

@if ($statement)
<section class="group">
  <header><h2>كشف الحساب</h2></header>
  @if ($statement->isEmpty())<p class="empty">لا توجد حركات بهذه العملة.</p>@else
  <div class="scroll"><table>
    <thead><tr><th>التاريخ</th><th>الحركة</th><th>المبلغ</th><th>الرصيد</th></tr></thead>
    <tbody>@foreach ($statement as $row)
      <tr><td><bdi>{{ \Illuminate\Support\Carbon::parse($row['date'])->format('d/m/Y') }}</bdi></td>
        <td>{{ $row['label'] }}@if ($row['note']) <small>{{ \Illuminate\Support\Str::limit($row['note'], 60) }}</small>@endif</td>
        <td><bdi dir="ltr" class="money">{{ $row['change'] > 0 ? '+' : '' }}{{ \App\Support\Money::format($row['change'], $currency) }}</bdi></td>
        <td><x-money :amount="$row['balance']" :currency="$currency"/></td></tr>
    @endforeach</tbody>
  </table></div>@endif
</section>
@else
<section class="group">
  <header><h2>حساب كل زبون</h2></header>
  @if ($balances->isEmpty())<p class="empty">لا توجد ديون بهذه العملة.</p>@else
  <div class="scroll"><table>
    <thead><tr><th>الزبون</th><th><span dir="ltr">+</span> عليه</th><th><span dir="ltr">−</span> دفع</th><th>الباقي</th></tr></thead>
    <tbody>@foreach ($balances as $id => $row)
      <tr><td><a href="{{ route('admin.accounts.receivables', [$currency, 'customer' => $id]) }}"><b>{{ $customers[$id]->name }}</b></a></td>
        <td><x-money :amount="$row['plus']" :currency="$currency"/></td><td><x-money :amount="$row['minus']" :currency="$currency"/></td>
        <td><b><x-money :amount="$row['balance']" :currency="$currency"/></b>@if ($row['balance'] < 0) <small>رصيد للزبون</small>@endif</td></tr>
    @endforeach</tbody>
  </table></div>@endif
</section>
@endif

<form class="card form" data-pay method="post" action="{{ route('admin.accounts.store', $currency) }}">
  <h2>إضافة حركة</h2>
  @include('admin.accounts.form', ['entry' => null, 'type' => 'receivable'])
</form>
@include('admin.accounts.period')
<section class="group">
  <header><h2>الدفعات والديون السابقة</h2></header>
  @include('admin.accounts.list', ['type' => 'receivable'])
  @if ($entries->isEmpty())<p class="empty">لا يوجد شيء في هذه الفترة.</p>@endif
</section>
</x-admin>
