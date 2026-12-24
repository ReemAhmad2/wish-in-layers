<x-admin title="ترتيب أول الصفحة">
<x-slot:actions><a class="btn ghost" href="{{ route('admin.products.index') }}">كل الأصناف</a></x-slot:actions>
<p class="lead">هودي الأصناف اللي بتبين بالموقع قبل ما الزبون يختار قسم. أول صنف بيبين كبير. لتضيف صنف هون، افتحه وضوّي «بيبين بأول الصفحة».</p>
<section class="group">
  @forelse ($products as $product)
  <article class="row home" id="p{{ $product->id }}">
    <a class="thumb" href="{{ route('admin.products.edit', $product) }}" aria-label="عدّل {{ $product->name['ar'] }}">@if ($product->image)<img src="{{ $product->imageUrl() }}" alt="" loading="lazy">@else<span>بلا صورة</span>@endif</a>
    <a class="who" href="{{ route('admin.products.edit', $product) }}"><b>{{ $product->name['ar'] }}</b><small>{{ $product->category->name['ar'] }}</small></a>
    <div class="avail"><small>بيبين</small><x-switch name="featured" :on="$product->featured" :label="'بيبين بأول الصفحة: '.$product->name['ar']" :url="route('admin.toggle.product', $product)" field="featured"/></div>
    <x-move home :url="route('admin.products.move', $product)" :name="$product->name['ar']" :first="$loop->first" :last="$loop->last"/>
  </article>
  @empty
  <p class="empty">ما في أصناف مختارة لأول الصفحة.</p>
  @endforelse
</section>
</x-admin>
