@props(['name', 'label', 'value' => null, 'long' => false, 'optional' => false])
@php $old = str_replace(['[', ']'], ['.', ''], $name); @endphp
<fieldset class="bi">
  <legend>{{ $label }}</legend>
  @foreach (\App\Support\Text::LANGS as $lang => $title)
    @php $text = old("$old.$lang", $value[$lang] ?? ''); @endphp
    <label><small>{{ $title }}</small>
      @if ($long)<textarea name="{{ $name }}[{{ $lang }}]" rows="4" lang="{{ $lang }}" dir="{{ $lang === 'ar' ? 'rtl' : 'ltr' }}" @required($lang === 'ar' && ! $optional)>{{ $text }}</textarea>
      @else<input name="{{ $name }}[{{ $lang }}]" value="{{ $text }}" lang="{{ $lang }}" dir="{{ $lang === 'ar' ? 'rtl' : 'ltr' }}" @required($lang === 'ar' && ! $optional)>@endif
    </label>
  @endforeach
</fieldset>
