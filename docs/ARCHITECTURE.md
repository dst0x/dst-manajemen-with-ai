# Arsitektur

Laravel memegang aplikasi utama: auth divisi dengan PIN, order,
penawaran, work order, QC, pengiriman, audit, notifikasi, master sensor.
Aturan bisnis ada di `app/Domain/Operations.php`, controller hanya
menerima input dan meneruskannya. Tampilan Blade + Tailwind CSS, palet
hitam `#0B0B0B`, kartu `#161616`, aksen lime `#A6E22E`.

Service Rust di `services/rush-estimator` hanya menghitung estimasi
percepatan: divisi paling lambat sebagai bottleneck, sisa hari, dan
label data lama bila progres lebih tua dari sehari. Laravel memanggil
`POST /estimate` dengan timeout 2 detik. Bila service mati, Laravel
memakai hitungan lokal dan menandainya `fallback-lokal` di data dan UI.

Database SQLite untuk pengembangan, migrasi di `database/migrations`.
Harga dan margin dipotong di server, hanya Sales dan Manajemen.

Keputusan percepatan tetap manusia: atasan Sales dan kepala divisi
teknis harus sama-sama menyetujui.
