@props(['name', 'label', 'value' => null, 'long' => false, 'optional' => false])
@php
  $old = str_replace(['[', ']'], ['.', ''], $name);
  $ar = old("$old.ar", $value['ar'] ?? '');
  $en = old("$old.en", $value['en'] ?? '');
@endphp
<fieldset class="bi">
  <legend>{{ $label }}</legend>
  <label><small>عربي</small>
    @if ($long)<textarea name="{{ $name }}[ar]" rows="3" dir="rtl" @required(! $optional)>{{ $ar }}</textarea>
    @else<input name="{{ $name }}[ar]" value="{{ $ar }}" dir="rtl" @required(! $optional)>@endif
  </label>
  <label><small>English</small>
    @if ($long)<textarea name="{{ $name }}[en]" rows="3" dir="ltr">{{ $en }}</textarea>
    @else<input name="{{ $name }}[en]" value="{{ $en }}" dir="ltr">@endif
  </label>
</fieldset>
