<x-admin title="فريق العمل">
<x-slot:actions><a class="btn ghost" href="{{ route('home') }}?l=ar#team" target="_blank" rel="noopener">عرض في الموقع</a><a class="btn" href="{{ route('admin.team.create') }}">إضافة شخص</a></x-slot:actions>
<p class="lead">يظهر أعضاء الفريق في الصفحة الرئيسية بهذا الترتيب. اسحب المقبض لتغيير الترتيب.</p>
<section class="group" data-sort="{{ route('admin.reorder', 'team') }}">
  @forelse ($members as $member)
  <article data-id="{{ $member->id }}" class="row home three" id="t{{ $member->id }}">
    <a class="thumb" style="background:{{ $member->colorHex() }}" href="{{ route('admin.team.edit', $member) }}" aria-label="تعديل {{ $member->name['ar'] }}">@if ($member->image)<img src="{{ $member->imageUrl() }}" alt="" loading="lazy">@else<span>لا توجد صورة</span>@endif</a>
    <a class="who" href="{{ route('admin.team.edit', $member) }}"><b>{{ $member->name['ar'] }}</b><small>{{ $member->role['ar'] }}</small></a>
    <x-grip :name="$member->name['ar']"/>
  </article>
  @empty
  <p class="empty">لا يوجد أعضاء بعد. لن يظهر قسم الفريق في الموقع قبل إضافة أول شخص.</p>
  @endforelse
</section>
</x-admin>
