<form class="filters" method="get">
  @if ($customer ?? null)<input type="hidden" name="customer" value="{{ $customer->id }}">@endif
  <label>من تاريخ<input type="date" name="from" value="{{ $period->from }}" required></label>
  <label>إلى تاريخ<input type="date" name="to" value="{{ $period->to }}" required></label>
  <button class="btn ghost">عرض</button>
  <span class="presets">@foreach (\App\Support\Period::presets() as $label => $preset)<a href="{{ request()->fullUrlWithQuery($preset->query()) }}" @if ($preset == $period) aria-current="true" @endif>{{ $label }}</a>@endforeach</span>
</form>
