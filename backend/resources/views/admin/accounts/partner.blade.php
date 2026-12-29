@php $current = $shares->first(fn ($s) => $s->starts_on->lte(today())) ?? $shares->last(); @endphp
<x-admin :title="'حصة الشريك ('.\App\Support\Money::CURRENCIES[$currency].')'">
@include('admin.accounts.tabs')
@if ($shares->isNotEmpty())
@include('admin.accounts.period')
<div class="stats">
  <div class="stat"><span>صافي الربح في هذه الفترة</span><x-money :amount="$profit" :currency="$currency" tone/></div>
  <div class="stat"><span>حصة الشريك من هذه الفترة</span><x-money :amount="$share" :currency="$currency" tone/></div>
  <div class="stat main"><span>{{ $balance['balance'] < 0 ? 'أخذ الشريك أكثر من حصته' : 'الباقي للشريك' }}</span><x-money :amount="abs($balance['balance'])" :currency="$currency"/><small>كل حصصه <x-money :amount="$balance['earned']" :currency="$currency"/>، أخذ منها <x-money :amount="$balance['paid']" :currency="$currency"/> حتى <bdi>{{ \Illuminate\Support\Carbon::parse($period->to)->format('d/m/Y') }}</bdi></small></div>
</div>
<p class="hint">إذا كانت فترة خاسرة، تُخصم نسبة الشريك من الخسارة من حصصه التالية.</p>
<form class="card form" method="post" action="{{ route('admin.accounts.store', $currency) }}">
  <h2>دفع حصة إلى {{ $current->name }}</h2>
  @include('admin.accounts.form', ['entry' => null, 'type' => 'partner', 'suggest' => max($balance['balance'], 0) ?: null])
</form>
<section class="group">
  <header><h2>ما دُفع للشريك</h2><span class="end">المجموع <b><x-money :amount="$entries->sum(fn ($e) => (float) $e->amount)" :currency="$currency"/></b></span></header>
  @include('admin.accounts.list', ['type' => 'partner'])
  @if ($entries->isEmpty())<p class="empty">لا يوجد شيء في هذه الفترة.</p>@endif
</section>
@endif

<form class="card form" method="post" action="{{ route('admin.partner.store') }}">
  @csrf
  <h2>{{ $shares->isEmpty() ? 'تحديد نسبة الشريك' : 'تغيير النسبة' }}</h2>
  <label>اسم الشريك<input name="name" maxlength="100" required value="{{ old('name', $current?->name) }}"></label>
  <div class="cols">
    <label>النسبة من الربح (%)<input name="percent" inputmode="decimal" dir="ltr" autocomplete="off" required placeholder="15" value="{{ old('percent') }}"></label>
    <label>ابتداءً من تاريخ<input type="date" name="starts_on" required value="{{ old('starts_on', today()->startOfMonth()->format('Y-m-d')) }}"></label>
  </div>
  <p class="hint">النسبة نفسها للدولار والليرة. الأرباح قبل هذا التاريخ لا تتغيّر. لإيقاف الشراكة، ضع النسبة 0 من تاريخ التوقف.</p>
  <button class="btn {{ $shares->isEmpty() ? '' : 'ghost' }}">حفظ النسبة</button>
</form>
@if ($shares->isNotEmpty())
<section class="group">
  <header><h2>النسب المسجّلة</h2></header>
  <table><tbody>@foreach ($shares as $row)
    <tr><td><b>{{ $row->name }}</b></td><td><bdi dir="ltr">{{ $row->percentText() }}</bdi></td><td>من <bdi>{{ $row->starts_on->format('d/m/Y') }}</bdi></td>
      <td><form class="danger" method="post" action="{{ route('admin.partner.destroy', $row) }}" data-confirm="هل تريد حذف هذه النسبة؟ ستتغيّر حصة الشريك من الأرباح ابتداءً من {{ $row->starts_on->format('d/m/Y') }}.">@csrf @method('delete')<button>حذف</button></form></td></tr>
  @endforeach</tbody></table>
</section>
@endif
</x-admin>
