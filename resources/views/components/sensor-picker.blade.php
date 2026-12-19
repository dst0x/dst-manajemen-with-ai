@props(['name' => 'sensor', 'label' => 'Sensor tambahan dari master sensor'])
{{-- Dropdown kombinasi Cari Langsung + Berkelompok:
     kolom cari di atas, daftar berkelompok per kategori dengan judul + jumlah,
     penanda terpilih jelas, mengetik menyaring dan menyembunyikan kelompok kosong.
     Nama sensor cukup tipenya saja (MEC10, DPH790, ...). --}}
@php $groups = \App\Data\Catalog::sensorGroups(); @endphp
<div>
  <label class="label" for="{{ $name }}-cari">{{ $label }}</label>
  <div class="combo" data-combo data-selected-label="">
    <input type="hidden" name="{{ $name }}" value="{{ old($name) }}" data-combo-value>
    <div class="combo-box">
      <svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.8-3.8"/></svg>
      <input id="{{ $name }}-cari" type="text" data-combo-input autocomplete="off"
             role="combobox" aria-expanded="false" aria-label="{{ $label }}"
             placeholder="Cari sensor… mis. MEC10, DPH790, level">
      <svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </div>
    <div class="combo-panel" data-combo-panel hidden role="listbox" aria-label="Daftar sensor per kategori">
      <div data-combo-group>
        <button type="button" class="combo-item" data-combo-item data-value="" data-label=""
                data-search="tanpa sensor tambahan kosong" aria-selected="false">
          <span><span class="combo-type">Tanpa sensor tambahan</span><br>
          <span class="combo-meta">Spesifikasi hanya dari template</span></span>
          <svg class="combo-check" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
        </button>
      </div>
      @foreach($groups as $category => $sensors)
      <div data-combo-group>
        <p class="combo-group-title"><span>{{ $category }}</span><span data-combo-count>{{ count($sensors) }}</span></p>
        @foreach($sensors as $sensor)
        <button type="button" class="combo-item" data-combo-item
                data-value="{{ $sensor['name'] }}" data-label="{{ $sensor['type'] }}"
                data-search="{{ \Illuminate\Support\Str::lower($sensor['type'].' '.$sensor['name'].' '.$sensor['category'].' '.$sensor['sku'].' '.$sensor['note']) }}"
                aria-selected="false">
          <span class="min-w-0">
            <span class="combo-type">{{ $sensor['type'] }}</span>
            <span class="combo-meta">· {{ $sensor['name'] }}@if($sensor['sku']) · {{ $sensor['sku'] }}@endif</span><br>
            <span class="combo-meta">{{ $sensor['note'] }}</span>
          </span>
          @if($sensor['no_datasheet'])<span class="status is-amber ml-auto flex-none text-xs">Belum ada datasheet</span>@endif
          <svg class="combo-check" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
        </button>
        @endforeach
      </div>
      @endforeach
      <p class="combo-empty" data-combo-empty hidden>Tidak ada sensor yang cocok. Coba kata lain, mis. tipe atau kategorinya.</p>
    </div>
  </div>
  <p class="hint mt-1.5">Ketik untuk menyaring; daftar berkelompok per kategori. Sensor terpilih masuk ke spesifikasi order.</p>
</div>
