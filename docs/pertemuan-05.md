# Pertemuan 5 — Pembayaran dan Sesi Kas

## Yang selesai

- Tabel `cash_sessions`, `payment_sequences`, dan `payments` beserta indeks dan foreign key.
- Model pembayaran, sesi kas, nomor urut pembayaran, dan relasi ke order, cabang, metode pembayaran, serta kasir.
- `PaymentNumberGenerator` membuat nomor `PAY-{KODE}-{YYYYMMDD}-{NNNNNN}` per cabang dan tanggal.
- `PaymentService` mencatat pembayaran secara transaksional, mengunci order, mencegah duplikasi idempotency, menolak overpayment, dan memperbarui `payment_status`.
- `CashSessionService` membuka satu sesi per kasir/cabang, mengaitkan pembayaran tunai dengan sesi terbuka, dan menghitung saldo expected serta selisih saat tutup.
- Halaman form pembayaran, halaman buka/tutup sesi kas, dan panel ringkasan/riwayat pembayaran pada detail order.
- Handover produksi mensyaratkan item siap dan order lunas.
- Feature test mencakup DP, pelunasan, idempotency, overpayment, sesi kas, scope cabang, dan gate handover.

## Aturan utama

- `payment_status` dihitung dari jumlah pembayaran berstatus `success`.
- Pembayaran tunai membutuhkan sesi kas terbuka milik kasir pada cabang order; metode non-tunai tidak memerlukan sesi.
- Idempotency key unik mencegah satu request retry membuat pembayaran ganda.
- Baris order dikunci saat menghitung sisa tagihan dan mencatat pembayaran.
- Sesi kas ditutup dengan `expected_balance = opening_balance + pembayaran tunai sukses`; selisih adalah uang fisik dikurangi expected.
- Handover hanya berhasil jika order berstatus `ready` dan seluruh tagihan telah dibayar.
- Refund, piutang korporat, dan void payment belum termasuk.

## Verifikasi

- `php artisan route:list --path=cash-sessions` dan `--path=payments`
- `php artisan test --compact tests/Feature/PaymentFlowTest.php`

## Berikutnya

- Laporan penjualan per waktu, layanan, cabang, dan metode pembayaran.
- Piutang sederhana dan dashboard owner/cabang.
