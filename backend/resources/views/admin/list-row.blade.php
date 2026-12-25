<div class="item">
  <x-grip :name="$label"/>
  <div class="form">
    @forelse ($sub as $key => [$text, $type])
      <x-bi :name="$name.'['.$key.']'" :label="$text" :value="$value[$key] ?? null" :long="$type === 'bitext'"/>
    @empty
      <x-bi :name="$name" :label="$label" :value="$value"/>
    @endforelse
  </div>
  <button type="button" class="link" data-drop>حذف</button>
</div>
