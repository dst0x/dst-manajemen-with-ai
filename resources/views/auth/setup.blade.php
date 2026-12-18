@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-sm card mt-16">
  <p class="text-sm text-lime">Mertani</p>
  <h1 class="mt-1 text-2xl font-semibold">Buat akun Manajemen</h1>
  <form method="post" action="{{ route('setup') }}" class="mt-6 space-y-4">@csrf
    <input name="name" class="field" placeholder="Nama" required>
    <input name="pin" type="password" inputmode="numeric" class="field" placeholder="PIN" required>
    <button class="btn w-full">Buat akun</button>
  </form>
</div>
@endsection
