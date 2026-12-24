<x-admin title="كلمة السر">
<form class="card form" method="post" action="{{ route('admin.password') }}">
  @csrf @method('put')
  <label>كلمة السر الحالية<input type="password" name="current_password" dir="ltr" autocomplete="current-password" required></label>
  <label>كلمة السر الجديدة<input type="password" name="password" dir="ltr" minlength="8" autocomplete="new-password" required></label>
  <label>كلمة السر الجديدة مرة تانية<input type="password" name="password_confirmation" dir="ltr" minlength="8" autocomplete="new-password" required></label>
  <button class="btn">غيّر كلمة السر</button>
</form>
</x-admin>
