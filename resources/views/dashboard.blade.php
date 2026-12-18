@extends('layouts.app')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
  <section class="lg:col-span-2 space-y-4">
    <h1 class="text-2xl font-semibold">Order</h1>
    @forelse($orders as $order)
      <a href="{{ route('orders.show',$order) }}" class="card block">
        <div class="flex justify-between"><strong>{{ $order->code }} · {{ $order->client }}</strong>
        <span class="chip">{{ $order->status }}</span></div>
        <p class="mt-1 text-sm text-fog">{{ $order->family }} · {{ $order->site }} · target {{ $order->target_date?->format('d M Y') }}</p>
      </a>
    @empty <p class="card text-fog">Belum ada order.</p> @endforelse

    <form method="post" action="{{ route('orders.store') }}" class="card space-y-3">@csrf
      <h2 class="font-semibold">Order baru</h2>
      <input name="client" class="field" placeholder="Nama klien" required>
      <input name="site" class="field" placeholder="Lokasi pemasangan">
      <select name="template" class="field"><option value="">Tanpa template</option>
        @foreach($templates as $t)<option value="{{ $t['id'] }}">{{ $t['name'] }} — {{ $t['description'] }}</option>@endforeach
      </select>
      <input name="target_date" type="date" class="field">
      <textarea name="custom" class="field" placeholder="Permintaan khusus sensor, komunikasi, payload"></textarea>
      <button class="btn">Buat order</button>
    </form>
  </section>
  <aside class="space-y-6">
    <section class="card"><h2 class="font-semibold">Notifikasi divisi</h2>
      @forelse($notifications as $n)<p class="mt-2 text-sm text-fog">{{ $n->message }}</p>
      @empty<p class="mt-2 text-sm text-fog">Tidak ada notifikasi.</p>@endforelse
    </section>
    @if($currentUser->role==='manajemen')
    <section class="card"><h2 class="font-semibold">Akun divisi</h2>
      @foreach($accounts as $a)<p class="mt-1 text-sm text-fog">{{ $a->name }} · {{ $a->role }}</p>@endforeach
      <form method="post" action="{{ url('/accounts') }}" class="mt-4 space-y-3">@csrf
        <input name="name" class="field" placeholder="Nama" required>
        <input name="pin" class="field" placeholder="PIN" required>
        <select name="role" class="field">@foreach($roles as $r)<option>{{ $r }}</option>@endforeach</select>
        <button class="btn">Buat akun</button>
      </form>
    </section>@endif
    <section class="card"><h2 class="font-semibold">Audit terakhir</h2>
      @foreach($audit as $a)<p class="mt-1 text-sm text-fog">{{ $a->actor }} · {{ $a->action }} · {{ $a->detail }}</p>@endforeach
    </section>
  </aside>
</div>
@endsection
