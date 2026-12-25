<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>تسجيل الدخول | لوحة Wish in Layers</title>
<link rel="icon" href="{{ asset('img/logo.png') }}">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700&family=El+Messiri:wght@600;700&family=Figtree:wght@500;700&display=swap">
<link rel="stylesheet" href="{{ asset('assets/admin.css') }}?v={{ filemtime(public_path('assets/admin.css')) }}">
</head>
<body class="gate">
<form method="post" action="{{ route('login') }}">
  @csrf
  <img src="{{ asset('img/logo.png') }}" alt="Wish in Layers">
  <h1>لوحة التحكم</h1>
  @if ($errors->any())<p class="msg bad" role="alert">{{ $errors->first() }}</p>@endif
  <label>البريد الإلكتروني<input type="email" name="email" value="{{ old('email') }}" dir="ltr" autocomplete="username" required autofocus></label>
  <label>كلمة المرور<input type="password" name="password" dir="ltr" autocomplete="current-password" required></label>
  <label class="check"><input type="checkbox" name="remember" value="1"> تذكّرني على هذا الجهاز</label>
  <button class="btn">تسجيل الدخول</button>
</form>
</body>
</html>
