<x-admin title="الأقسام">
<x-slot:actions><a class="btn" href="{{ route('admin.categories.create') }}">ضيف قسم</a></x-slot:actions>
<p class="lead">بنفس الترتيب اللي بيبينوا فيه بالموقع. اسحبهم من المسكة لترتّبهم.</p>
<section class="group" data-sort="{{ route('admin.reorder', 'categories') }}">
  @forelse ($categories as $category)
  <article data-id="{{ $category->id }}" class="row home" id="c{{ $category->id }}">
    <a class="thumb" href="{{ route('admin.categories.edit', $category) }}" aria-label="عدّل {{ $category->name['ar'] }}">@if ($category->image)<img src="{{ $category->imageUrl() }}" alt="" loading="lazy">@else<span>بلا صورة</span>@endif</a>
    <a class="who" href="{{ route('admin.categories.edit', $category) }}"><b>{{ $category->name['ar'] }}</b><small>{{ $category->products_count }} أصناف @foreach ($category->seasons as $season)<span class="tag" style="--c:{{ $season->iconData()['color'] }}">{{ $season->name['ar'] }}</span>@endforeach</small></a>
    <div class="avail"><small>متوفر</small><x-switch name="available" :on="$category->available" :label="'متوفر: '.$category->name['ar']" :url="route('admin.toggle.category', $category)"/></div>
    <x-grip :name="$category->name['ar']"/>
  </article>
  @empty
  <p class="empty">ما في أقسام بعد.</p>
  @endforelse
</section>
</x-admin>
