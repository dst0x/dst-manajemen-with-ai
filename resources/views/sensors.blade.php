@extends('layouts.app')
@section('content')
<h1 class="text-2xl font-semibold">Master Sensor</h1>
<p class="mt-1 text-fog">17 sensor prioritas dari katalog Drive 450 file. MEC10, SEN66, dan ASX4130 belum ada datasheet.</p>
<div class="mt-6 grid gap-4 md:grid-cols-2">
@foreach($sensors as $s)
  <div class="card"><div class="flex justify-between"><strong>{{ $s->name }}</strong><span class="chip">{{ $s->category }}</span></div>
  <p class="mt-1 text-sm text-fog">{{ $s->sku }} · {{ $s->note }}</p></div>
@endforeach
</div>
<section class="card mt-6"><h2 class="font-semibold">Integrasi</h2>
@foreach($integrations as $i)<p class="mt-2 text-sm text-fog">Tahap {{ $i[1] }} · {{ $i[0] }} · {{ $i[2] ? 'terhubung' : 'belum terhubung' }}</p>@endforeach
</section>
@endsection
