@extends('layouts.app')
@section('title', $order->code.' — Detail order')
@section('content')
@php
    $statusClass = fn ($status) => match ($status) {
        'Selesai', 'Siap Kirim', 'Disetujui', 'Lulus' => 'is-lime',
        'Menunggu Konfirmasi', 'Menunggu Komponen', 'QC', 'Draft' => 'is-amber',
        'Terkendala', 'Ditolak', 'Gagal' => 'is-red',
        default => '',
    };
    // Tahap pipeline dari status order saat ini.
    $stage = match ($order->status) {
        'Menunggu Konfirmasi' => 1,
        'Terbagi ke Teknis', 'Dalam Produksi' => 3,
        'QC' => 4,
        'Siap Kirim', 'Dalam Pengiriman' => 5,
        'Selesai' => 6,
        default => 1,
    };
    $steps = [
        ['Penawaran', 'Sales'],
        ['Konfirmasi klien', 'Klien'],
        ['Work order', 'Firmware ∥ Produksi'],
        ['QC gabungan', 'Setelah keduanya selesai'],
        ['Pengiriman', 'Pengiriman'],
    ];
    $bothDone = $order->workOrders->count() === 2
        && $order->workOrders->every(fn ($w) => $w->status === 'Selesai');
@endphp

<div class="flex flex-wrap items-center justify-between gap-3">
  <h1 class="text-2xl font-semibold">Detail order {{ $order->code }} · {{ $order->client }}</h1>
  <span class="status {{ $statusClass($order->status) }}">{{ $order->status }}</span>
</div>
<p class="mt-1 text-sm text-fog">{{ $order->family }} · {{ $order->site }} · target {{ $order->target_date?->format('d M Y') ?? '-' }}</p>

{{-- Pipeline alur kerja tanpa kotak kolom --}}
<section class="panel mt-6 px-5 py-4" aria-label="Tahap order">
  <div class="pipeline">
    @foreach($steps as $i => [$label, $note])
      <div class="step {{ $i + 1 < $stage ? 'is-done' : ($i + 1 === $stage ? 'is-now' : '') }}">
        <span class="dot">{{ $i + 1 < $stage ? '✓' : $i + 1 }}</span>
        <span><span class="step-label block">{{ $label }}</span><span class="step-note block">{{ $note }}</span></span>
      </div>
    @endforeach
  </div>
</section>

<section class="card mt-6">
  <h2 class="font-semibold">Spesifikasi</h2>
  <p class="hint mt-0.5">Isi order dari template dan permintaan khusus.</p>
  <p class="mt-3 text-sm text-fog">Template: {{ $order->spec['template'] ?? '-' }}</p>
  <ul class="rowline mt-2 text-sm">
    @foreach($order->spec['components'] ?? [] as $c)
      <li class="flex flex-wrap justify-between gap-2 py-2">
        <span>{{ $c[0] }}</span><span class="text-fog">{{ $c[1] }}</span>
      </li>
    @endforeach
  </ul>
  @if(!empty($order->spec['custom']))<p class="mt-3 text-sm">Khusus: {{ $order->spec['custom'] }}</p>@endif
</section>

<section id="penawaran" class="card mt-6 scroll-mt-6">
  <h2 class="font-semibold">Penawaran klien</h2>
  <p class="hint mt-0.5">Menu Sales: buat versi penawaran, pantau statusnya, lalu konfirmasi klien membagi order ke Firmware dan Produksi.
    Harga dan margin hanya terlihat oleh Sales dan Manajemen, ditegakkan di server.</p>
  <div class="rowline mt-2">
  @foreach($order->quotes as $q)
    <div class="flex flex-wrap items-center gap-3 py-3">
      <span>Versi {{ $q->version }}</span>
      <span class="status {{ $statusClass($q->status) }}">{{ $q->status }}</span>
      @if($seesCommercial)<span class="text-sm text-fog">Harga {{ $q->commercial['price'] ?? '-' }} · margin {{ $q->commercial['margin'] ?? '-' }}</span>@endif
      <form method="post" action="{{ url('/quotes/'.$q->id.'/status') }}" class="ml-auto flex gap-2">@csrf
        <select name="status" class="field w-auto" aria-label="Status penawaran versi {{ $q->version }}">
          @foreach($quoteStatuses as $s)<option @selected($s===$q->status)>{{ $s }}</option>@endforeach
        </select>
        <button class="btn-ghost">Ubah</button>
      </form>
    </div>
  @endforeach
  </div>
  <form method="post" action="{{ url('/orders/'.$order->id.'/quotes') }}" class="mt-4 grid items-end gap-3 sm:grid-cols-4">@csrf
    <div><label class="label" for="price">Harga</label>
      <input id="price" name="price" type="number" class="field" placeholder="Harga"></div>
    <div><label class="label" for="margin">Margin %</label>
      <input id="margin" name="margin" type="number" class="field" placeholder="Margin %"></div>
    <div><label class="label" for="terms">Syarat dan masa berlaku</label>
      <input id="terms" name="terms" class="field" placeholder="Syarat dan masa berlaku"></div>
    <button class="btn">Versi baru</button>
  </form>
  <form method="post" action="{{ url('/orders/'.$order->id.'/confirm') }}" class="mt-4 border-t border-line pt-4">@csrf
    <button class="btn">Konfirmasi klien, bagi ke Firmware + Produksi</button>
  </form>
