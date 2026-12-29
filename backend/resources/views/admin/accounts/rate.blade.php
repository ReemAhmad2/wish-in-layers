<x-admin title="سعر الصرف">
<form class="card form" method="post" action="{{ route('admin.rate') }}">
  @csrf @method('put')
  <label>سعر الدولار الواحد (ل.ل)<input name="rate" inputmode="numeric" dir="ltr" autocomplete="off" data-money required value="{{ old('rate', \App\Support\Money::input($rate)) }}"></label>
  <p class="hint">يُستخدم هذا السعر لكل طلب أو حركة جديدة. الطلبات السابقة تبقى على السعر الذي سُجّلت به، فلا تتغيّر أرباحها ولا ديونها.</p>
  <button class="btn">حفظ</button>
</form>
</x-admin>
