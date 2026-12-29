@php $here = request()->route('type') ?? (request()->routeIs('admin.accounts.receivables') ? 'receivables' : 'report'); @endphp
<nav class="tabs" aria-label="أقسام الحسابات">
  <a href="{{ route('admin.accounts.report', [$currency, ...$period->query()]) }}" @if ($here === 'report') aria-current="page" @endif>الأرباح والخسائر</a>
  <a href="{{ route('admin.accounts.receivables', [$currency, ...$period->query()]) }}" @if ($here === 'receivables') aria-current="page" @endif>ديون الزبائن</a>
  @foreach (['expense', 'payroll', 'refund'] as $tab)
  <a href="{{ route('admin.accounts.entries', [$currency, $tab, ...$period->query()]) }}" @if ($here === $tab) aria-current="page" @endif>{{ \App\Models\AccountEntry::TYPES[$tab] }}</a>
  @endforeach
</nav>
