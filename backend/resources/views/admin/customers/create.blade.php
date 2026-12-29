<x-admin title="زبون جديد">
<form class="card form" method="post" enctype="multipart/form-data" action="{{ route('admin.customers.store') }}">
  @csrf
  <label>اسم الزبون<input name="name" value="{{ old('name') }}" maxlength="100" required></label>
  <label>رقم الهاتف<input name="phone" type="tel" dir="ltr" value="{{ old('phone') }}" maxlength="30" autocomplete="off"></label>
  <x-photo label="صورة (اختياري)"/>
  <h2>أول طلب (اختياري)</h2>
  @include('admin.orders.fields', ['order' => null, 'old' => true, 'optional' => true])
  <div class="end-acts"><button class="btn">حفظ</button><a class="btn ghost" href="{{ route('admin.customers.index') }}">رجوع</a></div>
</form>
</x-admin>
