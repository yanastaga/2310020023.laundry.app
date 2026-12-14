# Pertemuan 4 — Produksi dan Status Item

## Yang selesai

- Tabel `item_status_histories` mencatat status awal, status tujuan, catatan, pengguna, dan waktu perubahan.
- `service_categories.production_stages` menyimpan tahapan produksi tiap kategori sebagai JSON.
- Owner dapat memilih tahapan kategori dari form master kategori; tahap Diterima, QC, dan Siap diambil wajib disertakan.
- `ItemStatusService` menjadi jalur perubahan status, memvalidasi perpindahan satu tahap, mencatat histori, dan menyelaraskan status order dalam transaksi.
- Papan produksi mengelompokkan item aktif berdasarkan tahap dan membatasi data ke cabang aktif.
- Detail produksi menampilkan progres dan riwayat per item serta aksi maju dan mundur.
- Regress mewajibkan catatan alasan.
- Order otomatis menjadi `in_process` ketika ada item belum siap dan `ready` setelah semua item ready.
- Handover hanya tersedia ketika semua item ready dan mengubah order menjadi `completed`.
- Detail order menampilkan progres produksi tanpa aksi perubahan status.
- Feature test mencakup transisi, histori, tahapan kategori, status order, handover, tampilan, dan batas cabang.

## Aturan utama

- Item hanya boleh maju atau mundur satu tahap pada daftar tahap kategori layanannya.
- Perubahan status item harus melalui `ItemStatusService`.
- Order `completed` dan `cancelled` tidak berubah saat status item direkonsiliasi.
- Akses detail produksi diperiksa terhadap cabang yang boleh diakses pengguna.
- Handover pada pertemuan ini hanya memeriksa semua item sudah ready. Verifikasi pembayaran dikerjakan pada Pertemuan 5.

## Verifikasi

- `php artisan route:list --path=production`
- `php artisan test --compact tests/Feature/ProductionWorkflowTest.php`

## Berikutnya

- Pembayaran tunai, transfer, dan QRIS.
- DP, pelunasan, status pembayaran, serta sesi kas.
