<x-admin :title="$member->exists ? 'تعديل: '.$member->name['ar'] : 'عضو جديد في الفريق'">
<form class="card form" method="post" enctype="multipart/form-data" action="{{ $member->exists ? route('admin.team.update', $member) : route('admin.team.store') }}">
  @csrf @if ($member->exists) @method('put') @endif
  <x-photo label="صورة الشخص" :value="$member->exists ? $member->image : null" hint="يُفضّل استخدام صورة PNG بدون خلفية، من الخصر إلى الأعلى. ويمكن أيضاً استخدام صورة عادية."/>
  <fieldset><legend>لون الخلفية</legend>
    <div class="picker">
      @foreach (config('site.team_colors') as $key => $color)
        <label class="pick" style="--c:{{ $color['hex'] }}"><input type="radio" name="color" value="{{ $key }}" @checked(old('color', $member->color) === $key)><span class="ring dot"></span>{{ $color['label'] }}</label>
      @endforeach
    </div>
  </fieldset>
  <x-bi name="name" label="الاسم" :value="$member->exists ? $member->name : null"/>
  <x-bi name="role" label="الدور" :value="$member->exists ? $member->role : null"/>
  <x-bi name="bio" label="نبذة" long optional :value="$member->exists ? $member->bio : null"/>
  <div class="end-acts"><button class="btn">حفظ</button><a class="btn ghost" href="{{ route('admin.team.index') }}">رجوع</a></div>
</form>
@if ($member->exists)
<form class="danger" method="post" action="{{ route('admin.team.destroy', $member) }}" data-confirm="هل تريد حذف «{{ $member->name['ar'] }}» من الفريق؟ لا يمكن التراجع عن الحذف.">@csrf @method('delete')<button>حذف من الفريق</button></form>
@endif
</x-admin>
