@props(['title', 'wide' => false])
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
  <nav aria-label="القائمة">
    <a href="{{ route('admin.products.index') }}" @class(['on' => request()->routeIs('admin.products.*')])>الأصناف</a>
    <a href="{{ route('admin.categories.index') }}" @class(['on' => request()->routeIs('admin.categories.*')])>الأقسام</a>
    <a href="{{ route('admin.seasons.index') }}" @class(['on' => request()->routeIs('admin.seasons.*')])>المواسم</a>
    <a href="{{ route('admin.team.index') }}" @class(['on' => request()->routeIs('admin.team.*')])>فريق العمل</a>
    <a href="{{ route('admin.reviews.index') }}" @class(['on' => request()->routeIs('admin.reviews.*')])>آراء الزبائن</a>
    <a href="{{ route('admin.customers.index') }}" @class(['on' => request()->routeIs('admin.customers.*')])>الزبائن</a>
    <h2>الطلبات والحسابات</h2>
    <a href="{{ route('admin.orders.index') }}" @class(['on' => request()->routeIs('admin.orders.*')])>الطلبات</a>
    <a href="{{ route('admin.accounts.report', 'usd') }}" @class(['on' => request()->route('currency') === 'usd'])>حسابات الدولار</a>
    <a href="{{ route('admin.accounts.report', 'lbp') }}" @class(['on' => request()->route('currency') === 'lbp'])>حسابات الليرة</a>
    <h2>محتوى الموقع</h2>
    @foreach (config('site.content') as $key => $item)
      <a href="{{ route('admin.content.edit', $key) }}" @class(['on' => request()->route('section') === $key])>{{ $item['title'] }}</a>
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
