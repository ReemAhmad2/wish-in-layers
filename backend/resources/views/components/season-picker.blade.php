@props(['seasons', 'model', 'hint'])
@php $picked = array_map('intval', old('_token') ? old('seasons', []) : ($model->exists ? $model->seasons->pluck('id')->all() : [])); @endphp
<fieldset>
  <legend>الموسم</legend>
  <div class="picker">
    @foreach ($seasons as $season)
      <label class="pick" style="--c:{{ $season->iconData()['color'] }}"><input type="checkbox" name="seasons[]" value="{{ $season->id }}" @checked(in_array($season->id, $picked))><span class="ring"><x-icon :season="$season"/></span>{{ $season->name['ar'] }}</label>
    @endforeach
  </div>
  <p class="hint">{{ $hint }}</p>
</fieldset>
