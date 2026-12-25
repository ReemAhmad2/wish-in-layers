<x-admin title="كلمة المرور">
<form class="card form" method="post" action="{{ route('admin.password') }}">
  @csrf @method('put')
  <label>كلمة المرور الحالية<input type="password" name="current_password" dir="ltr" autocomplete="current-password" required></label>
  <label>كلمة المرور الجديدة<input type="password" name="password" dir="ltr" minlength="8" autocomplete="new-password" required></label>
  <label>تأكيد كلمة المرور الجديدة<input type="password" name="password_confirmation" dir="ltr" minlength="8" autocomplete="new-password" required></label>
  <button class="btn">تغيير كلمة المرور</button>
</form>
</x-admin>
