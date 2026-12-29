@props(['title', 'wide' => false])
@php
  $link = fn (string $label, string $name) => [$label, route("admin.$name.index"), request()->routeIs("admin.$name.*")];
  $money = fn (string $label, string $currency) => [$label, route('admin.accounts.report', $currency), request()->route('currency') === $currency];
  $menu = [
    'المبيعات' => [$link('الطلبات', 'orders'), $link('الزبائن', 'customers')],
    'الحسابات' => [$money('حسابات الدولار', 'usd'), $money('حسابات الليرة', 'lbp')],
    'المنتجات' => [$link('الأصناف', 'products'), $link('الأقسام', 'categories'), $link('المواسم', 'seasons')],
    'الموقع' => [
      ...collect(config('site.content'))->map(fn ($item, $key) => [$item['title'], route('admin.content.edit', $key), request()->route('section') === $key])->values(),
      $link('فريق العمل', 'team'), $link('آراء الزبائن', 'reviews'),
    ],
  ];
  $area = collect($menu)->search(fn ($links) => collect($links)->contains(fn ($item) => $item[2]));
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}"><meta name="robots" content="noindex">
<title>{{ $title }} | لوحة Wish in Layers</title>
<link rel="icon" href="{{ asset('img/logo.png') }}">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700&family=El+Messiri:wght@600;700&family=Figtree:wght@500;700&family=Sacramento&display=swap">
<link rel="stylesheet" href="{{ asset('assets/admin.css') }}?v={{ filemtime(public_path('assets/admin.css')) }}">
</head>
<body>
<aside class="side">
  <a class="brand" href="{{ route('admin.products.index') }}" dir="ltr">Wish in Layers</a>
  {{-- عالموبايل: المجموعات بسطر، وتحتها روابط المجموعة المفتوحة بس --}}
  <nav class="areas" aria-label="أقسام اللوحة">
    @foreach ($menu as $group => $links)
      <a href="{{ $links[0][1] }}" @if ($group === $area) aria-current="true" @endif>{{ $group }}</a>
    @endforeach
  </nav>
  <nav class="links" aria-label="القائمة">
    @foreach ($menu as $group => $links)
    {{-- الموقع أطول مجموعة وأقل استعمال، فبتضل مسكّرة لحد ما تنفتح --}}
    <details @class(['here' => $group === $area]) @if ($group !== 'الموقع' || $group === $area) open @endif>
      <summary>{{ $group }}</summary>
      @foreach ($links as [$label, $url, $on])
        <a href="{{ $url }}" @class(['on' => $on]) @if ($on) aria-current="page" @endif>{{ $label }}</a>
      @endforeach
    </details>
    @endforeach
  </nav>
  <div class="foot">
    <a href="{{ route('home') }}?l=ar" target="_blank" rel="noopener">عرض الموقع</a>
    <a href="{{ route('admin.password') }}">كلمة المرور</a>
    <form method="post" action="{{ route('admin.logout') }}">@csrf<button>تسجيل الخروج</button></form>
  </div>
</aside>
<main>
  <header class="head"><h1>{{ $title }}</h1><div class="acts">{{ $actions ?? '' }}</div></header>
  @if (session('ok'))<p class="msg" role="status">{{ session('ok') }}</p>@endif
  @if (session('bad'))<p class="msg bad" role="alert">{{ session('bad') }}</p>@endif
  @if ($errors->any())<div class="msg bad" role="alert">@foreach (array_unique($errors->all()) as $error)<p>{{ $error }}</p>@endforeach</div>@endif
  {{ $slot }}
</main>
<div id="toast" role="status" aria-live="polite"></div>
<script src="{{ asset('assets/sortable.min.js') }}"></script>
<script src="{{ asset('assets/admin.js') }}?v={{ filemtime(public_path('assets/admin.js')) }}"></script>
</body>
</html>
