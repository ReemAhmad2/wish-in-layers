@props(['name', 'on' => false, 'label', 'url' => null, 'field' => null])
{{-- مع url بينحفظ فوراً، وبلاه بيكون جزء من النموذج --}}
<label class="switch">
  <input type="checkbox" role="switch" value="1" @checked($on) @if ($url) data-toggle="{{ $url }}" @if ($field) data-field="{{ $field }}" @endif aria-label="{{ $label }}" @else name="{{ $name }}" @endif>
  <i></i>@unless ($url)<span>{{ $label }}</span>@endunless
</label>
