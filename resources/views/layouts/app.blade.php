<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title','Manajemen Internal Mertani')</title>
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body>
@php
    // Menu mengikuti alur kerja: order masuk sampai pengiriman.
    $icons = [
        'beranda' => '<path d="M4 10.5 12 3l8 7.5"/><path d="M6 9v11h12V9"/>',
        'penawaran' => '<path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4"/><path d="M10 12h5M10 16h5"/>',
        'detail' => '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 9h8M8 13h8M8 17h5"/>',
        'percepatan' => '<path d="M13 2 4 14h6l-1 8 9-12h-6z"/>',
        'katalog' => '<rect x="7" y="7" width="10" height="10" rx="2"/><path d="M10 2v3M14 2v3M10 19v3M14 19v3M2 10h3M2 14h3M19 10h3M19 14h3"/>',
        'divisi' => '<circle cx="9" cy="8" r="3.5"/><path d="M3 20c0-3.3 2.7-5 6-5s6 1.7 6 5"/><path d="M16 5.5a3.5 3.5 0 0 1 0 5.6M18.5 15.4c1.6.7 2.5 2.2 2.5 4.6"/>',
        'sales' => '<path d="M4 19V6a2 2 0 0 1 2-2h13v13H6a2 2 0 0 0-2 2Z"/><path d="M4 19a2 2 0 0 0 2 2h13"/>',
        'firmware' => '<path d="m8 8-4 4 4 4M16 8l4 4-4 4M13.5 5l-3 14"/>',
        'produksi' => '<path d="M3 21V10l6 4v-4l6 4V6h6v15z"/><path d="M3 21h18"/>',
        'qc' => '<path d="M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6z"/><path d="m9 12 2 2 4-4"/>',
        'pengiriman' => '<path d="M2 6h12v11H2zM14 10h4l4 4v3h-8"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="17.5" cy="17.5" r="1.8"/>',
    ];
    $routeName = request()->route()?->getName();
    $workflow = [
        ['label' => 'Beranda order', 'note' => 'Semua order dan tahapnya', 'icon' => 'beranda',
         'href' => route('dashboard'), 'active' => $routeName === 'dashboard'],
        ['label' => 'Penawaran klien', 'note' => 'Buat order, lalu penawaran', 'icon' => 'penawaran',
         'href' => route('dashboard').'#order-baru', 'active' => false],
        ['label' => 'Detail order', 'note' => 'Work order, QC, pengiriman', 'icon' => 'detail',
         'href' => route('dashboard').'#daftar-order', 'active' => $routeName === 'orders.show'],
        ['label' => 'Percepatan order', 'note' => 'Estimasi dan persetujuan bersama', 'icon' => 'percepatan',
         'href' => route('dashboard').'#daftar-order', 'active' => false],
        ['label' => 'Katalog sensor', 'note' => 'Master sensor dan datasheet', 'icon' => 'katalog',
         'href' => route('sensors'), 'active' => $routeName === 'sensors'],
    ];
    // Divisi pengguna disorot supaya tugasnya langsung ketemu.
    $roleDivision = [
        'sales' => 'Sales', 'atasan_sales' => 'Sales', 'firmware' => 'Firmware',
        'produksi' => 'Produksi', 'pengiriman' => 'Pengiriman',
    ];
    $myDivision = isset($currentUser) ? ($roleDivision[$currentUser->role] ?? null) : null;
    $divisions = [
        ['label' => 'Sales', 'note' => 'Penawaran klien', 'icon' => 'sales', 'href' => route('dashboard').'#order-baru'],
        ['label' => 'Firmware', 'note' => 'Work order firmware', 'icon' => 'firmware', 'href' => route('dashboard').'#daftar-order'],
        ['label' => 'Produksi', 'note' => 'Work order produksi', 'icon' => 'produksi', 'href' => route('dashboard').'#daftar-order'],
        ['label' => 'QC', 'note' => 'QC gabungan, setelah keduanya selesai', 'icon' => 'qc', 'href' => route('dashboard').'#daftar-order'],
        ['label' => 'Pengiriman', 'note' => 'Siap kirim dan serah terima', 'icon' => 'pengiriman', 'href' => route('dashboard').'#daftar-order'],
    ];
    $roleLabels = [
        'manajemen' => 'Manajemen', 'sales' => 'Sales', 'firmware' => 'Firmware',
        'produksi' => 'Produksi', 'pengiriman' => 'Pengiriman',
        'atasan_sales' => 'Atasan Sales', 'kepala_teknis' => 'Kepala Divisi Teknis',
    ];
    $crumbs = [
        'dashboard' => ['Beranda order', 'Semua order dalam satu papan, urut tahap kerja. Klik order untuk membuka detailnya.'],
        'orders.show' => ['Detail order', 'Firmware dan Produksi berjalan paralel; QC gabungan terbuka setelah keduanya selesai.'],
        'sensors' => ['Katalog sensor', 'Master sensor untuk penawaran dan work order, termasuk yang belum ada datasheet-nya.'],
    ];
    [$crumb, $help] = $crumbs[$routeName] ?? ['Manajemen Internal', ''];
