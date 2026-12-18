<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title','Manajemen Internal Mertani')</title>
@vite(['resources/css/app.css'])
</head>
<body>
<header class="border-b border-line">
  <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4">
    <a href="{{ route('dashboard') }}" class="font-semibold">Manajemen Internal <span class="text-lime">Mertani</span></a>
    @isset($currentUser)
    <div class="flex items-center gap-3 text-sm">
      <a href="{{ route('sensors') }}" class="text-fog">Master Sensor</a>
      <span class="chip">{{ $currentUser->name }} · {{ $currentUser->role }}</span>
      <form method="post" action="{{ route('logout') }}">@csrf<button class="btn-ghost">Keluar</button></form>
    </div>
    @endisset
  </div>
</header>
<main class="mx-auto max-w-6xl px-4 py-8">
  @if(session('ok'))<p class="card mb-4 text-lime">{{ session('ok') }}</p>@endif
  @if($errors->any())<p class="card mb-4 text-red-400">{{ $errors->first() }}</p>@endif
  @yield('content')
</main>
</body>
</html>
