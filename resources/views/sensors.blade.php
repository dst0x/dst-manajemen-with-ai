@extends('layouts.app')
@section('title','Katalog sensor — Manajemen Internal Mertani')
@section('content')
@php $groups = $sensors->groupBy('category'); @endphp

<h1 class="text-2xl font-semibold">Katalog sensor</h1>
<p class="mt-1 max-w-2xl text-sm text-fog">
  {{ $sensors->count() }} sensor prioritas dari katalog Drive 450 file, berkelompok per kategori.
  MEC10, SEN66, dan ASX4130 belum ada datasheet — ditampilkan apa adanya, tidak diisi karangan.
</p>

<div class="combo-box mt-5 max-w-md">
  <svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.8-3.8"/></svg>
  <input type="text" data-catalog-search autocomplete="off" aria-label="Cari sensor"
         placeholder="Cari sensor… mis. MEC10, DPH790, level">
</div>

<div class="mt-6 space-y-6">
@foreach($groups as $category => $items)
  <section data-catalog-group>
    <h2 class="flex items-baseline gap-2 font-semibold">{{ $category }}
      <span class="text-xs font-normal text-faint"><span data-catalog-count>{{ $items->count() }}</span> sensor</span>
    </h2>
    <div class="panel rowline mt-3">
      @foreach($items as $s)
        @php $noDatasheet = str_contains($s->note ?? '', 'Belum ada datasheet'); @endphp
        <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5" data-catalog-item
             data-search="{{ \Illuminate\Support\Str::lower(\App\Data\Catalog::typeName($s->name).' '.$s->name.' '.$s->category.' '.$s->sku.' '.$s->note) }}">
          <span class="min-w-0">
            <span class="font-semibold">{{ \App\Data\Catalog::typeName($s->name) }}</span>
            <span class="text-sm text-fog">· {{ $s->name }}@if($s->sku) · {{ $s->sku }}@endif</span>
            <span class="mt-0.5 block text-sm text-fog">{{ $s->note }}</span>
          </span>
          @if($noDatasheet)
            <span class="status is-amber">Belum ada datasheet</span>
          @else
            <span class="status">{{ $s->category }}</span>
          @endif
        </div>
      @endforeach
    </div>
  </section>
@endforeach
<p class="panel px-5 py-4 text-sm text-fog" data-catalog-empty hidden>Tidak ada sensor yang cocok. Coba kata lain, mis. tipe atau kategorinya.</p>
</div>

<section class="panel mt-8">
  <div class="border-b border-line px-5 py-4">
    <h2 class="font-semibold">Integrasi</h2>
    <p class="hint mt-0.5">Status apa adanya; yang belum terhubung memang belum terhubung.</p>
  </div>
  <div class="rowline">
    @foreach($integrations as $i)
      <p class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm">
        <span>Tahap {{ $i[1] }} · {{ $i[0] }}</span>
        <span class="status {{ $i[2] ? 'is-lime' : 'is-amber' }}">{{ $i[2] ? 'terhubung' : 'belum terhubung' }}</span>
      </p>
    @endforeach
  </div>
</section>
@endsection