@endphp
<div class="mx-auto flex min-h-screen w-full max-w-[88rem]">
  {{-- Sidebar desktop --}}
  <aside class="sticky top-0 hidden h-screen w-72 flex-none flex-col overflow-y-auto border-r border-line px-4 py-6 lg:flex">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-2">
      <span class="flex h-9 w-9 flex-none items-center justify-center rounded-[.625rem] bg-lime text-base font-bold text-ink">M</span>
      <span>
        <span class="block text-[.95rem] font-semibold leading-tight">Manajemen Internal</span>
        <span class="block text-xs text-fog">Mertani · order sampai pengiriman</span>
      </span>
    </a>

    <nav class="mt-8 space-y-1" aria-label="Alur kerja">
      <p class="menu-head mb-2">Alur kerja</p>
      @foreach($workflow as $item)
        <a href="{{ $item['href'] }}" class="menu-item {{ $item['active'] ? 'is-active' : '' }}">
          <svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">{!! $icons[$item['icon']] !!}</svg>
          <span><span class="menu-label">{{ $item['label'] }}</span><span class="menu-note">{{ $item['note'] }}</span></span>
        </a>
      @endforeach
    </nav>

    <nav class="mt-8 space-y-1" aria-label="Menu per divisi">
      <p class="menu-head mb-2">Menu per divisi</p>
      <p class="px-3 pb-1 text-xs text-faint">Pilih divisimu, langsung diarahkan ke tugasnya.</p>
      @foreach($divisions as $item)
        <a href="{{ $item['href'] }}" class="menu-item {{ $myDivision === $item['label'] ? 'is-division' : '' }}">
          <svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">{!! $icons[$item['icon']] !!}</svg>
          <span class="min-w-0">
            <span class="menu-label">{{ $item['label'] }}
              @if($myDivision === $item['label'])<span class="ml-1 text-xs font-medium text-lime">divisi kamu</span>@endif
            </span>
            <span class="menu-note">{{ $item['note'] }}</span>
          </span>
        </a>
      @endforeach
    </nav>

    @isset($currentUser)
    <div class="mt-auto border-t border-line pt-4">
      <p class="px-3 text-sm font-medium">{{ $currentUser->name }}</p>
      <p class="px-3 text-xs text-fog">{{ $roleLabels[$currentUser->role] ?? $currentUser->role }}</p>
      <form method="post" action="{{ route('logout') }}" class="mt-3">@csrf
        <button class="menu-item">
          <svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">{!! $icons['divisi'] !!}</svg>
          <span><span class="menu-label">Masuk / ganti divisi</span><span class="menu-note">Keluar, lalu masuk divisi lain</span></span>
        </button>
      </form>
    </div>
    @endisset
  </aside>

  <div class="min-w-0 flex-1">
    {{-- Header: breadcrumb + bantuan singkat --}}
    <header class="border-b border-line">
      <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6">
        <div class="min-w-0">
          <p class="text-xs text-faint">Beranda <span aria-hidden="true">›</span> <span class="text-fog">{{ $crumb }}</span></p>
          @if($help)<p class="mt-1 max-w-xl text-sm text-fog">{{ $help }}</p>@endif
        </div>
        @isset($currentUser)
        <div class="flex items-center gap-3 text-sm">
          <span class="chip">{{ $currentUser->name }} · {{ $roleLabels[$currentUser->role] ?? $currentUser->role }}</span>
          <form method="post" action="{{ route('logout') }}" class="hidden lg:block">@csrf<button class="btn-ghost">Keluar</button></form>
        </div>
        @endisset
      </div>
      {{-- Menu per divisi di layar kecil: deretan tautan berlabel --}}
      <nav class="flex gap-1 overflow-x-auto px-4 pb-3 lg:hidden" aria-label="Menu per divisi">
        @foreach($divisions as $item)
          <a href="{{ $item['href'] }}"
             class="flex-none rounded-full border px-3 py-1.5 text-xs {{ $myDivision === $item['label'] ? 'border-lime-dim bg-[#141a08] text-lime' : 'border-line text-fog' }}">
            {{ $item['label'] }} · {{ $item['note'] }}
          </a>
        @endforeach
      </nav>
    </header>

    <main class="px-4 py-6 pb-24 sm:px-6 lg:pb-10">
      @if(session('ok'))<p class="panel mb-4 px-4 py-3 text-sm text-lime">{{ session('ok') }}</p>@endif
      @if($errors->any())<p class="panel mb-4 px-4 py-3 text-sm text-red">{{ $errors->first() }}</p>@endif
      @yield('content')
    </main>
  </div>
</div>

{{-- Navigasi bawah mobile: 5 menu berlabel --}}
<nav class="bottom-nav" aria-label="Navigasi utama">
  <a href="{{ route('dashboard') }}" class="{{ $routeName === 'dashboard' ? 'is-active' : '' }}">
    <svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">{!! $icons['beranda'] !!}</svg>Beranda
  </a>
  <a href="{{ route('dashboard') }}#order-baru">
    <svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">{!! $icons['penawaran'] !!}</svg>Penawaran
  </a>
  <a href="{{ route('dashboard') }}#daftar-order" class="{{ $routeName === 'orders.show' ? 'is-active' : '' }}">
    <svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">{!! $icons['detail'] !!}</svg>Detail order
  </a>
  <a href="{{ route('sensors') }}" class="{{ $routeName === 'sensors' ? 'is-active' : '' }}">
    <svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">{!! $icons['katalog'] !!}</svg>Katalog
  </a>
  <form method="post" action="{{ route('logout') }}">@csrf
    <button type="submit">
      <svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">{!! $icons['divisi'] !!}</svg>Ganti divisi
    </button>
  </form>
</nav>
</body>
</html>
