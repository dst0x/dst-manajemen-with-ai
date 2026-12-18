# Arsitektur

```text
src/
  server/
    index.js     HTTP, routing API, file statis klien
    services.js  aturan order, penawaran, work order, QC, pengiriman, percepatan
    auth.js      PIN (PBKDF2) dan token sesi
    db.js        skema SQLite
  client/
    index.html
    styles.css   palet hijau-hitam
    js/api.js    panggilan API
    js/app.js    tampilan per menu
  data/
    catalog.js   template produk, master sensor, status integrasi
test/
  flow.test.js   alur utama dari setup sampai pengiriman
```

Server memakai pustaka standar Node.js dan `node:sqlite`, jadi tidak ada
dependensi yang perlu dipasang. Aturan bisnis ada di `services.js` agar
bisa diuji tanpa HTTP. Harga dan margin dipotong di server sebelum
respons dikirim ke peran selain Sales dan Manajemen.

Status order: Menunggu Konfirmasi, Terbagi ke Teknis, Dalam Produksi, QC,
Siap Kirim, Dalam Pengiriman, Selesai. QC hanya menerima hasil bila work
order Firmware dan Produksi sama-sama Selesai.
