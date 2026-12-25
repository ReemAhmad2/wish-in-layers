@props(['name' => 'image', 'label' => 'الصورة', 'value' => null, 'hint' => null, 'fallback' => null, 'src' => null])
<fieldset class="photo" data-photo>
  <legend>{{ $label }}</legend>
  <div class="frame">
    <img src="{{ \App\Support\Images::url($src ?: $value ?: $fallback) }}" alt="" @if (! $value && ! $fallback) hidden @endif>
    <span @if ($value || $fallback) hidden @endif>ما في صورة</span>
  </div>
  <div>
    <label class="btn ghost">اختار صورة<input type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp"></label>
    @if ($value)<label class="check"><input type="checkbox" name="remove_{{ $name }}" value="1"> شيل الصورة</label>@endif
    @if ($value && ! $src && ! \App\Support\Images::uploaded($value))<p class="hint">هاي صورة مؤقتة. ارفع صورتك بدالها.</p>@endif
    @if ($hint)<p class="hint">{{ $hint }}</p>@endif
  </div>
</fieldset>
