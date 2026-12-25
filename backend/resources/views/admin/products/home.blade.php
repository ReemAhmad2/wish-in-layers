<x-admin title="ترتيب الصفحة الرئيسية">
<x-slot:actions><a class="btn ghost" href="{{ route('admin.products.index') }}">كل الأصناف</a></x-slot:actions>
<p class="lead">تظهر هذه الأصناف في الموقع قبل أن يختار الزبون قسماً. اسحب المقبض لتغيير الترتيب. لإضافة صنف هنا، افتحه وفعّل «يظهر في الصفحة الرئيسية».</p>
<section class="group" data-sort="{{ route('admin.reorder', 'products') }}">
  @forelse ($products as $product)
  <article data-id="{{ $product->id }}" class="row home" id="p{{ $product->id }}">
    <a class="thumb" href="{{ route('admin.products.edit', $product) }}" aria-label="تعديل {{ $product->name['ar'] }}">@if ($product->image)<img src="{{ $product->imageUrl() }}" alt="" loading="lazy">@else<span>لا توجد صورة</span>@endif</a>
    <a class="who" href="{{ route('admin.products.edit', $product) }}"><b>{{ $product->name['ar'] }}</b><small>{{ $product->category->name['ar'] }}</small></a>
    <div class="avail"><small>ظاهر</small><x-switch name="featured" :on="$product->featured" :label="'يظهر في الصفحة الرئيسية: '.$product->name['ar']" :url="route('admin.toggle.product', $product)" field="featured"/></div>
    <x-grip :name="$product->name['ar']"/>
  </article>
  @empty
  <p class="empty">لا توجد أصناف مختارة للصفحة الرئيسية.</p>
  @endforelse
</section>
</x-admin>
