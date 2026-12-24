<x-admin title="المواسم">
<x-slot:actions><a class="btn" href="{{ route('admin.seasons.create') }}">ضيف موسم</a></x-slot:actions>
<p class="lead">الموسم المضوّى أصنافه متوفرة وحلقته بتلمع بالموقع.</p>
<section class="group">
  @forelse ($seasons as $season)
  <article class="row home">
    <button type="button" class="pick" style="--c:{{ $season->iconData()['color'] }}" aria-pressed="{{ $season->active ? 'true' : 'false' }}" aria-label="ضوّي أو طفّي {{ $season->name['ar'] }}" data-toggle="{{ route('admin.toggle.season', $season) }}"><span class="ring"><x-icon :season="$season"/></span></button>
    <a class="who" href="{{ route('admin.seasons.edit', $season) }}"><b>{{ $season->name['ar'] }}</b><small dir="ltr">{{ $season->name['en'] ?? '' }}</small></a>
    <a class="btn ghost" href="{{ route('admin.seasons.edit', $season) }}">عدّل</a>
  </article>
  @empty
  <p class="empty">ما في مواسم بعد.</p>
  @endforelse
</section>
</x-admin>
