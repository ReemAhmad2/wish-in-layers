{{-- خانات العملة التانية، للدفعة والمرتجع النقدي. $currency عملة الحساب، $val القيم القديمة --}}
@php $other = \App\Support\Money::other($currency); @endphp
<fieldset class="mixed" data-mixed="{{ $currency }}">
  <div class="cols">
    <label>وأيضاً ({{ \App\Support\Money::CURRENCIES[$other] }})<input name="other_amount" inputmode="decimal" dir="ltr" autocomplete="off" data-money data-other value="{{ $val('other_amount') }}"></label>
    <label>سعر صرف الدولار (ل.ل)<input name="rate" inputmode="numeric" dir="ltr" autocomplete="off" data-money data-rate value="{{ $val('rate', \App\Support\Money::input($rate)) }}"></label>
  </div>
  <p class="hint">املأ هذه الخانة إذا كان المبلغ بالعملتين معاً أو بالعملة الأخرى فقط. <b data-equals></b></p>
</fieldset>
