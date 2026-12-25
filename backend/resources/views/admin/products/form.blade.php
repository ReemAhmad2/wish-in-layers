<x-admin :title="$product->exists ? 'تعديل: '.$product->name['ar'] : 'صنف جديد'">
<form class="card form" method="post" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
  @csrf @if ($product->exists) @method('put') @endif
  <x-bi name="name" label="اسم الصنف" :value="$product->exists ? $product->name : null"/>
  <label>القسم
    <select name="category_id" required>
      <option value="">اختر القسم</option>
      @foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>{{ $category->name['ar'] }}</option>@endforeach
    </select>
  </label>
  <x-photo :value="$product->exists ? $product->image : null"/>
  <x-season-picker :seasons="$seasons" :model="$product" hint="بدون موسم، يكون الصنف متوفراً طوال السنة. يمكن اختيار أكثر من موسم."/>
  <x-switch name="available" :on="old('_token') ? old('available') : $product->available" label="متوفر الآن"/>
  <x-switch name="featured" :on="old('_token') ? old('featured') : $product->featured" label="يظهر في الصفحة الرئيسية"/>
  <div class="end-acts"><button class="btn">حفظ الصنف</button><a class="btn ghost" href="{{ route('admin.products.index') }}">رجوع</a></div>
</form>
@if ($product->exists)
<form class="danger" method="post" action="{{ route('admin.products.destroy', $product) }}" data-confirm="هل تريد حذف «{{ $product->name['ar'] }}»؟ لا يمكن التراجع عن الحذف.">@csrf @method('delete')<button>حذف الصنف</button></form>
@endif
</x-admin>
