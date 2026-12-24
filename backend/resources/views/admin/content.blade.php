<x-admin :title="$schema['title']">
<form class="form" method="post" enctype="multipart/form-data" action="{{ route('admin.content.update', $section) }}">
  @csrf @method('put')
  @foreach ($schema['groups'] ?? [null => $schema['fields']] as $group => $names)
  <section class="card form">
    @if ($group)<h2>{{ $group }}</h2>@endif
    @foreach (array_keys($names) as $name)
      <x-field :name="$name" :field="$schema['fields'][$name]" :value="$value[$name] ?? null"/>
    @endforeach
  </section>
  @endforeach
  <div class="end-acts stick"><button class="btn">احفظ التعديلات</button></div>
</form>
</x-admin>
