# Pertemuan 1 — Catatan

## Yang sudah selesai

- Autentikasi Laravel Breeze untuk masuk dan keluar aplikasi
- Tabel cabang, role, pengguna, dan penugasan pengguna ke cabang
- Relasi model cabang, role, dan pengguna
- Seeder tiga cabang, lima role, dan akun demo
- Middleware pemilihan cabang aktif dan pemeriksaan akses cabang
- Dashboard dengan role dan cabang aktif
- Pemilih cabang untuk owner
- Route dashboard dan ganti cabang
- Pembatasan akses route order berdasarkan penugasan cabang
- Pengujian otomatis branch scope

## Akun demo

Semua akun demo menggunakan kata sandi password.

- owner@laundry.test — owner, akses seluruh cabang
- admin.bjm@laundry.test — admin cabang Balikpapan
- kasir.bjm@laundry.test — kasir Balikpapan
- kasir.smd@laundry.test — kasir Samarinda
- operator.bjm@laundry.test — operator Balikpapan
- admin.bnt@laundry.test — admin cabang Bontang

## Catatan

- Query untuk data transaksi yang memiliki branch_id harus dibatasi sesuai cabang yang boleh diakses pengguna.
- Route detail order memakai middleware branch.access untuk menolak akses ke cabang lain.
- Modul kasir, order, produksi, dan pembayaran dikerjakan pada pertemuan selanjutnya.