</section>

<section id="work-order" class="mt-6 grid scroll-mt-6 gap-6 md:grid-cols-2">
@foreach($order->workOrders as $w)
  <form method="post" action="{{ url('/work-orders/'.$w->id) }}" class="card space-y-3">@csrf
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h2 class="font-semibold">Work order {{ ucfirst($w->division) }}</h2>
      <span class="status {{ $statusClass($w->status) }}">{{ $w->status }} · {{ $w->progress }}%</span>
    </div>
    <div class="h-1.5 rounded-full bg-neutral-800"><div class="h-1.5 rounded-full bg-lime" style="width:{{ $w->progress }}%"></div></div>
    <div><label class="label" for="wo-status-{{ $w->id }}">Status</label>
      <select id="wo-status-{{ $w->id }}" name="status" class="field">
        @foreach($workStatuses as $s)<option @selected($s===$w->status)>{{ $s }}</option>@endforeach
      </select></div>
    <div><label class="label" for="wo-progress-{{ $w->id }}">Kemajuan %</label>
      <input id="wo-progress-{{ $w->id }}" name="progress" type="number" min="0" max="100" value="{{ $w->progress }}" class="field"></div>
    <div><label class="label" for="wo-component-{{ $w->id }}">Komponen yang ditunggu</label>
      <input id="wo-component-{{ $w->id }}" name="component" value="{{ $w->component }}" class="field" placeholder="Komponen yang ditunggu">
      <p class="hint mt-1">Wajib diisi beserta estimasi datang bila status Menunggu Komponen.</p></div>
    <div><label class="label" for="wo-eta-{{ $w->id }}">Estimasi komponen datang</label>
      <input id="wo-eta-{{ $w->id }}" name="component_eta" type="date" value="{{ $w->component_eta }}" class="field"></div>
    <div><label class="label" for="wo-note-{{ $w->id }}">Catatan</label>
      <textarea id="wo-note-{{ $w->id }}" name="note" class="field" placeholder="Catatan atau alasan kendala">{{ $w->note }}</textarea></div>
    <button class="btn">Simpan progres</button>
    <p class="text-xs text-faint">Update terakhir {{ $w->updated_at->diffForHumans() }}</p>
  </form>
@endforeach
</section>

<section id="qc" class="card mt-6 scroll-mt-6">
  <h2 class="font-semibold">QC gabungan</h2>
  <p class="hint mt-0.5">
    @if($bothDone)
      Work order Firmware dan Produksi sama-sama selesai, QC gabungan terbuka.
    @else
      QC gabungan masih terkunci: ia baru terbuka setelah work order Firmware dan Produksi sama-sama selesai — bukan salah satu.
    @endif
  </p>
  @foreach($order->qcRecords as $qc)
    <p class="mt-2 text-sm"><span class="status {{ $statusClass($qc->result) }}">{{ $qc->result }}</span>
      <span class="text-fog">{{ $qc->target_division }} · {{ $qc->note }}</span></p>
  @endforeach
  <form method="post" action="{{ url('/orders/'.$order->id.'/qc') }}" class="mt-4 grid items-end gap-3 sm:grid-cols-4">@csrf
    <div><label class="label" for="qc-result">Hasil</label>
      <select id="qc-result" name="result" class="field"><option>Lulus</option><option>Gagal</option></select></div>
    <div><label class="label" for="qc-target">Divisi tujuan bila gagal</label>
      <select id="qc-target" name="target_division" class="field">
        <option value="">Divisi tujuan bila gagal</option>
        <option value="firmware">firmware</option><option value="produksi">produksi</option>
      </select></div>
    <div><label class="label" for="qc-note">Catatan QC</label>
      <input id="qc-note" name="note" class="field" placeholder="Catatan QC"></div>
    <button class="btn">Catat QC</button>
  </form>
