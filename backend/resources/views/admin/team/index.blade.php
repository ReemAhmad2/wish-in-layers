<x-admin title="فريق العمل">
<x-slot:actions><a class="btn ghost" href="{{ route('about') }}?l=ar" target="_blank" rel="noopener">شوف الصفحة</a><a class="btn" href="{{ route('admin.team.create') }}">ضيف شخص</a></x-slot:actions>
<p class="lead">بيبينوا بصفحة «من نحنا» بنفس هالترتيب.</p>
<section class="group">
  @forelse ($members as $member)
  <article class="row home three" id="t{{ $member->id }}">
    <a class="thumb" style="background:{{ $member->colorHex() }}" href="{{ route('admin.team.edit', $member) }}" aria-label="عدّل {{ $member->name['ar'] }}">@if ($member->image)<img src="{{ $member->imageUrl() }}" alt="" loading="lazy">@else<span>بلا صورة</span>@endif</a>
    <a class="who" href="{{ route('admin.team.edit', $member) }}"><b>{{ $member->name['ar'] }}</b><small>{{ $member->role['ar'] }}</small></a>
    <x-move :url="route('admin.team.move', $member)" :name="$member->name['ar']" :first="$loop->first" :last="$loop->last"/>
  </article>
  @empty
  <p class="empty">ما في حدا بعد. قسم الفريق ما بيبين بالموقع لحد ما تضيف أول شخص.</p>
  @endforelse
</section>
</x-admin>
