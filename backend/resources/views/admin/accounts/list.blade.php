@foreach ($entries as $entry)
<article class="order" id="e{{ $entry->id }}">
  <div>
    <b>{{ $entry->title ?? $entry->customer?->name ?? 'بدون زبون' }}</b>
    <small><bdi>{{ $entry->entry_date->format('d/m/Y') }}</bdi>@if (! $entry->title) - {{ $entry->label() }}@endif</small>
    @if ($entry->order)<small>على طلب: {{ \Illuminate\Support\Str::limit($entry->order->details, 60) }}</small>@endif
    @if ($entry->received_currency)<small>{{ $entry->receivedText() }}</small>@endif
    @if ($entry->note)<p>{{ $entry->note }}</p>@endif
  </div>
  <div class="times"><b><x-money :amount="$entry->amount * ($entry->type === 'payment' ? -1 : 1)" :currency="$currency"/></b></div>
  <details @if (old('_entry') === (string) $entry->id) open @endif><summary>تعديل</summary>
    <form class="form" method="post" action="{{ route('admin.accounts.update', $entry) }}">@include('admin.accounts.form')</form>
    <form class="danger" method="post" action="{{ route('admin.accounts.destroy', $entry) }}" data-confirm="هل تريد حذف هذا السطر من الحسابات؟ لا يمكن التراجع عن الحذف.">
      @csrf @method('delete') <input type="hidden" name="from" value="{{ $period->from }}"><input type="hidden" name="to" value="{{ $period->to }}">
      @if ($customer ?? null)<input type="hidden" name="customer" value="{{ $customer->id }}">@endif
      <button>حذف</button></form>
  </details>
</article>
@endforeach