</section>

<section id="percepatan" class="card mt-6 scroll-mt-6">
  <h2 class="font-semibold">Percepatan order</h2>
  <p class="hint mt-0.5">Klien minta lebih cepat? Sales mengajukan, sistem mengestimasi bagian paling lambat dan sisa waktunya,
    lalu atasan Sales dan kepala divisi teknis memutuskan bersama. Percepatan sah hanya bila keduanya menyetujui.</p>
  <div class="rowline mt-2">
  @foreach($order->rushRequests as $r)
    <div class="py-3 text-sm">
      <p class="flex flex-wrap items-center gap-3"><span class="font-medium">{{ $r->reason }}</span>
        <span class="status {{ $statusClass($r->status) }}">{{ $r->status }}</span></p>
      <p class="mt-1 text-fog">Bottleneck {{ $r->estimate['bottleneck'] ?? '-' }},
        estimasi {{ $r->estimate['estimated_days'] ?? '-' }} hari,
        sumber {{ $r->estimate['source'] ?? '-' }}{{ !empty($r->estimate['stale_data']) ? ', data lama' : '' }}.
        {{ $r->estimate['note'] ?? '' }}</p>
      <p class="mt-1 flex flex-wrap gap-x-5 gap-y-1">
        <span class="status {{ $r->sales_lead_approved ? 'is-lime' : 'is-amber' }}">Atasan Sales {{ $r->sales_lead_approved ? 'setuju' : 'belum' }}</span>
        <span class="status {{ $r->tech_lead_approved ? 'is-lime' : 'is-amber' }}">Kepala teknis {{ $r->tech_lead_approved ? 'setuju' : 'belum' }}</span>
      </p>
      <form method="post" action="{{ url('/rush/'.$r->id.'/approve') }}" class="mt-2">@csrf
        <button class="btn-ghost">Setujui sebagai {{ $currentUser->role }}</button></form>
    </div>
  @endforeach
  </div>
  <form method="post" action="{{ url('/orders/'.$order->id.'/rush') }}" class="mt-4 grid items-end gap-3 sm:grid-cols-3">@csrf
    <div><label class="label" for="rush-reason">Alasan percepatan</label>
      <input id="rush-reason" name="reason" class="field" placeholder="Alasan percepatan" required></div>
    <div><label class="label" for="rush-date">Klien minta selesai tanggal</label>
      <input id="rush-date" name="requested_date" type="date" class="field"></div>
    <button class="btn">Minta estimasi</button>
  </form>
</section>

<section id="pengiriman" class="card mt-6 scroll-mt-6">
  <h2 class="font-semibold">Pengiriman</h2>
  <p class="hint mt-0.5">Menu Pengiriman: jadwal, serah terima, dokumen, dan garansi.</p>
  @foreach($order->shipments as $s)
    <p class="mt-2 text-sm"><span class="status {{ $statusClass($s->status) }}">{{ $s->status }}</span>
      <span class="text-fog">· jadwal {{ $s->schedule }} · serah terima {{ $s->handover }} · garansi {{ $s->warranty_until }}</span></p>
  @endforeach
  <form method="post" action="{{ url('/orders/'.$order->id.'/shipments') }}" class="mt-4 grid items-end gap-3 sm:grid-cols-3">@csrf
    <div><label class="label" for="ship-schedule">Jadwal kirim</label>
      <input id="ship-schedule" name="schedule" type="date" class="field"></div>
    <div><label class="label" for="ship-handover">Serah terima ke</label>
      <input id="ship-handover" name="handover" class="field" placeholder="Serah terima ke"></div>
    <div><label class="label" for="ship-warranty">Garansi sampai</label>
      <input id="ship-warranty" name="warranty_until" type="date" class="field"></div>
    <div><label class="label" for="ship-document">Dokumen pengiriman</label>
      <input id="ship-document" name="document_note" class="field" placeholder="Dokumen pengiriman"></div>
    <div><label class="label" for="ship-status">Status</label>
      <select id="ship-status" name="status" class="field"><option>Dalam Pengiriman</option><option>Selesai</option></select></div>
    <button class="btn">Catat pengiriman</button>
  </form>
</section>
@endsection
