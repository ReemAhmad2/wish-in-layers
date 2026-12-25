<x-admin title="المواسم">
<x-slot:actions><a class="btn" href="{{ route('admin.seasons.create') }}">إضافة موسم</a></x-slot:actions>
<p class="lead">عند تفعيل الموسم، تصبح أصنافه متوفرة وتضيء حلقته في الموقع.</p>
<section class="group" data-sort="{{ route('admin.reorder', 'seasons') }}">
  @forelse ($seasons as $season)
  <article data-id="{{ $season->id }}" class="row home">
    <button type="button" class="pick" style="--c:{{ $season->iconData()['color'] }}" aria-pressed="{{ $season->active ? 'true' : 'false' }}" aria-label="تفعيل أو إيقاف {{ $season->name['ar'] }}" data-toggle="{{ route('admin.toggle.season', $season) }}"><span class="ring"><x-icon :season="$season"/></span></button>
    <a class="who" href="{{ route('admin.seasons.edit', $season) }}"><b>{{ $season->name['ar'] }}</b><small dir="ltr">{{ $season->name['en'] ?? '' }}</small></a>
    <a class="btn ghost" href="{{ route('admin.seasons.edit', $season) }}">تعديل</a>
    <x-grip :name="$season->name['ar']"/>
  </article>
  @empty
  <p class="empty">لا توجد مواسم بعد.</p>
  @endforelse
</section>
</x-admin>
