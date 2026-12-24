@props(['url', 'name', 'first' => false, 'last' => false, 'home' => false])
<form class="move" method="post" action="{{ $url }}">
  @csrf @if ($home)<input type="hidden" name="home" value="1">@endif
  <button name="direction" value="up" aria-label="طلّع {{ $name }}" @disabled($first)>↑</button>
  <button name="direction" value="down" aria-label="نزّل {{ $name }}" @disabled($last)>↓</button>
</form>
