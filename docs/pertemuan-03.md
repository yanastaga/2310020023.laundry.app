# Pertemuan 3 — Order/POS

## Yang selesai

- Tabel `order_sequences`, `orders`, dan `order_items`, termasuk harga dan nama layanan sebagai snapshot.
- Model `Order`, `OrderItem`, dan `OrderSequence`, beserta relasi order di cabang dan pelanggan.
- `OrderNumberGenerator` membuat nomor `LDR-{KODE}-{YYYYMMDD}-{000001}` berdasarkan cabang dan tanggal, memakai row lock di dalam transaksi.
- `StoreOrderRequest` dan `OrderController` untuk membuat order, melihat daftar/detail, dan mencetak nota.
- Form order multi-item dengan Alpine.js. Form menampilkan harga `PricingService`, sedangkan server menghitung ulang harga dan jumlah saat penyimpanan.
- Validasi jumlah minimum, kelipatan jumlah dalam presisi 0,001, layanan aktif, pelanggan aktif, dan maksimal 20 item.
- Pencatatan order, nomor urut, dan item berlangsung atomik. Status pembayaran awal selalu `unpaid`.
- Daftar order memiliki filter nomor nota/nama/telepon, status, rentang tanggal, cabang untuk owner, dan pelanggan berdasarkan ID.
- Halaman detail dan cetak nota thermal 58 mm.
- Test fitur mencakup snapshot harga, beberapa item, harga cabang, validasi jumlah, nomor berurutan, pelanggan invalid, filter pelanggan, dan akses lintas cabang.

## Aturan utama

Harga tidak dipercaya dari browser. Data order menyimpan nama layanan, satuan, harga satuan, jumlah, dan subtotal pada saat order dibuat agar perubahan master harga tidak mengubah nota lama. Setiap order hanya dapat dilihat atau dicetak oleh pengguna yang berhak atas cabangnya.

## Uji manual

1. Masuk sebagai kasir BJM dan buka **Buat order baru**. Cabang aktif harus BJM dan estimasi awal 48 jam dari waktu sekarang.
2. Tambahkan Cuci Setrika Kiloan sebanyak 3 kg dan Kemeja sebanyak 2 pcs. Total harus Rp54.000.
3. Simpan order. Nomor nota pertama hari itu berformat `LDR-BJM-YYYYMMDD-000001`; order berisi dua item dan status pembayaran `unpaid`.
4. Ubah harga dasar Cuci Setrika Kiloan dari Rp8.000 ke Rp15.000. Nota lama tetap Rp24.000 untuk item tersebut. Order baru memakai Rp15.000/kg.
5. Masuk sebagai kasir SMD. Cuci Setrika Kiloan memakai harga cabang Rp8.800/kg.
6. Coba jumlah 1 kg (di bawah minimum 2 kg) dan 2,25 kg (bukan kelipatan 0,1 kg). Keduanya harus ditolak.
7. Nonaktifkan layanan lalu coba kirim order untuk layanan tersebut. Penyimpanan harus ditolak.
8. Buka daftar order dan filter menggunakan pilihan pelanggan. Hanya order pelanggan itu yang tampil.
9. Buka detail dan halaman cetak. Nota harus berukuran 58 mm, memuat snapshot item, total, pelanggan, cabang, kasir, dan estimasi.
10. Sebagai kasir SMD, buka URL detail dan cetak order BJM. Keduanya harus menghasilkan 403.

## Berikutnya

Status item, antrean produksi, QC, dan status siap diambil dikerjakan pada Pertemuan 4. Pembayaran DP/pelunasan dikerjakan pada Pertemuan 5.
