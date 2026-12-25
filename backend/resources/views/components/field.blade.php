@props(['name', 'field', 'value' => null])
@php
  [$label, $type] = $field;
  $sub = $field[2] ?? [];
  $row = fn ($i, $v) => view('admin.list-row', ['name' => $name.'['.$i.']', 'sub' => $sub, 'value' => $v, 'label' => $label]);
@endphp
@switch($type)
  @case('bi') <x-bi :name="$name" :label="$label" :value="$value"/> @break
  @case('bitext') <x-bi :name="$name" :label="$label" :value="$value" long/> @break
  @case('image') <x-photo :name="$name" :label="$label" :value="$value"/> @break
  @case('bool') <x-switch :name="$name" :label="$label" :on="old('_token') ? old($name) : $value"/> @break
  @case('select')
    <label>{{ $label }}<select name="{{ $name }}">@foreach ($sub as $key => $text)<option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>@endforeach</select></label>
    @break
  @case('list')
    <fieldset data-list>
      <legend>{{ $label }}</legend>
      <div data-rows>@foreach (old('_token') ? old($name, []) : ($value ?? []) as $i => $item){{ $row($i, $item) }}@endforeach</div>
      <template>{{ $row('__i__', null) }}</template>
      <button type="button" class="btn ghost" data-add>إضافة سطر</button>
    </fieldset>
    @break
  @default
    <label>{{ $label }}<input name="{{ $name }}" dir="ltr" value="{{ old($name, $value) }}" @if ($type === 'url') type="url" placeholder="https://" @endif></label>
@endswitch
