<x-admin :title="$customer ? 'كشف حساب '.$customer->name : 'ديون الزبائن'">
<x-slot:actions>@if ($customer)<a class="btn ghost" href="{{ route('admin.accounts.receivables') }}">كل الديون</a><a class="btn ghost" href="{{ route('admin.customers.edit', $customer) }}">صفحة الزبون</a>@endif</x-slot:actions>
@include('admin.accounts.tabs')
<div class="stats">
  <div class="stat main"><span>{{ $total['usd'] < 0 ? 'رصيد للزبون' : 'الباقي لنا' }}</span><x-both :amounts="array_map('abs', $total)"/><small>من كل التواريخ، على سعر الصرف الحالي <bdi dir="ltr">{{ number_format($rate) }}</bdi></small></div>
</div>

@if ($statement)
<section class="group">
  <header><h2>كشف الحساب</h2></header>
  @if ($statement->isEmpty())<p class="empty">لا توجد حركات.</p>@else
  <div class="scroll"><table>
    <thead><tr><th>التاريخ</th><th>الحركة</th><th>المبلغ</th><th>الرصيد</th></tr></thead>
    <tbody>@foreach ($statement as $row)
      <tr><td><bdi>{{ \Illuminate\Support\Carbon::parse($row['date'])->format('d/m/Y') }}</bdi></td>
        <td>{{ $row['label'] }}@if ($row['note']) <small>{{ \Illuminate\Support\Str::limit($row['note'], 60) }}</small>@endif</td>
        <td><bdi dir="ltr" class="money">{{ $row['change'] > 0 ? '+' : '' }}{{ \App\Support\Money::format($row['change'], $row['currency']) }}</bdi></td>
        <td>@include('admin.accounts.left', ['left' => $row['balance']])</td></tr>
    @endforeach</tbody>
  </table></div>@endif
</section>
@else
<section class="group">
  <header><h2>حساب كل زبون</h2></header>
  @if ($balances->isEmpty())<p class="empty">لا توجد ديون.</p>@else
  <div class="scroll"><table>
    <thead><tr><th>الزبون</th><th>الباقي عليه</th><th>التفصيل</th></tr></thead>
    <tbody>@foreach ($balances as $id => $row)
      <tr><td><a href="{{ route('admin.accounts.receivables', ['customer' => $id]) }}"><b>{{ $customers[$id]->name }}</b></a></td>
        <td><b><x-both :amounts="array_map('abs', $row['total'])"/></b>@if ($row['total']['usd'] < 0) <small>رصيد للزبون</small>@endif</td>
        <td>@include('admin.accounts.left', ['left' => $row['left']])</td></tr>
    @endforeach</tbody>
  </table></div>@endif
</section>
@endif

<form class="card form" method="post" action="{{ route('admin.accounts.store') }}">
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
