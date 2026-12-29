<x-admin title="طلب جديد">
<form class="card form" method="post" enctype="multipart/form-data" action="{{ route('admin.orders.add') }}">
  @csrf
  <label>الزبون<select name="customer_id" data-new-customer>
    <option value="">زبون جديد</option>
    @foreach ($customers as $customer)<option value="{{ $customer->id }}" @selected(old('customer_id') === (string) $customer->id)>{{ $customer->name }}{{ $customer->phone ? ' - '.$customer->phone : '' }}</option>@endforeach
  </select></label>
  <div class="cols" id="new-customer">
    <label>اسم الزبون الجديد<input name="name" value="{{ old('name') }}" maxlength="100"></label>
    <label>رقم الهاتف (اختياري)<input name="phone" type="tel" dir="ltr" value="{{ old('phone') }}" maxlength="30" autocomplete="off"></label>
  </div>
  @include('admin.orders.fields', ['order' => null, 'old' => true])
  <x-photo label="صورة الطلب (اختياري)"/>
  <div class="end-acts"><button class="btn">حفظ</button><a class="btn ghost" href="{{ route('admin.orders.index') }}">رجوع</a></div>
</form>
</x-admin>
