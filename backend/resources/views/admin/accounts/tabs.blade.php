@php $here = request()->route('type') ?? (request()->routeIs('admin.accounts.receivables') ? 'receivables' : (request()->routeIs('admin.accounts.partner') ? 'partner' : 'report')); @endphp
<nav class="tabs" aria-label="أقسام الحسابات">
  <a href="{{ route('admin.accounts.report', [$currency, ...$period->query()]) }}" @if ($here === 'report') aria-current="page" @endif>الأرباح والخسائر</a>
  <a href="{{ route('admin.accounts.receivables', [$currency, ...$period->query()]) }}" @if ($here === 'receivables') aria-current="page" @endif>ديون الزبائن</a>
  @foreach (['expense', 'payroll', 'refund'] as $tab)
  <a href="{{ route('admin.accounts.entries', [$currency, $tab, ...$period->query()]) }}" @if ($here === $tab) aria-current="page" @endif>{{ \App\Models\AccountEntry::TYPES[$tab] }}</a>
  @endforeach
  <a href="{{ route('admin.accounts.partner', [$currency, ...$period->query()]) }}" @if ($here === 'partner') aria-current="page" @endif>حصة الشريك</a>
</nav>
