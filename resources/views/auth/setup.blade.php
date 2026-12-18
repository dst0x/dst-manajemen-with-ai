<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Setup — Manajemen Internal Mertani</title>
@vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-ink">
<div class="mx-auto flex min-h-screen w-full max-w-md flex-col sm:justify-center sm:py-10">
  <header class="relative overflow-hidden px-6 pb-14 pt-12">
    <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 rounded-full border border-line"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -right-2 top-14 h-24 w-32 rounded-2xl border border-line"></div>
    <div class="relative">
      <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-lime text-2xl font-bold text-ink">M</div>
      <h1 class="mt-5 text-3xl font-semibold">Buat Akun Manajemen</h1>
      <p class="mt-2 text-sm text-fog">Akun pertama untuk mengelola divisi lain</p>
    </div>
  </header>
  <main class="relative -mt-8 flex-1 rounded-t-[2rem] border border-line bg-card px-6 pb-8 pt-7 sm:flex-none sm:rounded-[2rem]">
    @if($errors->any())
      <p class="mb-5 rounded-xl border border-red-900 bg-red-950/40 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</p>
    @endif
    <form method="post" action="{{ route('setup') }}" class="space-y-5">@csrf
      <div>
        <label for="name" class="text-xs font-semibold tracking-widest text-fog">NAMA</label>
        <input id="name" name="name" value="{{ old('name') }}" class="field mt-2" placeholder="Nama anda" required>
      </div>
      <div>
        <label for="pin" class="text-xs font-semibold tracking-widest text-fog">PIN</label>
        <input id="pin" name="pin" type="password" inputmode="numeric" class="field mt-2" placeholder="PIN minimal 4 angka" required>
      </div>
      <button class="w-full rounded-2xl bg-lime py-3.5 font-semibold text-ink">Buat akun</button>
      <p class="text-sm text-fog">Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-lime">Masuk</a>
      </p>
    </form>
    <footer class="mt-10 flex items-center justify-between text-xs text-fog">
      <span>&copy; Merapi Tani Instrumen 2026</span>
      <span>V1.0.0</span>
    </footer>
  </main>
</div>
</body>
</html>
