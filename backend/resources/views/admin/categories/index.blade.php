<x-admin title="الأقسام">
<x-slot:actions><a class="btn" href="{{ route('admin.categories.create') }}">إضافة قسم</a></x-slot:actions>
<p class="lead">تظهر الأقسام في الموقع بهذا الترتيب. اسحب المقبض لتغيير الترتيب.</p>
<section class="group" data-sort="{{ route('admin.reorder', 'categories') }}">
  @forelse ($categories as $category)
  <article data-id="{{ $category->id }}" class="row home" id="c{{ $category->id }}">
    <a class="thumb" href="{{ route('admin.categories.edit', $category) }}" aria-label="تعديل {{ $category->name['ar'] }}">@if ($category->image)<img src="{{ $category->imageUrl() }}" alt="" loading="lazy">@else<span>لا توجد صورة</span>@endif</a>
    <a class="who" href="{{ route('admin.categories.edit', $category) }}"><b>{{ $category->name['ar'] }}</b><small>عدد الأصناف: {{ $category->products_count }} @foreach ($category->seasons as $season)<span class="tag" style="--c:{{ $season->iconData()['color'] }}">{{ $season->name['ar'] }}</span>@endforeach</small></a>
    <div class="avail"><small>متوفر</small><x-switch name="available" :on="$category->available" :label="'متوفر: '.$category->name['ar']" :url="route('admin.toggle.category', $category)"/></div>
    <x-grip :name="$category->name['ar']"/>
  </article>
  @empty
  <p class="empty">لا توجد أقسام بعد.</p>
  @endforelse
</section>
</x-admin>
