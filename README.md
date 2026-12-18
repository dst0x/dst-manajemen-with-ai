# dst-manajemen-with-ai

Aplikasi manajemen internal Mertani: order Sales, penawaran, work order
Firmware dan Produksi, QC gabungan, pengiriman, dan percepatan dengan
estimasi dari service Rust.

Stack: Laravel, Blade + Tailwind CSS, SQLite untuk pengembangan, dan
service Rust `services/rush-estimator` untuk estimasi percepatan.

## Jalan lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Service estimasi, di terminal lain:

```bash
cd services/rush-estimator
cargo run --release
```

Tanpa service Rust aplikasi tetap jalan, estimasi memakai hitungan lokal
dan dilabeli `fallback-lokal`.

Buka aplikasi, buat akun Manajemen pertama dengan PIN sendiri, lalu buat
akun divisi dari dashboard.

## Alur

Sales membuat order dan penawaran berversi. Harga dan margin hanya
terlihat Sales dan Manajemen. Penawaran disetujui klien, order terbagi
paralel ke Firmware dan Produksi. QC gabungan hanya terbuka setelah
keduanya selesai. Lulus QC masuk pengiriman. Percepatan diestimasi
service Rust dari progres terakhir dan hanya disetujui bersama atasan
Sales dan kepala divisi teknis.

Master sensor berisi 17 sensor prioritas. Integrasi Drive,
WhatsApp/email, platform Mertani, dan keuangan belum terhubung.

## Lisensi

Copyright 2026 Dani Setiyono. Dilisensikan di bawah
[Apache License 2.0](LICENSE).
