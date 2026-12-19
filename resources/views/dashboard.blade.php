@extends('layouts.app')
@section('title','Beranda order — Manajemen Internal Mertani')
@section('content')
@php
    $statusClass = fn ($status) => match ($status) {
        'Selesai', 'Siap Kirim' => 'is-lime',
        'Menunggu Konfirmasi', 'QC' => 'is-amber',
        default => '',
    };
    $countStatus = fn (array $statuses) => $orders->whereIn('status', $statuses)->count();
    $stats = [
        [$orders->where('status', '!=', 'Selesai')->count(), 'Order aktif'],
        [$countStatus(['Menunggu Konfirmasi']), 'Menunggu konfirmasi klien'],
        [$countStatus(['Terbagi ke Teknis', 'Dalam Produksi']), 'Work order Firmware + Produksi'],
        [$countStatus(['QC']), 'Menunggu QC gabungan'],
        [$countStatus(['Siap Kirim', 'Dalam Pengiriman']), 'Siap kirim / dalam pengiriman'],
    ];
    $steps = [
        ['Penawaran', 'Sales buat untuk klien'],
        ['Konfirmasi', 'Klien menyetujui'],
        ['Work order', 'Firmware ∥ Produksi'],
        ['QC gabungan', 'Setelah keduanya selesai'],
        ['Pengiriman', 'Serah terima ke klien'],
    ];
@endphp

<div class="flex flex-wrap items-end justify-between gap-3">
  <div>
    <h1 class="text-2xl font-semibold">Beranda order</h1>
    <p class="mt-1 text-sm text-fog">Penawaran → Konfirmasi → Work order → QC gabungan → Pengiriman</p>
  </div>
  <a href="#order-baru" class="btn">
    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
    Buat penawaran baru
  </a>
</div>

{{-- Statistik satu panel bergaris rambut --}}
<section class="panel stats mt-6 md:grid-cols-5" aria-label="Ringkasan order">
  @foreach($stats as [$num, $label])
    <div><p class="stat-num">{{ $num }}</p><p class="stat-label">{{ $label }}</p></div>
  @endforeach
</section>

{{-- Pipeline tanpa kotak kolom --}}
<section class="panel mt-4 px-5 py-4" aria-label="Alur kerja order">
  <div class="pipeline">
    @foreach($steps as $i => [$label, $note])
      <div class="step">
        <span class="dot">{{ $i + 1 }}</span>
        <span><span class="step-label block">{{ $label }}</span><span class="step-note block">{{ $note }}</span></span>
      </div>
    @endforeach
  </div>
</section>

<div class="mt-6 grid gap-6 xl:grid-cols-3">
  <div class="space-y-6 xl:col-span-2">
    <section id="daftar-order" class="scroll-mt-6">
      <h2 class="font-semibold">Daftar order</h2>
      <p class="hint mt-0.5">Klik order untuk membuka detail, work order, QC, percepatan, dan pengirimannya.</p>
      <div class="panel rowline mt-3">
        @forelse($orders as $order)
          <a href="{{ route('orders.show',$order) }}" class="flex flex-wrap items-center justify-between gap-2 px-5 py-4 hover:bg-card">
            <span class="min-w-0">
              <span class="block font-medium">{{ $order->code }} · {{ $order->client }}</span>
              <span class="mt-0.5 block text-sm text-fog">{{ $order->family }} · {{ $order->site }} · target {{ $order->target_date?->format('d M Y') ?? '-' }}</span>
            </span>
            <span class="status {{ $statusClass($order->status) }}">{{ $order->status }}</span>
          </a>
        @empty
          <p class="px-5 py-4 text-sm text-fog">Belum ada order. Buat order pertama dari form di bawah.</p>
        @endforelse
      </div>
    </section>

    <form id="order-baru" method="post" action="{{ route('orders.store') }}" class="card scroll-mt-6 space-y-4">@csrf
      <div>
        <h2 class="font-semibold">Order baru untuk penawaran klien</h2>
        <p class="hint mt-0.5">Template mengisi spesifikasi awal; harga dan margin diisi Sales di penawaran, hanya terlihat Sales dan Manajemen.</p>
      </div>
      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label class="label" for="client">Nama klien</label>
          <input id="client" name="client" class="field" placeholder="Nama klien" required>
        </div>
        <div>
          <label class="label" for="site">Lokasi pemasangan</label>
          <input id="site" name="site" class="field" placeholder="Lokasi pemasangan">
        </div>
        <div>
          <label class="label" for="template">Template produk</label>
          <select id="template" name="template" class="field">
            <option value="">Tanpa template</option>
            @foreach($templates as $t)<option value="{{ $t['id'] }}">{{ $t['name'] }} — {{ $t['description'] }}</option>@endforeach
          </select>
        </div>
        <div>
          <label class="label" for="target_date">Target selesai</label>
          <input id="target_date" name="target_date" type="date" class="field">
        </div>
      </div>
      <x-sensor-picker />
      <div>
        <label class="label" for="custom">Permintaan khusus</label>
        <textarea id="custom" name="custom" class="field" placeholder="Permintaan khusus sensor, komunikasi, payload"></textarea>
      </div>
      <button class="btn">Buat order</button>
    </form>
  </div>

  <aside class="space-y-6">
    <section class="panel">
      <div class="border-b border-line px-5 py-4">
        <h2 class="font-semibold">Notifikasi divisi</h2>
        <p class="hint mt-0.5">Tugas dan kabar untuk divisimu.</p>
      </div>
      <div class="rowline">
        @forelse($notifications as $n)
          <p class="px-5 py-3 text-sm text-fog">{{ $n->message }}</p>
        @empty
          <p class="px-5 py-3 text-sm text-fog">Tidak ada notifikasi.</p>
        @endforelse
      </div>
    </section>

    @if($currentUser->role==='manajemen')
    <section class="card">
      <h2 class="font-semibold">Akun divisi</h2>
      <p class="hint mt-0.5">Manajemen membuat akun untuk tiap divisi.</p>
      <div class="rowline mt-3">
        @foreach($accounts as $a)
          <p class="flex justify-between py-2 text-sm"><span>{{ $a->name }}</span><span class="text-fog">{{ $a->role }}</span></p>
        @endforeach
      </div>
      <form method="post" action="{{ url('/accounts') }}" class="mt-4 space-y-3">@csrf
        <div><label class="label" for="account-name">Nama</label>
          <input id="account-name" name="name" class="field" placeholder="Nama" required></div>
        <div><label class="label" for="account-pin">PIN</label>
          <input id="account-pin" name="pin" class="field" placeholder="PIN" required></div>
        <div><label class="label" for="account-role">Divisi</label>
          <select id="account-role" name="role" class="field">@foreach($roles as $r)<option>{{ $r }}</option>@endforeach</select></div>
        <button class="btn">Buat akun</button>
      </form>
    </section>
    @endif

    <section class="panel">
      <div class="border-b border-line px-5 py-4">
        <h2 class="font-semibold">Audit terakhir</h2>
        <p class="hint mt-0.5">Siapa mengubah apa, terakhir dulu.</p>
      </div>
      <div class="rowline">
        @forelse($audit as $a)
          <p class="px-5 py-2.5 text-sm text-fog">{{ $a->actor }} · {{ $a->action }} · {{ $a->detail }}</p>
        @empty
          <p class="px-5 py-3 text-sm text-fog">Belum ada aktivitas tercatat.</p>
        @endforelse
      </div>
    </section>
  </aside>
</div>
@endsection
