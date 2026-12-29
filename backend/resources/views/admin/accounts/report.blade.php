@php
  $r = $report;
  $lines = [
    ['المبيعات', $r['sales'], '', route('admin.orders.index', ['show' => $currency, ...$period->query()])],
    ['المرتجعات', $r['refunds'], '−', route('admin.accounts.entries', [$currency, 'refund', ...$period->query()])],
    ['المصاريف', $r['expenses'], '−', route('admin.accounts.entries', [$currency, 'expense', ...$period->query()])],
    ['الرواتب', $r['payroll'], '−', route('admin.accounts.entries', [$currency, 'payroll', ...$period->query()])],
  ];
  $verdict = $r['profit'] < 0 ? 'صافي الخسارة' : 'صافي الربح';
@endphp
<x-admin :title="'الأرباح والخسائر ('.\App\Support\Money::CURRENCIES[$currency].')'">
<x-slot:actions><button class="btn ghost" type="button" data-print>طباعة</button></x-slot:actions>
@include('admin.accounts.tabs')
@include('admin.accounts.period')
@if ($unpriced)<p class="msg bad">يوجد في هذه الفترة طلبات بدون سعر (العدد: {{ $unpriced }})، وهي غير محسوبة هنا. <a href="{{ route('admin.orders.index', ['show' => 'unpriced', ...$period->query()]) }}">إضافة الأسعار</a></p>@endif

<section class="group">
  <header><h2>من <bdi>{{ \Illuminate\Support\Carbon::parse($period->from)->format('d/m/Y') }}</bdi> إلى <bdi>{{ \Illuminate\Support\Carbon::parse($period->to)->format('d/m/Y') }}</bdi></h2><span class="end">عدد الطلبات: {{ $r['orders'] }}</span></header>
  <table class="sum">
    <tbody>@foreach ($lines as [$label, $amount, $sign, $url])
      <tr><th scope="row"><a href="{{ $url }}">{{ $label }}</a></th><td><bdi dir="ltr" class="money">{{ $sign }} {{ \App\Support\Money::format($amount, $currency) }}</bdi></td></tr>
    @endforeach</tbody>
    <tfoot><tr><th scope="row">{{ $verdict }}</th><td><x-money :amount="$r['profit']" :currency="$currency" tone/></td></tr>
    @if ($hasPartner)
      <tr class="after"><td><a href="{{ route('admin.accounts.partner', [$currency, ...$period->query()]) }}">حصة الشريك</a></td><td><x-money :amount="$r['partnerShare']" :currency="$currency" tone/></td></tr>
      <tr class="after"><td><b>الباقي لصاحبة المحل</b></td><td><b><x-money :amount="$r['profit'] - $r['partnerShare']" :currency="$currency" tone/></b></td></tr>
    @endif</tfoot>
  </table>
</section>

<div class="stats">
  <div class="stat"><span>قبضنا من الزبائن</span><x-money :amount="$r['collected']" :currency="$currency"/>@if ($r['collectedForeign'] > 0)<small>منها <x-money :amount="$r['collectedForeign']" :currency="$currency"/> عن <a href="{{ route('admin.accounts.receivables', [\App\Support\Money::other($currency), ...$period->query()]) }}">حسابات العملة الأخرى</a></small>@endif</div>
  <div class="stat"><span>دفعنا نقداً</span><x-money :amount="$r['paidOut']" :currency="$currency"/><small>مصاريف ورواتب ومرتجعات{{ $hasPartner ? ' وما أخذه الشريك' : '' }}</small>@if ($r['refundedForeign'] > 0)<small>منها <x-money :amount="$r['refundedForeign']" :currency="$currency"/> عن <a href="{{ route('admin.accounts.entries', [\App\Support\Money::other($currency), 'refund', ...$period->query()]) }}">مرتجعات العملة الأخرى</a></small>@endif</div>
  <div class="stat"><span>حركة الصندوق</span><x-money :amount="$r['cash']" :currency="$currency" tone/></div>
  <div class="stat"><span>ديون الزبائن</span><x-money :amount="$r['receivable']" :currency="$currency"/><small>حتى <bdi>{{ \Illuminate\Support\Carbon::parse($period->to)->format('d/m/Y') }}</bdi></small></div>
</div>
<p class="hint">الربح يُحسب من سعر الطلب بتاريخ الطلب، حتى لو لم يُدفع بعد. أما حركة الصندوق فهي ما قُبض ودُفع فعلاً.</p>

@if ($r['months']->count() > 1)
<section class="group">
  <header><h2>شهراً بشهر</h2></header>
  <div class="scroll"><table>
    <thead><tr><th>الشهر</th><th>المبيعات</th><th>المرتجعات</th><th>المصاريف</th><th>الرواتب</th><th>الربح أو الخسارة</th></tr></thead>
    <tbody>@foreach ($r['months'] as $month => $row)
      <tr><td><bdi>{{ substr($month, 5) }}/{{ substr($month, 0, 4) }}</bdi></td>@foreach (['sales', 'refunds', 'expenses', 'payroll'] as $key)<td><x-money :amount="$row[$key]" :currency="$currency"/></td>@endforeach<td><b><x-money :amount="$row['profit']" :currency="$currency" tone/></b></td></tr>
    @endforeach</tbody>
  </table></div>
</section>
@endif

<div class="pair">
@foreach (['المصاريف حسب النوع' => $r['expenseGroups'], 'الرواتب حسب الموظف' => $r['payrollGroups']] as $title => $group)
  @if ($group->isNotEmpty())
  <section class="group"><header><h2>{{ $title }}</h2></header>
    <table><tbody>@foreach ($group as $name => $amount)<tr><th scope="row">{{ $name }}</th><td><x-money :amount="$amount" :currency="$currency"/></td></tr>@endforeach</tbody></table>
  </section>
  @endif
@endforeach
</div>
</x-admin>
