<x-admin title="الأصناف">
<x-slot:actions>
  <a class="btn ghost" href="{{ route('admin.products.home') }}">ترتيب الصفحة الرئيسية</a>
  <a class="btn" href="{{ route('admin.products.create') }}">إضافة صنف</a>
</x-slot:actions>

@if ($seasons->isNotEmpty())
<section class="now">
  <div><h2>ما هو الموسم الحالي؟</h2><p>عند تفعيل الموسم، تصبح كل أصنافه متوفرة في الموقع. وعند إيقافه، تظهر «غير متوفر حالياً».</p></div>
  <div class="picker">
    @foreach ($seasons as $season)
      <button type="button" class="pick big" style="--c:{{ $season->iconData()['color'] }}" aria-pressed="{{ $season->active ? 'true' : 'false' }}" data-toggle="{{ route('admin.toggle.season', $season) }}"><span class="ring"><x-icon :season="$season"/></span>{{ $season->name['ar'] }}</button>
    @endforeach
  </div>
</section>
@endif

<div class="tools">
  <input type="search" id="q" placeholder="بحث عن صنف" aria-label="بحث عن صنف">
  <select id="show" aria-label="عرض">
    <option value="">كل الأصناف</option><option value="photo">بحاجة إلى صورة</option><option value="off">غير متوفرة</option>
  </select>
  <select id="jump" aria-label="الانتقال إلى قسم">
    <option value="">الانتقال إلى قسم…</option>
    @foreach ($categories as $category)<option value="c{{ $category->id }}">{{ $category->name['ar'] }}</option>@endforeach
  </select>
</div>
<p class="empty" id="none" hidden>لم يتم العثور على أصناف.</p>

@foreach ($categories as $category)
<section class="group" data-sort="{{ route('admin.reorder', 'products') }}" id="c{{ $category->id }}">
  <header>
    <h2>{{ $category->name['ar'] }}</h2>
    @foreach ($category->seasons as $season)<span class="tag" style="--c:{{ $season->iconData()['color'] }}">{{ $season->name['ar'] }}</span>@endforeach
    <a href="{{ route('admin.products.create', ['category' => $category->id]) }}">إضافة صنف هنا</a>
    <span class="end">القسم متوفر <x-switch name="available" :on="$category->available" :label="'القسم متوفر: '.$category->name['ar']" :url="route('admin.toggle.category', $category)"/></span>
  </header>
  @forelse ($category->products as $product)
  <article data-id="{{ $product->id }}" class="row" id="p{{ $product->id }}" data-name="{{ mb_strtolower(implode(' ', $product->name)) }}" data-photo-missing="{{ \App\Support\Images::uploaded($product->image) ? 0 : 1 }}">
    <a class="thumb" href="{{ route('admin.products.edit', $product) }}" aria-label="تعديل {{ $product->name['ar'] }}">@if ($product->image)<img src="{{ $product->imageUrl() }}" alt="" loading="lazy">@else<span>لا توجد صورة</span>@endif</a>
    <a class="who" href="{{ route('admin.products.edit', $product) }}"><b>{{ $product->name['ar'] }}</b><small dir="ltr">{{ $product->name['en'] ?? '' }}</small></a>
    <div class="picker small">
      @foreach ($seasons as $season)
        <button type="button" class="pick" style="--c:{{ $season->iconData()['color'] }}" aria-pressed="{{ $product->seasons->contains($season) ? 'true' : 'false' }}" aria-label="{{ $season->name['ar'] }}: {{ $product->name['ar'] }}" title="{{ $season->name['ar'] }}" data-toggle="{{ route('admin.toggle.product-season', [$product, $season]) }}"><span class="ring"><x-icon :season="$season"/></span></button>
      @endforeach
    </div>
    <div class="avail"><small>متوفر</small><x-switch name="available" :on="$product->available" :label="'متوفر: '.$product->name['ar']" :url="route('admin.toggle.product', $product)" field="available"/></div>
    <x-grip :name="$product->name['ar']"/>
  </article>
  @empty
  <p class="empty">لا توجد أصناف في هذا القسم بعد.</p>
  @endforelse
</section>
@endforeach
</x-admin>
