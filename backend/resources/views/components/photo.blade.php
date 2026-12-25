@props(['name' => 'image', 'label' => 'الصورة', 'value' => null, 'hint' => null, 'fallback' => null, 'src' => null])
<fieldset class="photo" data-photo>
  <legend>{{ $label }}</legend>
  <div class="frame">
    <img src="{{ \App\Support\Images::url($src ?: $value ?: $fallback) }}" alt="" @if (! $value && ! $fallback) hidden @endif>
    <span @if ($value || $fallback) hidden @endif>لا توجد صورة</span>
  </div>
  <div>
    <label class="btn ghost">اختيار صورة<input type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp"></label>
    @if ($value)<label class="check"><input type="checkbox" name="remove_{{ $name }}" value="1"> حذف الصورة</label>@endif
    @if ($value && ! $src && ! \App\Support\Images::uploaded($value))<p class="hint">هذه صورة مؤقتة. ارفع صورتك بدلاً منها.</p>@endif
    @if ($hint)<p class="hint">{{ $hint }}</p>@endif
  </div>
</fieldset>
