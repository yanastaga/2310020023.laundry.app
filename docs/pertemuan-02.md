# Pertemuan 2 — Master data

Implementasi menyiapkan kategori layanan, layanan, harga per cabang dengan rentang waktu, metode pembayaran, dan pelanggan. Harga disimpan sebagai bilangan rupiah; nilai cabang yang sedang berlaku mengalahkan harga dasar layanan. Rentang harga untuk layanan dan cabang yang sama ditolak jika bertumpang tindih.

## Menjalankan di Laragon

1. Nyalakan Apache dan MySQL dari Laragon.
2. Dari folder proyek, jalankan `php artisan migrate` untuk menerapkan penyesuaian skema tanpa menghapus data.
3. Jalankan `php artisan db:seed` untuk mengisi data demo (hanya cabang dan pengguna demo pada environment `local` atau `testing`).
4. Jalankan `npm run build` atau `npm run dev` agar aset halaman tersedia.
5. Jalankan `php artisan test --compact tests/Feature/PricingServiceTest.php`.

Seeder membuat 4 kategori, 9 layanan, 2 harga cabang Samarinda, 5 metode pembayaran, dan 5 pelanggan. Seeder bisa dijalankan ulang tanpa menggandakan data.

## Pemeriksaan manual

- Masuk sebagai owner atau admin cabang. Buka kategori layanan, layanan, harga cabang, metode pembayaran, dan pelanggan. Tambah, ubah, cari/filter, lalu hapus data percobaan.
- Untuk harga cabang yang sama, simpan rentang baru yang bertumpang tindih. Aplikasi harus menolak penyimpanan dan menampilkan pesan validasi. Rentang yang tidak bertumpang tindih dapat disimpan.
- Masuk sebagai kasir cabang BJM. `/customers` dapat dibuka, dibuat, dicari, dan diubah. `/service-categories` harus mengembalikan 403. Permintaan POST ke `/payment-methods` juga harus mengembalikan 403.
- Pastikan pilihan cabang di menu hanya menampilkan cabang yang dapat diakses pengguna.

## Catatan ruang lingkup

Persyaratan setelah bagian Pertemuan 2 pada halaman terakhir modul adalah tugas Pertemuan 3. Bagian tersebut tidak dimasukkan ke pekerjaan ini agar data dan fitur tetap sesuai checklist Pertemuan 2.
