<x-admin title="الأصناف">
<x-slot:actions>
  <a class="btn ghost" href="{{ route('admin.products.home') }}">ترتيب أول الصفحة</a>
  <a class="btn" href="{{ route('admin.products.create') }}">ضيف صنف</a>
</x-slot:actions>

@if ($seasons->isNotEmpty())
<section class="now">
  <div><h2>شو الموسم هلّق؟</h2><p>ضوّي الموسم، وكل أصنافه بتصير متوفرة بالموقع. طفّيه، وبيصيروا «مش متوفر هلّق».</p></div>
  <div class="picker">
    @foreach ($seasons as $season)
      <button type="button" class="pick big" style="--c:{{ $season->iconData()['color'] }}" aria-pressed="{{ $season->active ? 'true' : 'false' }}" data-toggle="{{ route('admin.toggle.season', $season) }}"><span class="ring"><x-icon :season="$season"/></span>{{ $season->name['ar'] }}</button>
    @endforeach
  </div>
</section>
@endif

<div class="tools">
  <input type="search" id="q" placeholder="دوّر على صنف" aria-label="دوّر على صنف">
  <select id="show" aria-label="فرجيني">
    <option value="">كل الأصناف</option><option value="photo">بدها صورة</option><option value="off">مش متوفرة</option>
  </select>
  <select id="jump" aria-label="روح لقسم">
    <option value="">روح لقسم…</option>
    @foreach ($categories as $category)<option value="c{{ $category->id }}">{{ $category->name['ar'] }}</option>@endforeach
  </select>
</div>
<p class="empty" id="none" hidden>ما لقينا أصناف.</p>

@foreach ($categories as $category)
<section class="group" id="c{{ $category->id }}">
  <header>
    <h2>{{ $category->name['ar'] }}</h2>
    @foreach ($category->seasons as $season)<span class="tag" style="--c:{{ $season->iconData()['color'] }}">{{ $season->name['ar'] }}</span>@endforeach
    <a href="{{ route('admin.products.create', ['category' => $category->id]) }}">ضيف صنف هون</a>
    <span class="end">القسم متوفر <x-switch name="available" :on="$category->available" :label="'القسم متوفر: '.$category->name['ar']" :url="route('admin.toggle.category', $category)"/></span>
  </header>
  @forelse ($category->products as $product)
  <article class="row" id="p{{ $product->id }}" data-name="{{ mb_strtolower($product->name['ar'].' '.($product->name['en'] ?? '')) }}" data-photo-missing="{{ \App\Support\Images::uploaded($product->image) ? 0 : 1 }}">
    <a class="thumb" href="{{ route('admin.products.edit', $product) }}" aria-label="عدّل {{ $product->name['ar'] }}">@if ($product->image)<img src="{{ $product->imageUrl() }}" alt="" loading="lazy">@else<span>بلا صورة</span>@endif</a>
    <a class="who" href="{{ route('admin.products.edit', $product) }}"><b>{{ $product->name['ar'] }}</b><small dir="ltr">{{ $product->name['en'] ?? '' }}</small></a>
    <div class="picker small">
      @foreach ($seasons as $season)
        <button type="button" class="pick" style="--c:{{ $season->iconData()['color'] }}" aria-pressed="{{ $product->seasons->contains($season) ? 'true' : 'false' }}" aria-label="{{ $season->name['ar'] }}: {{ $product->name['ar'] }}" title="{{ $season->name['ar'] }}" data-toggle="{{ route('admin.toggle.product-season', [$product, $season]) }}"><span class="ring"><x-icon :season="$season"/></span></button>
      @endforeach
    </div>
    <div class="avail"><small>متوفر</small><x-switch name="available" :on="$product->available" :label="'متوفر: '.$product->name['ar']" :url="route('admin.toggle.product', $product)" field="available"/></div>
    <x-move :url="route('admin.products.move', $product)" :name="$product->name['ar']" :first="$loop->first" :last="$loop->last"/>
  </article>
  @empty
  <p class="empty">ما في أصناف بهالقسم بعد.</p>
  @endforelse
</section>
@endforeach
</x-admin>
