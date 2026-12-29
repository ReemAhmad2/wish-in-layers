@php
  $r = $report;
  $lines = [
    ['المبيعات', $r['sales'], '', route('admin.orders.index', $period->query())],
    ['المرتجعات', $r['refunds'], '−', route('admin.accounts.entries', ['refund', ...$period->query()])],
    ['المصاريف', $r['expenses'], '−', route('admin.accounts.entries', ['expense', ...$period->query()])],
    ['الرواتب', $r['payroll'], '−', route('admin.accounts.entries', ['payroll', ...$period->query()])],
  ];
  $verdict = $r['profit']['usd'] < 0 ? 'صافي الخسارة' : 'صافي الربح';
@endphp
<x-admin title="الأرباح والخسائر">
<x-slot:actions><button class="btn ghost" type="button" data-print>طباعة</button></x-slot:actions>
@include('admin.accounts.tabs')
@include('admin.accounts.period')
@if ($unpriced)<p class="msg bad">يوجد في هذه الفترة طلبات بدون سعر (العدد: {{ $unpriced }})، وهي غير محسوبة هنا. <a href="{{ route('admin.orders.index', ['show' => 'unpriced', ...$period->query()]) }}">إضافة الأسعار</a></p>@endif

<section class="group">
  <header><h2>من <bdi>{{ \Illuminate\Support\Carbon::parse($period->from)->format('d/m/Y') }}</bdi> إلى <bdi>{{ \Illuminate\Support\Carbon::parse($period->to)->format('d/m/Y') }}</bdi></h2><span class="end">عدد الطلبات: {{ $r['orders'] }}</span></header>
  <table class="sum">
    <tbody>@foreach ($lines as [$label, $amount, $sign, $url])
      <tr><th scope="row"><a href="{{ $url }}">{{ $label }}</a></th><td>@if ($sign)<span aria-label="ناقص">{{ $sign }}</span> @endif<x-both :amounts="$amount"/></td></tr>
    @endforeach</tbody>
    <tfoot><tr><th scope="row">{{ $verdict }}</th><td><x-both :amounts="$r['profit']" tone/></td></tr>
    @if ($hasPartner)
      <tr class="after"><td><a href="{{ route('admin.accounts.partner', $period->query()) }}">حصة الشريك</a></td><td><x-both :amounts="$r['partnerShare']" tone/></td></tr>
      <tr class="after"><td><b>الباقي لصاحبة المحل</b></td><td><b><x-both :amounts="\App\Support\Accounts::minus($r['profit'], $r['partnerShare'])" tone/></b></td></tr>
    @endif</tfoot>
  </table>
</section>

<section class="group">
  <header><h2>حركة الصندوق</h2></header>
  <div class="scroll"><table>
    <thead><tr><th>العملة</th><th>قبضنا</th><th>دفعنا</th><th>الفرق</th></tr></thead>
    <tbody>@foreach ($r['cash'] as $unit => $cash)
      <tr><th scope="row">{{ \App\Support\Money::CURRENCIES[$unit] }}</th>@foreach (['in', 'out', 'net'] as $key)<td><x-money :amount="$cash[$key]" :currency="$unit" :tone="$key === 'net'"/></td>@endforeach</tr>
    @endforeach</tbody>
  </table></div>
</section>
<div class="stats">
  <a class="stat" href="{{ route('admin.accounts.receivables', $period->query()) }}"><span>ديون الزبائن</span><x-both :amounts="$r['receivable']"/><small>حتى <bdi>{{ \Illuminate\Support\Carbon::parse($period->to)->format('d/m/Y') }}</bdi></small></a>
</div>
<p class="hint">كل مبلغ معروض بالدولار، وتحته قيمته بالليرة على سعر الصرف الذي سُجّل به. أما الصندوق فهو النقود الفعلية بكل عملة. الربح يُحسب من سعر الطلب بتاريخ الطلب، حتى لو لم يُدفع بعد.</p>

@if ($r['months']->count() > 1)
<section class="group">
  <header><h2>شهراً بشهر</h2></header>
  <div class="scroll"><table>
    <thead><tr><th>الشهر</th><th>المبيعات</th><th>المرتجعات</th><th>المصاريف</th><th>الرواتب</th><th>الربح أو الخسارة</th></tr></thead>
    <tbody>@foreach ($r['months'] as $month => $row)
      <tr><td><bdi>{{ substr($month, 5) }}/{{ substr($month, 0, 4) }}</bdi></td>@foreach (['sales', 'refunds', 'expenses', 'payroll'] as $key)<td><x-both :amounts="$row[$key]"/></td>@endforeach<td><b><x-both :amounts="$row['profit']" tone/></b></td></tr>
    @endforeach</tbody>
  </table></div>
</section>
@endif

<div class="pair">
@foreach (['المصاريف حسب النوع' => $r['expenseGroups'], 'الرواتب حسب الموظف' => $r['payrollGroups']] as $title => $group)
  @if ($group->isNotEmpty())
  <section class="group"><header><h2>{{ $title }}</h2></header>
    <table><tbody>@foreach ($group as $name => $amount)<tr><th scope="row">{{ $name }}</th><td><x-both :amounts="$amount"/></td></tr>@endforeach</tbody></table>
  </section>
  @endif
@endforeach
</div>
</x-admin>
