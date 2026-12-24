<x-admin :title="$category->exists ? 'تعديل: '.$category->name['ar'] : 'قسم جديد'">
<form class="card form" method="post" enctype="multipart/form-data" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
  @csrf @if ($category->exists) @method('put') @endif
  <x-bi name="name" label="اسم القسم" :value="$category->exists ? $category->name : null"/>
  <x-photo :value="$category->exists ? $category->image : null"/>
  <x-season-picker :seasons="$seasons" :model="$category" hint="إذا اخترت موسم، القسم كله بيتوفر بس لما الموسم يكون مضوّى."/>
  <x-switch name="available" :on="old('_token') ? old('available') : $category->available" label="القسم متوفر"/>
  <div class="end-acts"><button class="btn">احفظ القسم</button><a class="btn ghost" href="{{ route('admin.categories.index') }}">رجوع</a></div>
</form>
@if ($category->exists)
<form class="danger" method="post" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="بدك تمحي قسم «{{ $category->name['ar'] }}»؟ ما فيك ترجّعه.">@csrf @method('delete')<button>امحي القسم</button></form>
@endif
</x-admin>
