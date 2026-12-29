{{-- الدفع بالعملتين وحساب الباقي. $order فاضي للطلب الجديد: السعر والعملة من خانات الفورم. $val: القيم القديمة --}}
@php $rate = $order?->rate ?? \App\Support\Rate::current(); @endphp
<div class="calc" data-calc data-rate="{{ $rate }}" @if ($order) data-due="{{ json_encode($order->dueBoth()) }}" @endif>
  <div class="cols">
    <label>{{ $order ? 'المبلغ' : 'المدفوع' }} بالدولار<input name="paid_usd" inputmode="decimal" dir="ltr" autocomplete="off" data-money value="{{ $val('paid_usd') }}"></label>
    <label>{{ $order ? 'المبلغ' : 'المدفوع' }} بالليرة<input name="paid_lbp" inputmode="numeric" dir="ltr" autocomplete="off" data-money value="{{ $val('paid_lbp') }}"></label>
  </div>
  <p class="due" data-result aria-live="polite" hidden></p>
  <div data-back hidden>
    <p class="hint">كيف أعدتَ الباقي؟ يمكن إعادته بعملة واحدة أو بالعملتين.</p>
    <div class="cols">
      <label>أعدنا بالدولار<input name="back_usd" inputmode="decimal" dir="ltr" autocomplete="off" data-money value="{{ $val('back_usd') }}"></label>
      <label>أعدنا بالليرة<input name="back_lbp" inputmode="numeric" dir="ltr" autocomplete="off" data-money value="{{ $val('back_lbp') }}"></label>
    </div>
  </div>
  <p class="hint">يمكن الدفع بعملة واحدة أو بالعملتين معاً. سعر الصرف {{ $order ? 'لهذا الطلب' : 'الحالي' }}: <bdi dir="ltr">{{ number_format($rate) }}</bdi> ل.ل للدولار.@if (! $order) <a href="{{ route('admin.rate') }}">تغيير السعر</a>@endif</p>
</div>
