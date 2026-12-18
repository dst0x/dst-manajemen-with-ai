@extends('layouts.app')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
  <h1 class="text-2xl font-semibold">{{ $order->code }} · {{ $order->client }}</h1>
  <span class="chip">{{ $order->status }}</span>
</div>
<p class="mt-1 text-fog">{{ $order->family }} · {{ $order->site }} · target {{ $order->target_date?->format('d M Y') }}</p>

<section class="card mt-6"><h2 class="font-semibold">Spesifikasi</h2>
  <p class="mt-2 text-sm text-fog">Template: {{ $order->spec['template'] ?? '-' }}</p>
  <ul class="mt-2 space-y-1 text-sm">
  @foreach($order->spec['components'] ?? [] as $c)<li>{{ $c[0] }} <span class="text-fog">{{ $c[1] }}</span></li>@endforeach
  </ul>
  @if(!empty($order->spec['custom']))<p class="mt-2 text-sm">Khusus: {{ $order->spec['custom'] }}</p>@endif
</section>

<section class="card mt-6"><h2 class="font-semibold">Penawaran</h2>
  @foreach($order->quotes as $q)
    <div class="mt-3 flex flex-wrap items-center gap-3">
      <span>Versi {{ $q->version }}</span><span class="chip">{{ $q->status }}</span>
      @if($seesCommercial)<span class="text-sm text-fog">Harga {{ $q->commercial['price'] ?? '-' }} · margin {{ $q->commercial['margin'] ?? '-' }}</span>@endif
      <form method="post" action="{{ url('/quotes/'.$q->id.'/status') }}" class="flex gap-2">@csrf
        <select name="status" class="field">@foreach($quoteStatuses as $s)<option @selected($s===$q->status)>{{ $s }}</option>@endforeach</select>
        <button class="btn-ghost">Ubah</button></form>
    </div>
  @endforeach
  <form method="post" action="{{ url('/orders/'.$order->id.'/quotes') }}" class="mt-4 grid gap-3 sm:grid-cols-4">@csrf
    <input name="price" type="number" class="field" placeholder="Harga">
    <input name="margin" type="number" class="field" placeholder="Margin %">
    <input name="terms" class="field" placeholder="Syarat dan masa berlaku">
    <button class="btn">Versi baru</button>
  </form>
  <form method="post" action="{{ url('/orders/'.$order->id.'/confirm') }}" class="mt-4">@csrf
    <button class="btn">Konfirmasi klien, bagi ke Firmware + Produksi</button></form>
</section>

<section class="mt-6 grid gap-6 md:grid-cols-2">
@foreach($order->workOrders as $w)
  <form method="post" action="{{ url('/work-orders/'.$w->id) }}" class="card space-y-3">@csrf
    <div class="flex justify-between"><h2 class="font-semibold capitalize">{{ $w->division }}</h2>
    <span class="chip">{{ $w->status }} · {{ $w->progress }}%</span></div>
    <div class="h-2 rounded-full bg-neutral-800"><div class="h-2 rounded-full bg-lime" style="width:{{ $w->progress }}%"></div></div>
    <select name="status" class="field">@foreach($workStatuses as $s)<option @selected($s===$w->status)>{{ $s }}</option>@endforeach</select>
    <input name="progress" type="number" min="0" max="100" value="{{ $w->progress }}" class="field">
    <input name="component" value="{{ $w->component }}" class="field" placeholder="Komponen yang ditunggu">
    <input name="component_eta" type="date" value="{{ $w->component_eta }}" class="field">
    <textarea name="note" class="field" placeholder="Catatan atau alasan kendala">{{ $w->note }}</textarea>
    <button class="btn">Simpan progres</button>
    <p class="text-xs text-fog">Update terakhir {{ $w->updated_at->diffForHumans() }}</p>
  </form>
@endforeach
</section>

<section class="card mt-6"><h2 class="font-semibold">QC gabungan</h2>
  @foreach($order->qcRecords as $qc)<p class="mt-2 text-sm text-fog">{{ $qc->result }} {{ $qc->target_division }} · {{ $qc->note }}</p>@endforeach
  <form method="post" action="{{ url('/orders/'.$order->id.'/qc') }}" class="mt-4 grid gap-3 sm:grid-cols-4">@csrf
    <select name="result" class="field"><option>Lulus</option><option>Gagal</option></select>
    <select name="target_division" class="field"><option value="">Divisi tujuan bila gagal</option>
      <option value="firmware">firmware</option><option value="produksi">produksi</option></select>
    <input name="note" class="field" placeholder="Catatan QC">
    <button class="btn">Catat QC</button>
  </form>
</section>

<section class="card mt-6"><h2 class="font-semibold">Percepatan</h2>
  @foreach($order->rushRequests as $r)
    <div class="mt-3 text-sm">
      <p>{{ $r->reason }} · <span class="chip">{{ $r->status }}</span></p>
      <p class="text-fog">Bottleneck {{ $r->estimate['bottleneck'] ?? '-' }},
        estimasi {{ $r->estimate['estimated_days'] ?? '-' }} hari,
        sumber {{ $r->estimate['source'] ?? '-' }}{{ !empty($r->estimate['stale_data']) ? ', data lama' : '' }}.
        {{ $r->estimate['note'] ?? '' }}</p>
      <p class="text-fog">Atasan Sales {{ $r->sales_lead_approved ? 'setuju' : 'belum' }} ·
        Kepala teknis {{ $r->tech_lead_approved ? 'setuju' : 'belum' }}</p>
      <form method="post" action="{{ url('/rush/'.$r->id.'/approve') }}" class="mt-2">@csrf
        <button class="btn-ghost">Setujui sebagai {{ $currentUser->role }}</button></form>
    </div>
  @endforeach
  <form method="post" action="{{ url('/orders/'.$order->id.'/rush') }}" class="mt-4 grid gap-3 sm:grid-cols-3">@csrf
    <input name="reason" class="field" placeholder="Alasan percepatan" required>
    <input name="requested_date" type="date" class="field">
    <button class="btn">Minta estimasi</button>
  </form>
</section>

<section class="card mt-6"><h2 class="font-semibold">Pengiriman</h2>
  @foreach($order->shipments as $s)<p class="mt-2 text-sm text-fog">{{ $s->status }} · jadwal {{ $s->schedule }} · serah terima {{ $s->handover }} · garansi {{ $s->warranty_until }}</p>@endforeach
  <form method="post" action="{{ url('/orders/'.$order->id.'/shipments') }}" class="mt-4 grid gap-3 sm:grid-cols-3">@csrf
    <input name="schedule" type="date" class="field">
    <input name="handover" class="field" placeholder="Serah terima ke">
    <input name="warranty_until" type="date" class="field">
    <input name="document_note" class="field" placeholder="Dokumen pengiriman">
    <select name="status" class="field"><option>Dalam Pengiriman</option><option>Selesai</option></select>
    <button class="btn">Catat pengiriman</button>
  </form>
</section>
@endsection
