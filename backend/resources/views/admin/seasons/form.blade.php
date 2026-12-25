<x-admin :title="$season->exists ? 'تعديل: '.$season->name['ar'] : 'موسم جديد'">
<form class="card form" method="post" action="{{ $season->exists ? route('admin.seasons.update', $season) : route('admin.seasons.store') }}">
  @csrf @if ($season->exists) @method('put') @endif
  <x-bi name="name" label="اسم الموسم" :value="$season->exists ? $season->name : null"/>
  <fieldset><legend>الرمز</legend>
    <div class="picker">
      @foreach (config('site.icons') as $key => $icon)
        <label class="pick" style="--c:{{ $icon['color'] }}"><input type="radio" name="icon" value="{{ $key }}" @checked(old('icon', $season->icon) === $key)><span class="ring"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon['path'] }}"/></svg></span>{{ $icon['label'] }}</label>
      @endforeach
    </div>
  </fieldset>
  <x-switch name="active" :on="old('_token') ? old('active') : $season->active" label="الموسم مفعّل الآن"/>
  <div class="end-acts"><button class="btn">حفظ الموسم</button><a class="btn ghost" href="{{ route('admin.seasons.index') }}">رجوع</a></div>
</form>
@if ($season->exists)
<form class="danger" method="post" action="{{ route('admin.seasons.destroy', $season) }}" data-confirm="هل تريد حذف موسم «{{ $season->name['ar'] }}»؟ ستصبح أصنافه متوفرة طوال السنة.">@csrf @method('delete')<button>حذف الموسم</button></form>
@endif
</x-admin>
