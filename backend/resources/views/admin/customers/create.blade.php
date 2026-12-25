<x-admin title="زبون جديد">
<form class="card form" method="post" enctype="multipart/form-data" action="{{ route('admin.customers.store') }}">
  @csrf
  <label>اسم الزبون<input name="name" value="{{ old('name') }}" maxlength="100" required></label>
  <label>رقم الهاتف<input name="phone" type="tel" dir="ltr" value="{{ old('phone') }}" maxlength="30" autocomplete="off"></label>
  <x-photo label="صورة (اختياري)"/>
  <label>تفاصيل الطلب<textarea name="details" rows="3" maxlength="2000" placeholder="مثلاً: كيك شوكولا لـ 10 أشخاص">{{ old('details') }}</textarea></label>
  <label>تاريخ الطلب<input type="date" name="ordered_on" value="{{ old('ordered_on', today()->format('Y-m-d')) }}"></label>
  <div class="end-acts"><button class="btn">حفظ</button><a class="btn ghost" href="{{ route('admin.customers.index') }}">رجوع</a></div>
</form>
</x-admin>
