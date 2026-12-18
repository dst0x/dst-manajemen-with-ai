<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk — Manajemen Internal Mertani</title>
@vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-ink">
<div class="mx-auto flex min-h-screen w-full max-w-md flex-col px-0 sm:justify-center sm:py-10">
  {{-- Header --}}
  <header class="relative overflow-hidden px-6 pb-14 pt-12">
    <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 rounded-full border border-line"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -right-2 top-14 h-24 w-32 rounded-2xl border border-line"></div>
    <div aria-hidden="true" class="pointer-events-none absolute right-16 top-24 h-16 w-16 rounded-xl border border-line"></div>
    <div class="relative">
      <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-lime text-2xl font-bold text-ink">M</div>
      <h1 class="mt-5 text-3xl font-semibold">Masuk ke Akun</h1>
      <p class="mt-2 text-sm text-fog">Masukkan email dan password anda</p>
    </div>
  </header>

  {{-- Sheet --}}
  <main class="relative -mt-8 flex-1 rounded-t-[2rem] border border-line bg-card px-6 pb-8 pt-7 sm:flex-none sm:rounded-[2rem]">
    <div class="grid grid-cols-2 rounded-full border border-line bg-ink p-1" role="tablist">
      <button type="button" id="tab-masuk" class="rounded-full bg-lime py-2.5 text-sm font-semibold text-ink">Masuk</button>
      <button type="button" id="tab-daftar" class="rounded-full py-2.5 text-sm font-medium text-fog">Daftar</button>
    </div>

    @if($errors->any())
      <p class="mt-5 rounded-xl border border-red-900 bg-red-950/40 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</p>
    @endif

    <form id="form-masuk" method="post" action="{{ route('login') }}" class="mt-6 space-y-5">@csrf
      <div>
        <label for="role" class="text-xs font-semibold tracking-widest text-fog">DIVISI</label>
        <select id="role" name="role" class="field mt-2">
          <option value="">Pilih divisi</option>
          <option value="sales" @selected(old('role') === 'sales')>Sales</option>
          <option value="firmware" @selected(old('role') === 'firmware')>Firmware</option>
          <option value="produksi" @selected(old('role') === 'produksi')>Produksi</option>
          <option value="pengiriman" @selected(old('role') === 'pengiriman')>Pengiriman</option>
          <option value="atasan_sales" @selected(old('role') === 'atasan_sales')>Atasan Sales</option>
          <option value="kepala_teknis" @selected(old('role') === 'kepala_teknis')>Kepala Divisi Teknis</option>
          <option value="manajemen" @selected(old('role') === 'manajemen')>Manajemen</option>
        </select>
      </div>
      <div>
        <label for="email" class="text-xs font-semibold tracking-widest text-fog">EMAIL</label>
        <div class="relative mt-2">
          <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-fog" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
          <input id="email" name="email" value="{{ old('email') }}" class="field pl-11" placeholder="Email anda" autocomplete="username" required>
        </div>
      </div>
      <div>
        <label for="pin" class="text-xs font-semibold tracking-widest text-fog">PASSWORD</label>
        <div class="relative mt-2">
          <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-fog" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
          <input id="pin" name="pin" type="password" inputmode="numeric" class="field px-11" placeholder="Password anda" autocomplete="current-password" required>
          <button type="button" id="toggle-pin" aria-label="Tampilkan password" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-fog">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>
      <label class="flex cursor-pointer items-center gap-3 text-sm">
        <input id="remember" type="checkbox" class="h-5 w-5 rounded accent-[#a6e22e]">
        Ingat Saya
      </label>
      <button id="btn-masuk" class="w-full rounded-2xl bg-[#2a2a2a] py-3.5 font-semibold text-fog transition">Masuk</button>
      <p class="text-sm text-fog">Lupa kata sandi?
        <button type="button" id="link-ganti" class="font-semibold text-lime">Ganti kata sandi</button>
      </p>
      <p id="note-ganti" class="hidden rounded-xl border border-line bg-ink px-4 py-3 text-sm text-fog">
        PIN direset oleh Manajemen dari menu akun divisi. Hubungi Manajemen bila lupa PIN.
      </p>
      @if($needsSetup)
        <p class="text-sm text-fog">Belum ada akun?
          <a href="{{ route('setup') }}" class="font-semibold text-lime">Setup akun Manajemen pertama</a>
        </p>
      @endif
    </form>

    <div id="panel-daftar" class="mt-6 hidden space-y-4">
      @if($needsSetup)
        <p class="text-sm leading-relaxed text-fog">Akun pertama adalah akun Manajemen. Setelah itu Manajemen yang membuat akun tiap divisi.</p>
        <a href="{{ route('setup') }}" class="btn block text-center">Setup akun Manajemen pertama</a>
      @else
        <p class="text-sm leading-relaxed text-fog">Akun divisi dibuat oleh Manajemen, jadi pendaftaran mandiri tidak dibuka. Minta akun ke Manajemen, lalu masuk dengan email dan PIN yang diberikan.</p>
      @endif
    </div>

    <footer class="mt-10 flex items-center justify-between text-xs text-fog">
      <span>&copy; Merapi Tani Instrumen 2026</span>
      <span>V1.0.0</span>
    </footer>
  </main>
</div>

<script>
const tabMasuk = document.getElementById('tab-masuk');
const tabDaftar = document.getElementById('tab-daftar');
const formMasuk = document.getElementById('form-masuk');
const panelDaftar = document.getElementById('panel-daftar');
function showTab(daftar) {
  formMasuk.classList.toggle('hidden', daftar);
  panelDaftar.classList.toggle('hidden', !daftar);
  tabMasuk.className = 'rounded-full py-2.5 text-sm ' + (daftar ? 'font-medium text-fog' : 'bg-lime font-semibold text-ink');
  tabDaftar.className = 'rounded-full py-2.5 text-sm ' + (daftar ? 'bg-lime font-semibold text-ink' : 'font-medium text-fog');
}
tabMasuk.addEventListener('click', () => showTab(false));
tabDaftar.addEventListener('click', () => showTab(true));

const pin = document.getElementById('pin');
document.getElementById('toggle-pin').addEventListener('click', () => {
  pin.type = pin.type === 'password' ? 'text' : 'password';
});
document.getElementById('link-ganti').addEventListener('click', () => {
  document.getElementById('note-ganti').classList.toggle('hidden');
});

// Tombol menyala lime saat email dan PIN terisi.
const email = document.getElementById('email');
const btn = document.getElementById('btn-masuk');
function refreshButton() {
  const ready = email.value.trim() !== '' && pin.value !== '';
  btn.className = 'w-full rounded-2xl py-3.5 font-semibold transition ' +
    (ready ? 'bg-lime text-ink' : 'bg-[#2a2a2a] text-fog');
}
email.addEventListener('input', refreshButton);
pin.addEventListener('input', refreshButton);

// Ingat Saya menyimpan email dan divisi di perangkat ini saja.
const remember = document.getElementById('remember');
const role = document.getElementById('role');
const saved = JSON.parse(localStorage.getItem('mertani-login') || 'null');
if (saved) {
  email.value = saved.email || '';
  role.value = saved.role || '';
  remember.checked = true;
  refreshButton();
}
formMasuk.addEventListener('submit', () => {
  if (remember.checked) {
    localStorage.setItem('mertani-login', JSON.stringify({ email: email.value.trim(), role: role.value }));
  } else {
    localStorage.removeItem('mertani-login');
  }
});
</script>
</body>
</html>
