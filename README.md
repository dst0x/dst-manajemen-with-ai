# dst-manajemen-with-ai

Aplikasi manajemen internal Mertani. Sales mencatat order dan spesifikasi,
sistem menyusun penawaran, konfirmasi klien membagi work order ke Firmware
dan Produksi secara paralel, QC gabungan hanya terbuka setelah keduanya
selesai, lalu Pengiriman mencatat jadwal dan serah terima. Permintaan
percepatan diestimasi dari progres terakhir dan diputuskan bersama oleh
atasan Sales dan kepala divisi teknis.

## Jalan

Butuh Node.js 22.5 atau lebih baru. Tidak ada package eksternal.

```bash
npm start
```

Buka http://localhost:3000, buat akun Manajemen pertama dengan PIN sendiri,
lalu buat akun divisi dari menu Pengguna. Data tersimpan di `data.db`
(SQLite). Ganti lokasi dengan `DB_PATH`, port dengan `PORT`.

## Uji

```bash
npm test
```

## Catatan

- Harga dan margin hanya terlihat Sales dan Manajemen, dipotong di server.
- Penawaran tidak bisa dikirim sebelum lampiran komersial diisi.
- Integrasi Drive, WhatsApp/email, platform Mertani, dan keuangan belum
  terhubung karena kredensial API belum tersedia. Statusnya ditampilkan
  apa adanya di menu Integrasi.
- Sensor MEC10, SEN66, dan ASX4130 ditandai belum ada datasheet.

Lisensi Apache 2.0, lihat [LICENSE](LICENSE).
